<?php
/**
 * book_ride.php
 * Allows a logged-in passenger to either:
 *   1. Book Now at the listed price (reduces seats immediately inside transaction), or
 *   2. Make Offer per seat (>= 50% and < listed price, max 3 offers per ride, pending without reducing seats).
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/not_found.php';

$page_title = 'Book Ride or Make Offer';
$user_id = (int)$_SESSION['user_id'];
$ride_id = isset($_GET['ride_id']) ? (int)$_GET['ride_id'] : (int)($_POST['ride_id'] ?? 0);
$mode = ($_GET['mode'] ?? '') === 'offer' ? 'offer' : 'book';

if ($ride_id <= 0) {
    render_not_found('Ride Not Found', 'The ride ID provided is invalid or missing.', 'search_rides.php', 'Back to Search');
}

// Handle booking or offer submission inside an atomic transaction
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = ($_POST['action'] ?? 'book') === 'offer' ? 'offer' : 'book';
    $seats_requested = (int)($_POST['seats_booked'] ?? 0);

    if ($seats_requested <= 0) {
        $_SESSION['flash'] = [
            'type' => 'error',
            'message' => 'Please select at least 1 seat.',
        ];
        header('Location: book_ride.php?ride_id=' . $ride_id . ($action === 'offer' ? '&mode=offer' : ''));
        exit;
    }

    mysqli_begin_transaction($conn);
    try {
        // Lock the ride row with SELECT ... FOR UPDATE
        $lock_stmt = mysqli_prepare(
            $conn,
            'SELECT id, driver_id, seats_available, price,
                    (ride_date > CURDATE() OR (ride_date = CURDATE() AND ride_time >= CURTIME())) AS is_upcoming
             FROM rides
             WHERE id = ?
             FOR UPDATE'
        );
        mysqli_stmt_bind_param($lock_stmt, 'i', $ride_id);
        mysqli_stmt_execute($lock_stmt);
        $ride_row = mysqli_fetch_assoc(mysqli_stmt_get_result($lock_stmt));
        mysqli_stmt_close($lock_stmt);

        if (!$ride_row) {
            throw new Exception('This ride no longer exists.');
        }

        if ((int)$ride_row['is_upcoming'] !== 1) {
            throw new Exception('Past-dated rides cannot be booked or offered on.');
        }

        // Block own-ride booking and own-ride offers
        if ((int)$ride_row['driver_id'] === $user_id) {
            throw new Exception('You cannot book or make an offer on your own ride.');
        }

        // Block duplicate active/pending requests on the same ride
        $dup_stmt = mysqli_prepare(
            $conn,
            "SELECT id, status FROM bookings WHERE ride_id = ? AND passenger_id = ? AND status IN ('booked', 'pending') LIMIT 1"
        );
        mysqli_stmt_bind_param($dup_stmt, 'ii', $ride_id, $user_id);
        mysqli_stmt_execute($dup_stmt);
        $existing = mysqli_fetch_assoc(mysqli_stmt_get_result($dup_stmt));
        mysqli_stmt_close($dup_stmt);

        if ($existing) {
            $msg = $existing['status'] === 'pending'
                ? 'You already have a pending offer for this ride.'
                : 'You already have an active booking for this ride.';
            throw new Exception($msg);
        }

        if ($seats_requested > (int)$ride_row['seats_available']) {
            throw new Exception('Only ' . (int)$ride_row['seats_available'] . ' seat(s) available.');
        }

        $listed_price = round((float)$ride_row['price'], 2);

        if ($action === 'book') {
            // Instant booking at listed price
            $ins_stmt = mysqli_prepare(
                $conn,
                "INSERT INTO bookings (ride_id, passenger_id, seats_booked, offered_price, final_price, last_offer_by, offer_count, status)
                 VALUES (?, ?, ?, NULL, ?, NULL, 0, 'booked')"
            );
            mysqli_stmt_bind_param($ins_stmt, 'iiid', $ride_id, $user_id, $seats_requested, $listed_price);
            if (!mysqli_stmt_execute($ins_stmt)) {
                mysqli_stmt_close($ins_stmt);
                throw new Exception('Failed to create booking.');
            }
            mysqli_stmt_close($ins_stmt);

            $upd_stmt = mysqli_prepare(
                $conn,
                'UPDATE rides SET seats_available = seats_available - ? WHERE id = ?'
            );
            mysqli_stmt_bind_param($upd_stmt, 'ii', $seats_requested, $ride_id);
            if (!mysqli_stmt_execute($upd_stmt)) {
                mysqli_stmt_close($upd_stmt);
                throw new Exception('Failed to update ride seat count.');
            }
            mysqli_stmt_close($upd_stmt);

            mysqli_commit($conn);
            $_SESSION['flash'] = [
                'type' => 'success',
                'message' => 'Booking confirmed for ' . $seats_requested . ' seat(s) at ₹' . number_format($listed_price, 2) . ' each!',
            ];
            header('Location: my_bookings.php');
            exit;
        } else {
            // Make an offer (max 3 offers per ride, >= 50% and < listed price)
            $cnt_stmt = mysqli_prepare(
                $conn,
                'SELECT COALESCE(SUM(offer_count), 0) AS used_offers FROM bookings WHERE ride_id = ? AND passenger_id = ?'
            );
            mysqli_stmt_bind_param($cnt_stmt, 'ii', $ride_id, $user_id);
            mysqli_stmt_execute($cnt_stmt);
            $used_offers = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($cnt_stmt))['used_offers'];
            mysqli_stmt_close($cnt_stmt);

            if ($used_offers >= 3) {
                throw new Exception('You have reached the maximum of 3 offers for this ride.');
            }

            $offered_raw = trim($_POST['offered_price'] ?? '');
            if (!is_numeric($offered_raw)) {
                throw new Exception('Please enter a valid offer price.');
            }

            $offered_price = round((float)$offered_raw, 2);
            $min_offer = round($listed_price * 0.50, 2);

            if ($offered_price < $min_offer || $offered_price >= $listed_price) {
                throw new Exception(
                    'Offer per seat must be at least ₹' . number_format($min_offer, 2) .
                    ' (50% of listed price) and less than ₹' . number_format($listed_price, 2) . '.'
                );
            }

            // Insert pending offer WITHOUT reducing rides.seats_available
            $ins_stmt = mysqli_prepare(
                $conn,
                "INSERT INTO bookings (ride_id, passenger_id, seats_booked, offered_price, final_price, last_offer_by, offer_count, status)
                 VALUES (?, ?, ?, ?, NULL, 'passenger', 1, 'pending')"
            );
            mysqli_stmt_bind_param($ins_stmt, 'iiid', $ride_id, $user_id, $seats_requested, $offered_price);
            if (!mysqli_stmt_execute($ins_stmt)) {
                mysqli_stmt_close($ins_stmt);
                throw new Exception('Failed to submit your offer.');
            }
            mysqli_stmt_close($ins_stmt);

            mysqli_commit($conn);
            $_SESSION['flash'] = [
                'type' => 'success',
                'message' => 'Your offer of ₹' . number_format($offered_price, 2) . ' per seat has been sent to the driver!',
            ];
            header('Location: my_bookings.php');
            exit;
        }
    } catch (Exception $ex) {
        mysqli_rollback($conn);
        $_SESSION['flash'] = [
            'type' => 'error',
            'message' => $ex->getMessage(),
        ];
        header('Location: book_ride.php?ride_id=' . $ride_id . ($action === 'offer' ? '&mode=offer' : ''));
        exit;
    }
}

// GET request: load ride details
$stmt = mysqli_prepare(
    $conn,
    'SELECT r.id, r.driver_id, r.source, r.destination, r.ride_date, r.ride_time,
            r.seats_available, r.price, r.car_details,
            u.name AS driver_name, u.phone AS driver_phone,
            (r.ride_date > CURDATE() OR (r.ride_date = CURDATE() AND r.ride_time >= CURTIME())) AS is_upcoming
     FROM rides r
     INNER JOIN users u ON r.driver_id = u.id
     WHERE r.id = ?
     LIMIT 1'
);
mysqli_stmt_bind_param($stmt, 'i', $ride_id);
mysqli_stmt_execute($stmt);
$ride = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$ride) {
    render_not_found('Ride Not Found', 'No ride was found with ID #' . $ride_id . '.', 'search_rides.php', 'Back to Search');
}

// Check existing active/pending booking and total offers used
$dup_stmt = mysqli_prepare(
    $conn,
    "SELECT id, status FROM bookings WHERE ride_id = ? AND passenger_id = ? AND status IN ('booked', 'pending') LIMIT 1"
);
mysqli_stmt_bind_param($dup_stmt, 'ii', $ride_id, $user_id);
mysqli_stmt_execute($dup_stmt);
$existing_request = mysqli_fetch_assoc(mysqli_stmt_get_result($dup_stmt));
mysqli_stmt_close($dup_stmt);

$cnt_stmt = mysqli_prepare(
    $conn,
    'SELECT COALESCE(SUM(offer_count), 0) AS used_offers FROM bookings WHERE ride_id = ? AND passenger_id = ?'
);
mysqli_stmt_bind_param($cnt_stmt, 'ii', $ride_id, $user_id);
mysqli_stmt_execute($cnt_stmt);
$used_offers = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($cnt_stmt))['used_offers'];
mysqli_stmt_close($cnt_stmt);

$is_own_ride = ((int)$ride['driver_id'] === $user_id);
$is_upcoming = ((int)$ride['is_upcoming'] === 1);
$seats_left = (int)$ride['seats_available'];
$listed_price = round((float)$ride['price'], 2);
$min_offer = round($listed_price * 0.50, 2);
$can_offer = ($used_offers < 3 && $listed_price > $min_offer);

include __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h3 class="fw-bold mb-1">Book Ride or Make an Offer</h3>
                <p class="text-muted small mb-4">Reserve seats immediately at the listed price or negotiate a fare per seat.</p>

                <div class="bg-light rounded p-3 mb-4">
                    <h5 class="fw-bold text-primary mb-2">
                        <?php echo e($ride['source']); ?> &rarr; <?php echo e($ride['destination']); ?>
                    </h5>
                    <div class="small mb-1">
                        <i class="bi bi-calendar-event me-1"></i><strong>Date:</strong> <?php echo e(date('d M Y', strtotime($ride['ride_date']))); ?>
                        &nbsp;|&nbsp;
                        <i class="bi bi-clock me-1"></i><strong>Time:</strong> <?php echo e(date('h:i A', strtotime($ride['ride_time']))); ?>
                    </div>
                    <div class="small mb-1">
                        <i class="bi bi-person me-1"></i><strong>Driver:</strong> <?php echo e($ride['driver_name']); ?> (<?php echo e($ride['driver_phone']); ?>)
                    </div>
                    <div class="small mb-1">
                        <i class="bi bi-car-front me-1"></i><strong>Car:</strong> <?php echo e($ride['car_details']); ?>
                    </div>
                    <div class="small">
                        <strong>Listed Price per seat:</strong> <span class="text-success fw-bold">&#8377;<?php echo e(number_format($listed_price, 2)); ?></span>
                        &nbsp;|&nbsp;
                        <strong>Seats available:</strong> <span class="badge bg-success"><?php echo e($seats_left); ?></span>
                    </div>
                </div>

                <?php if (!$is_upcoming): ?>
                    <div class="alert alert-danger mb-3">Past-dated rides cannot be booked or offered on.</div>
                    <a href="search_rides.php" class="btn btn-outline-secondary">Back to Search</a>
                <?php elseif ($is_own_ride): ?>
                    <div class="alert alert-warning mb-3">You cannot book or make an offer on your own ride.</div>
                    <a href="search_rides.php" class="btn btn-outline-secondary">Back to Search</a>
                <?php elseif ($existing_request): ?>
                    <div class="alert alert-info mb-3">
                        <?php if ($existing_request['status'] === 'pending'): ?>
                            You already have a <strong>pending offer</strong> on this ride. Manage or respond to it in My Bookings.
                        <?php else: ?>
                            You already have an <strong>active booking</strong> for this ride.
                        <?php endif; ?>
                    </div>
                    <a href="my_bookings.php" class="btn btn-primary">Go to My Bookings</a>
                <?php elseif ($seats_left <= 0): ?>
                    <div class="alert alert-warning mb-3">No seats are available on this ride.</div>
                    <a href="search_rides.php" class="btn btn-outline-secondary">Back to Search</a>
                <?php else: ?>
                    <div class="row g-4">
                        <!-- Option 1: Instant Book Now -->
                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100 <?php echo $mode === 'book' ? 'border-primary bg-white shadow-sm' : 'bg-light'; ?>">
                                <h5 class="fw-bold mb-2">
                                    <i class="bi bi-lightning-charge-fill text-primary me-1"></i>Book Now
                                </h5>
                                <p class="small text-muted">Instant confirmation at &#8377;<?php echo e(number_format($listed_price, 2)); ?> / seat.</p>

                                <form id="bookForm" action="book_ride.php" method="POST" novalidate>
                                    <input type="hidden" name="ride_id" value="<?php echo e($ride['id']); ?>">
                                    <input type="hidden" name="action" value="book">

                                    <div class="mb-3">
                                        <label for="seats_booked" class="form-label fw-semibold">Number of Seats</label>
                                        <input type="number" class="form-control" id="seats_booked" name="seats_booked"
                                               value="1" min="1" max="<?php echo e($seats_left); ?>"
                                               data-price="<?php echo e($listed_price); ?>" required>
                                        <div class="invalid-feedback">
                                            Please enter between 1 and <?php echo e($seats_left); ?> seat(s).
                                        </div>
                                    </div>

                                    <div class="alert alert-light border d-flex justify-content-between align-items-center mb-3 py-2">
                                        <span class="small fw-semibold">Total Cost:</span>
                                        <strong class="text-success" id="bookingTotalCost">
                                            &#8377;<?php echo e(number_format($listed_price, 2)); ?>
                                        </strong>
                                    </div>

                                    <button type="submit" class="btn btn-primary w-100 fw-semibold">
                                        <i class="bi bi-check2-circle me-1"></i>Confirm Booking
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Option 2: Make an Offer -->
                        <div class="col-md-6">
                            <div class="border rounded p-3 h-100 <?php echo $mode === 'offer' ? 'border-warning bg-white shadow-sm' : 'bg-light'; ?>">
                                <h5 class="fw-bold mb-2">
                                    <i class="bi bi-cash-coin text-warning me-1"></i>Make Offer
                                </h5>
                                <p class="small text-muted">
                                    Propose &#8377;<?php echo e(number_format($min_offer, 2)); ?> to &lt; &#8377;<?php echo e(number_format($listed_price, 2)); ?> per seat
                                    (<?php echo e($used_offers); ?>/3 offers used).
                                </p>

                                <?php if (!$can_offer): ?>
                                    <div class="alert alert-warning small mb-0">
                                        <?php if ($used_offers >= 3): ?>
                                            Maximum 3 offers reached for this ride. You can still use <strong>Book Now</strong> at the listed price.
                                        <?php else: ?>
                                            This ride's listed price is too low to negotiate.
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <form id="offerForm" action="book_ride.php" method="POST" novalidate>
                                        <input type="hidden" name="ride_id" value="<?php echo e($ride['id']); ?>">
                                        <input type="hidden" name="action" value="offer">

                                        <div class="mb-2">
                                            <label for="offer_seats" class="form-label fw-semibold">Number of Seats</label>
                                            <input type="number" class="form-control" id="offer_seats" name="seats_booked"
                                                   value="1" min="1" max="<?php echo e($seats_left); ?>" required>
                                            <div class="invalid-feedback">
                                                Please enter between 1 and <?php echo e($seats_left); ?> seat(s).
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <label for="offered_price" class="form-label fw-semibold">Your Offer per Seat (&#8377;)</label>
                                            <input type="number" step="0.01" class="form-control" id="offered_price" name="offered_price"
                                                   min="<?php echo e($min_offer); ?>"
                                                   max="<?php echo e(number_format($listed_price - 0.01, 2, '.', '')); ?>"
                                                   data-listed-price="<?php echo e($listed_price); ?>"
                                                   placeholder="e.g. <?php echo e(number_format($min_offer, 2)); ?>" required>
                                            <div class="invalid-feedback">
                                                Offer must be at least &#8377;<?php echo e(number_format($min_offer, 2)); ?> and below &#8377;<?php echo e(number_format($listed_price, 2)); ?>.
                                            </div>
                                        </div>

                                        <div class="alert alert-light border d-flex justify-content-between align-items-center mb-3 py-2">
                                            <span class="small fw-semibold">Offered Total:</span>
                                            <strong class="text-primary" id="offerTotalCost">&#8377;0.00</strong>
                                        </div>

                                        <button type="submit" class="btn btn-warning w-100 fw-semibold text-dark">
                                            <i class="bi bi-send me-1"></i>Send Offer
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3">
                        <a href="search_rides.php" class="btn btn-outline-secondary btn-sm">Back to Search</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
