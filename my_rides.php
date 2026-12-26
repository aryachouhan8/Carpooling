<?php
/**
 * my_rides.php
 * Displays the logged-in driver's rides, booking & pending offer counts,
 * expandable passenger/offer list with Accept, Reject, and Counter controls.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_check.php';

$page_title = 'My Rides';
$user_id = (int)$_SESSION['user_id'];

// Fetch overall driver rating across all posted rides
$rating_stmt = mysqli_prepare(
    $conn,
    'SELECT COALESCE(AVG(rv.rating), 0) AS avg_rating, COUNT(rv.id) AS total_reviews
     FROM reviews rv
     INNER JOIN rides r ON rv.ride_id = r.id
     WHERE r.driver_id = ?'
);
mysqli_stmt_bind_param($rating_stmt, 'i', $user_id);
mysqli_stmt_execute($rating_stmt);
$driver_rating = mysqli_fetch_assoc(mysqli_stmt_get_result($rating_stmt));
mysqli_stmt_close($rating_stmt);

// Fetch rides owned by logged-in user with active booking count, pending offer count, and per-ride rating
$sql = "SELECT r.id, r.source, r.destination, r.pickup_station_id, r.drop_station_id,
               r.ride_date, r.ride_time, r.seats_available, r.price, r.car_details,
               (r.ride_date > CURDATE() OR (r.ride_date = CURDATE() AND r.ride_time >= CURTIME())) AS is_upcoming,
               COUNT(DISTINCT CASE WHEN b.status = 'booked' THEN b.id END) AS booking_count,
               COUNT(DISTINCT CASE WHEN b.status = 'pending' THEN b.id END) AS pending_count,
               COALESCE(AVG(rv.rating), 0) AS ride_avg_rating,
               COUNT(DISTINCT rv.id) AS ride_review_count
        FROM rides r
        LEFT JOIN bookings b ON r.id = b.ride_id
        LEFT JOIN reviews rv ON r.id = rv.ride_id
        WHERE r.driver_id = ?
        GROUP BY r.id, r.source, r.destination, r.pickup_station_id, r.drop_station_id,
                 r.ride_date, r.ride_time, r.seats_available, r.price, r.car_details
        ORDER BY r.ride_date DESC, r.ride_time DESC";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'i', $user_id);
mysqli_stmt_execute($stmt);
$rides = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

// Fetch booked passengers and pending offers for all rides owned by this driver
$requests_by_ride = [];
$p_sql = "SELECT b.id AS booking_id, b.ride_id, b.seats_booked, b.offered_price, b.final_price,
                 b.last_offer_by, b.offer_count, b.status,
                 u.name AS passenger_name, u.phone AS passenger_phone
          FROM bookings b
          INNER JOIN rides r ON b.ride_id = r.id
          INNER JOIN users u ON b.passenger_id = u.id
          WHERE r.driver_id = ? AND b.status IN ('booked', 'pending')
          ORDER BY FIELD(b.status, 'pending', 'booked'), b.booked_at DESC";

$p_stmt = mysqli_prepare($conn, $p_sql);
mysqli_stmt_bind_param($p_stmt, 'i', $user_id);
mysqli_stmt_execute($p_stmt);
$p_rows = mysqli_fetch_all(mysqli_stmt_get_result($p_stmt), MYSQLI_ASSOC);
mysqli_stmt_close($p_stmt);

foreach ($p_rows as $row) {
    $rid = (int)$row['ride_id'];
    $requests_by_ride[$rid][] = $row;
}

include __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">My Rides</h2>
        <p class="text-muted mb-1">Manage posted rides, booked passengers, and price offers.</p>
        <div class="small">
            <strong>Your Driver Rating:</strong>
            <?php if ((int)$driver_rating['total_reviews'] > 0): ?>
                <span class="badge bg-warning text-dark ms-1">
                    <i class="bi bi-star-fill me-1"></i><?php echo e(number_format((float)$driver_rating['avg_rating'], 1)); ?> / 5
                    (<?php echo e($driver_rating['total_reviews']); ?> review<?php echo (int)$driver_rating['total_reviews'] === 1 ? '' : 's'; ?>)
                </span>
            <?php else: ?>
                <span class="text-muted ms-1">No reviews yet</span>
            <?php endif; ?>
        </div>
    </div>
    <a href="post_ride.php" class="btn btn-primary mt-3 mt-md-0">
        <i class="bi bi-plus-circle me-1"></i>Post New Ride
    </a>
</div>

<?php if (empty($rides)): ?>
    <div class="card shadow-sm">
        <div class="card-body text-center py-5">
            <i class="bi bi-car-front fs-1 text-muted mb-3 d-block"></i>
            <h5>You haven't posted any rides yet.</h5>
            <p class="text-muted">Click below to publish your first ride.</p>
            <a href="post_ride.php" class="btn btn-primary">Post a Ride</a>
        </div>
    </div>
<?php else: ?>
    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Route</th>
                        <th>Date &amp; Time</th>
                        <th>Car Details</th>
                        <th>Seats Left</th>
                        <th>Listed Price</th>
                        <th>Rating</th>
                        <th>Bookings / Offers</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rides as $ride): ?>
                        <?php
                            $rid = (int)$ride['id'];
                            $ride_requests = $requests_by_ride[$rid] ?? [];
                            $listed_price = round((float)$ride['price'], 2);
                            $min_offer = round($listed_price * 0.50, 2);
                            $is_upcoming = ((int)$ride['is_upcoming'] === 1);
                            $pending_cnt = (int)$ride['pending_count'];
                        ?>
                        <tr>
                            <td class="fw-semibold">
                                <?php echo e($ride['source']); ?> &rarr; <?php echo e($ride['destination']); ?>
                                <?php if (empty($ride['pickup_station_id']) || empty($ride['drop_station_id'])): ?>
                                    <br><span class="badge bg-warning text-dark mt-1">Needs Station Update</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php echo e(date('d M Y', strtotime($ride['ride_date']))); ?><br>
                                <small class="text-muted"><?php echo e(date('h:i A', strtotime($ride['ride_time']))); ?></small>
                            </td>
                            <td class="small"><?php echo e($ride['car_details']); ?></td>
                            <td><span class="badge bg-primary"><?php echo e($ride['seats_available']); ?></span></td>
                            <td>&#8377;<?php echo e(number_format($listed_price, 2)); ?></td>
                            <td>
                                <?php if ((int)$ride['ride_review_count'] > 0): ?>
                                    <span class="text-warning fw-semibold small">
                                        <i class="bi bi-star-fill"></i> <?php echo e(number_format((float)$ride['ride_avg_rating'], 1)); ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted small">&mdash;</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <button type="button"
                                        class="btn btn-sm btn-outline-info text-dark"
                                        data-bs-toggle="collapse"
                                        data-bs-target="#passengers-<?php echo e($rid); ?>"
                                        aria-expanded="<?php echo $pending_cnt > 0 ? 'true' : 'false'; ?>">
                                    <i class="bi bi-people me-1"></i>
                                    Passengers (<?php echo e($ride['booking_count']); ?>)
                                </button>
                                <?php if ($pending_cnt > 0): ?>
                                    <span class="badge bg-warning text-dark ms-1"><?php echo e($pending_cnt); ?> Offer<?php echo $pending_cnt > 1 ? 's' : ''; ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($is_upcoming): ?>
                                    <span class="badge bg-success">Upcoming</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Past</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="d-flex gap-1">
                                    <a href="edit_ride.php?id=<?php echo e($rid); ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-pencil me-1"></i>Edit
                                    </a>
                                    <form action="delete_ride.php" method="POST" class="d-inline"
                                          data-confirm="Are you sure you want to delete this ride? This will also delete its bookings.">
                                        <input type="hidden" name="ride_id" value="<?php echo e($rid); ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-trash me-1"></i>Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>

                        <!-- Expandable Passenger & Offers Row -->
                        <tr class="collapse <?php echo $pending_cnt > 0 ? 'show' : ''; ?> bg-light" id="passengers-<?php echo e($rid); ?>">
                            <td colspan="9" class="p-3">
                                <div class="small fw-bold mb-2 text-secondary">
                                    Passengers &amp; Price Offers for <?php echo e($ride['source']); ?> &rarr; <?php echo e($ride['destination']); ?>
                                </div>
                                <?php if (empty($ride_requests)): ?>
                                    <p class="text-muted small mb-0">No active bookings or pending offers for this ride yet.</p>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered bg-white align-middle mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Passenger</th>
                                                    <th>Phone</th>
                                                    <th>Seats</th>
                                                    <th>Price / Seat</th>
                                                    <th>Total</th>
                                                    <th>Status</th>
                                                    <th>Negotiation Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($ride_requests as $req): ?>
                                                    <?php
                                                        $unit_price = $req['status'] === 'booked'
                                                            ? (float)($req['final_price'] ?? $listed_price)
                                                            : (float)($req['offered_price'] ?? $listed_price);
                                                        $total_amt = $unit_price * (int)$req['seats_booked'];
                                                    ?>
                                                    <tr>
                                                        <td class="fw-semibold"><?php echo e($req['passenger_name']); ?></td>
                                                        <td><?php echo e($req['passenger_phone']); ?></td>
                                                        <td><span class="badge bg-info text-dark"><?php echo e($req['seats_booked']); ?></span></td>
                                                        <td>&#8377;<?php echo e(number_format($unit_price, 2)); ?></td>
                                                        <td class="fw-semibold text-success">&#8377;<?php echo e(number_format($total_amt, 2)); ?></td>
                                                        <td>
                                                            <?php if ($req['status'] === 'booked'): ?>
                                                                <span class="badge bg-success">Booked</span>
                                                            <?php elseif ($req['last_offer_by'] === 'passenger'): ?>
                                                                <span class="badge bg-warning text-dark">Passenger Offer (<?php echo e($req['offer_count']); ?>/3)</span>
                                                            <?php else: ?>
                                                                <span class="badge bg-info text-dark">Countered (Waiting Passenger)</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td>
                                                            <?php if ($req['status'] === 'booked'): ?>
                                                                <span class="text-muted small">Confirmed</span>
                                                            <?php elseif (!$is_upcoming): ?>
                                                                <span class="text-muted small">Ride passed</span>
                                                            <?php elseif ($req['last_offer_by'] === 'passenger'): ?>
                                                                <div class="d-flex flex-wrap gap-1 align-items-center">
                                                                    <form action="negotiate_offer.php" method="POST" class="d-inline"
                                                                          data-confirm="Accept offer of ₹<?php echo e(number_format($unit_price, 2)); ?>/seat for <?php echo e($req['seats_booked']); ?> seat(s)?">
                                                                        <input type="hidden" name="booking_id" value="<?php echo e($req['booking_id']); ?>">
                                                                        <input type="hidden" name="action" value="accept">
                                                                        <input type="hidden" name="from" value="driver">
                                                                        <button type="submit" class="btn btn-sm btn-success">Accept</button>
                                                                    </form>

                                                                    <form action="negotiate_offer.php" method="POST" class="d-inline"
                                                                          data-confirm="Reject this passenger's offer?">
                                                                        <input type="hidden" name="booking_id" value="<?php echo e($req['booking_id']); ?>">
                                                                        <input type="hidden" name="action" value="reject">
                                                                        <input type="hidden" name="from" value="driver">
                                                                        <button type="submit" class="btn btn-sm btn-outline-danger">Reject</button>
                                                                    </form>

                                                                    <form action="negotiate_offer.php" method="POST" class="d-inline-flex gap-1 align-items-center">
                                                                        <input type="hidden" name="booking_id" value="<?php echo e($req['booking_id']); ?>">
                                                                        <input type="hidden" name="action" value="counter">
                                                                        <input type="hidden" name="from" value="driver">
                                                                        <input type="number" step="0.01"
                                                                               min="<?php echo e($min_offer); ?>"
                                                                               max="<?php echo e($listed_price); ?>"
                                                                               name="counter_price"
                                                                               class="form-control form-control-sm"
                                                                               style="width: 105px;"
                                                                               placeholder="Counter ₹" required>
                                                                        <button type="submit" class="btn btn-sm btn-outline-primary">Counter</button>
                                                                    </form>
                                                                </div>
                                                            <?php else: ?>
                                                                <form action="negotiate_offer.php" method="POST" class="d-inline"
                                                                      data-confirm="Reject/withdraw this pending negotiation?">
                                                                    <input type="hidden" name="booking_id" value="<?php echo e($req['booking_id']); ?>">
                                                                    <input type="hidden" name="action" value="reject">
                                                                    <input type="hidden" name="from" value="driver">
                                                                    <button type="submit" class="btn btn-sm btn-outline-danger">Reject</button>
                                                                </form>
                                                            <?php endif; ?>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
