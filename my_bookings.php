<?php
/**
 * my_bookings.php
 * Lists the logged-in passenger's bookings with ride details, total cost,
 * status, Cancel button for active future bookings, and Review link for past rides.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_check.php';

$page_title = 'My Bookings';
$user_id = (int)$_SESSION['user_id'];

$sql = "SELECT b.id AS booking_id, b.seats_booked, b.status, b.booked_at,
               r.id AS ride_id, r.source, r.destination, r.ride_date, r.ride_time,
               r.price, r.car_details,
               u.name AS driver_name, u.phone AS driver_phone,
               (r.ride_date > CURDATE() OR (r.ride_date = CURDATE() AND r.ride_time >= CURTIME())) AS is_future,
               (SELECT COUNT(*) FROM reviews rv WHERE rv.ride_id = r.id AND rv.reviewer_id = ?) AS has_reviewed
        FROM bookings b
        INNER JOIN rides r ON b.ride_id = r.id
        INNER JOIN users u ON r.driver_id = u.id
        WHERE b.passenger_id = ?
        ORDER BY b.booked_at DESC";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'ii', $user_id, $user_id);
mysqli_stmt_execute($stmt);
$bookings = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

include __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">My Bookings</h2>
        <p class="text-muted mb-0">View your booked seats, total fare, and cancel active upcoming trips.</p>
    </div>
    <a href="search_rides.php" class="btn btn-primary mt-3 mt-md-0">
        <i class="bi bi-search me-1"></i>Search Rides
    </a>
</div>

<?php if (empty($bookings)): ?>
    <div class="card shadow-sm">
        <div class="card-body text-center py-5">
            <i class="bi bi-ticket-perforated fs-1 text-muted mb-3 d-block"></i>
            <h5>No bookings yet</h5>
            <p class="text-muted">Search for an upcoming ride and reserve your seats.</p>
            <a href="search_rides.php" class="btn btn-primary">Search Rides</a>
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
                        <th>Driver &amp; Car</th>
                        <th>Seats</th>
                        <th>Total Cost</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $b): ?>
                        <?php
                            $total_cost = (float)$b['price'] * (int)$b['seats_booked'];
                            $is_active = ($b['status'] === 'booked');
                            $is_future = ((int)$b['is_future'] === 1);
                            $has_reviewed = ((int)$b['has_reviewed'] > 0);
                        ?>
                        <tr>
                            <td class="fw-semibold">
                                <?php echo e($b['source']); ?> &rarr; <?php echo e($b['destination']); ?>
                            </td>
                            <td>
                                <?php echo e(date('d M Y', strtotime($b['ride_date']))); ?><br>
                                <small class="text-muted"><?php echo e(date('h:i A', strtotime($b['ride_time']))); ?></small>
                            </td>
                            <td class="small">
                                <strong><?php echo e($b['driver_name']); ?></strong> (<?php echo e($b['driver_phone']); ?>)<br>
                                <span class="text-muted"><?php echo e($b['car_details']); ?></span>
                            </td>
                            <td><span class="badge bg-info text-dark"><?php echo e($b['seats_booked']); ?></span></td>
                            <td class="fw-bold text-success">&#8377;<?php echo e(number_format($total_cost, 2)); ?></td>
                            <td>
                                <?php if ($is_active): ?>
                                    <span class="badge bg-success">Booked</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Cancelled</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($is_active && $is_future): ?>
                                    <form action="cancel_booking.php" method="POST" class="d-inline"
                                          data-confirm="Cancel this booking and restore <?php echo e($b['seats_booked']); ?> seat(s) to the ride?">
                                        <input type="hidden" name="booking_id" value="<?php echo e($b['booking_id']); ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-x-circle me-1"></i>Cancel
                                        </button>
                                    </form>
                                <?php elseif ($is_active && !$is_future): ?>
                                    <?php if ($has_reviewed): ?>
                                        <span class="badge bg-warning text-dark">Reviewed</span>
                                    <?php else: ?>
                                        <a href="add_review.php?ride_id=<?php echo e($b['ride_id']); ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-star me-1"></i>Add Review
                                        </a>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted small">&mdash;</span>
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
