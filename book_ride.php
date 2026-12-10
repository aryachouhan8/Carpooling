<?php
/**
 * book_ride.php
 * Allows a logged-in passenger to book seats on an upcoming ride.
 * Enforces all booking business rules inside a MySQL transaction using SELECT ... FOR UPDATE.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/not_found.php';

$page_title = 'Book Ride';
$user_id = (int)$_SESSION['user_id'];
$ride_id = isset($_GET['ride_id']) ? (int)$_GET['ride_id'] : (int)($_POST['ride_id'] ?? 0);

if ($ride_id <= 0) {
    render_not_found('Ride Not Found', 'The ride ID provided is invalid or missing.', 'search_rides.php', 'Back to Search');
}

// Handle booking form submission inside an atomic transaction
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $seats_requested = (int)($_POST['seats_booked'] ?? 0);

    if ($seats_requested <= 0) {
        $_SESSION['flash'] = [
            'type' => 'error',
            'message' => 'Please select at least 1 seat to book.',
        ];
        header('Location: book_ride.php?ride_id=' . $ride_id);
        exit;
    }

    mysqli_begin_transaction($conn);
    try {
        // Lock the ride row to prevent race conditions / overbooking
        $lock_stmt = mysqli_prepare(
            $conn,
            'SELECT id, driver_id, seats_available,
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

        // Rule 5: Past-dated rides cannot be booked
        if ((int)$ride_row['is_upcoming'] !== 1) {
            throw new Exception('Past-dated rides cannot be booked.');
        }

        // Rule 3: Driver cannot book their own ride
        if ((int)$ride_row['driver_id'] === $user_id) {
            throw new Exception('You cannot book your own ride.');
        }

        // Rule 4: User cannot book the same ride twice while an active booking exists
        $dup_stmt = mysqli_prepare(
            $conn,
            "SELECT id FROM bookings WHERE ride_id = ? AND passenger_id = ? AND status = 'booked' LIMIT 1"
        );
        mysqli_stmt_bind_param($dup_stmt, 'ii', $ride_id, $user_id);
        mysqli_stmt_execute($dup_stmt);
        $existing_booking = mysqli_fetch_assoc(mysqli_stmt_get_result($dup_stmt));
        mysqli_stmt_close($dup_stmt);

        if ($existing_booking) {
            throw new Exception('You already have an active booking for this ride.');
        }

        // Rule 2: Block if seats requested > seats_available
        if ($seats_requested > (int)$ride_row['seats_available']) {
            throw new Exception('Only ' . (int)$ride_row['seats_available'] . ' seat(s) available.');
        }

        // Rule 1: Insert booking and reduce seats_available together
        $ins_stmt = mysqli_prepare(
            $conn,
            "INSERT INTO bookings (ride_id, passenger_id, seats_booked, status) VALUES (?, ?, ?, 'booked')"
        );
        mysqli_stmt_bind_param($ins_stmt, 'iii', $ride_id, $user_id, $seats_requested);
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
            'message' => 'Booking confirmed for ' . $seats_requested . ' seat(s)!',
        ];
        header('Location: my_bookings.php');
        exit;
    } catch (Exception $ex) {
        mysqli_rollback($conn);
        $_SESSION['flash'] = [
            'type' => 'error',
            'message' => $ex->getMessage(),
        ];
        header('Location: book_ride.php?ride_id=' . $ride_id);
        exit;
    }
}

// GET request: load ride details for confirmation form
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

// Check if already actively booked
$dup_stmt = mysqli_prepare(
    $conn,
    "SELECT id FROM bookings WHERE ride_id = ? AND passenger_id = ? AND status = 'booked' LIMIT 1"
);
mysqli_stmt_bind_param($dup_stmt, 'ii', $ride_id, $user_id);
mysqli_stmt_execute($dup_stmt);
$already_booked = (bool)mysqli_fetch_assoc(mysqli_stmt_get_result($dup_stmt));
mysqli_stmt_close($dup_stmt);

$is_own_ride = ((int)$ride['driver_id'] === $user_id);
$is_upcoming = ((int)$ride['is_upcoming'] === 1);
$seats_left = (int)$ride['seats_available'];

include __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h3 class="fw-bold mb-1">Book Ride</h3>
                <p class="text-muted small mb-4">Review the trip details and choose how many seats to reserve.</p>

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
                        <strong>Price per seat:</strong> <span class="text-success fw-bold">&#8377;<?php echo e(number_format((float)$ride['price'], 2)); ?></span>
                        &nbsp;|&nbsp;
                        <strong>Seats available:</strong> <span class="badge bg-success"><?php echo e($seats_left); ?></span>
                    </div>
                </div>

                <?php if (!$is_upcoming): ?>
                    <div class="alert alert-danger mb-3">Past-dated rides cannot be booked.</div>
                    <a href="search_rides.php" class="btn btn-outline-secondary">Back to Search</a>
                <?php elseif ($is_own_ride): ?>
                    <div class="alert alert-warning mb-3">You cannot book your own ride.</div>
                    <a href="search_rides.php" class="btn btn-outline-secondary">Back to Search</a>
                <?php elseif ($already_booked): ?>
                    <div class="alert alert-info mb-3">You already have an active booking for this ride.</div>
                    <a href="my_bookings.php" class="btn btn-primary">View My Bookings</a>
                <?php elseif ($seats_left <= 0): ?>
                    <div class="alert alert-warning mb-3">No seats are available on this ride.</div>
                    <a href="search_rides.php" class="btn btn-outline-secondary">Back to Search</a>
                <?php else: ?>
                    <form id="bookForm" action="book_ride.php" method="POST" novalidate>
                        <input type="hidden" name="ride_id" value="<?php echo e($ride['id']); ?>">

                        <div class="mb-3">
                            <label for="seats_booked" class="form-label fw-semibold">Number of Seats</label>
                            <input type="number" class="form-control" id="seats_booked" name="seats_booked"
                                   value="1" min="1" max="<?php echo e($seats_left); ?>"
                                   data-price="<?php echo e((float)$ride['price']); ?>" required>
                            <div class="invalid-feedback">
                                Please enter between 1 and <?php echo e($seats_left); ?> seat(s).
                            </div>
                        </div>

                        <div class="alert alert-light border d-flex justify-content-between align-items-center mb-3">
                            <span class="small fw-semibold">Estimated Total Cost:</span>
                            <strong class="text-success fs-5" id="bookingTotalCost">
                                &#8377;<?php echo e(number_format((float)$ride['price'], 2)); ?>
                            </strong>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary px-4 fw-semibold">
                                <i class="bi bi-check2-circle me-1"></i>Confirm Booking
                            </button>
                            <a href="search_rides.php" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
