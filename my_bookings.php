<?php
/**
 * my_bookings.php
 * Lists the logged-in passenger's bookings and price negotiation offers.
 * Shows Total Cost = seats_booked * final_price (or offered price while pending),
 * and lets passengers Accept/Reject/Offer Again or Cancel.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_check.php';

$page_title = 'My Bookings';
$user_id = (int)$_SESSION['user_id'];

$sql = "SELECT b.id AS booking_id, b.seats_booked, b.offered_price, b.final_price,
               b.last_offer_by, b.offer_count, b.status, b.booked_at,
               r.id AS ride_id, r.source, r.destination, r.ride_date, r.ride_time,
               r.price AS listed_price, r.seats_available, r.car_details,
               u.name AS driver_name, u.phone AS driver_phone,
               (r.ride_date > CURDATE() OR (r.ride_date = CURDATE() AND r.ride_time >= CURTIME())) AS is_future,
               (SELECT COUNT(*) FROM reviews rv WHERE rv.ride_id = r.id AND rv.reviewer_id = ?) AS has_reviewed,
               (SELECT COALESCE(SUM(b2.offer_count), 0) FROM bookings b2 WHERE b2.ride_id = r.id AND b2.passenger_id = ?) AS total_offers_used,
               (SELECT COUNT(*) FROM bookings b3 WHERE b3.ride_id = r.id AND b3.passenger_id = ? AND b3.id != b.id AND b3.status IN ('booked', 'pending')) AS has_other_active
        FROM bookings b
        INNER JOIN rides r ON b.ride_id = r.id
        INNER JOIN users u ON r.driver_id = u.id
        WHERE b.passenger_id = ?
        ORDER BY b.booked_at DESC";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'iiii', $user_id, $user_id, $user_id, $user_id);
mysqli_stmt_execute($stmt);
$bookings = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

include __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">My Bookings &amp; Offers</h2>
        <p class="text-muted mb-0">Track confirmed bookings, respond to driver counter-offers, and manage cancellations.</p>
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
            <p class="text-muted">Search for an upcoming ride and book or make an offer.</p>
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
                        <th>Price / Seat</th>
                        <th>Total Cost</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $b): ?>
                        <?php
                            $seats = (int)$b['seats_booked'];
                            $listed_price = round((float)$b['listed_price'], 2);
                            $min_offer = round($listed_price * 0.50, 2);
                            $status = $b['status'];
                            $is_future = ((int)$b['is_future'] === 1);
                            $has_reviewed = ((int)$b['has_reviewed'] > 0);
                            $total_offers_used = (int)$b['total_offers_used'];
                            $has_other_active = ((int)$b['has_other_active'] > 0);

                            if ($status === 'booked') {
                                $effective_price = round((float)($b['final_price'] ?? $listed_price), 2);
                            } elseif ($b['offered_price'] !== null) {
                                $effective_price = round((float)$b['offered_price'], 2);
                            } else {
                                $effective_price = round((float)($b['final_price'] ?? $listed_price), 2);
                            }
                            $total_cost = $effective_price * $seats;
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
                            <td><span class="badge bg-info text-dark"><?php echo e($seats); ?></span></td>
                            <td class="small">
                                <strong>&#8377;<?php echo e(number_format($effective_price, 2)); ?></strong>
                                <?php if ($status !== 'booked' && $b['offered_price'] !== null): ?>
                                    <br><span class="text-muted">Listed: &#8377;<?php echo e(number_format($listed_price, 2)); ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="fw-bold <?php echo $status === 'booked' ? 'text-success' : 'text-muted'; ?>">
                                &#8377;<?php echo e(number_format($total_cost, 2)); ?>
                            </td>
                            <td>
                                <?php if ($status === 'booked'): ?>
                                    <span class="badge bg-success">Booked</span>
                                <?php elseif ($status === 'pending' && $b['last_offer_by'] === 'driver'): ?>
                                    <span class="badge bg-warning text-dark">Driver Countered</span>
                                    <br><small class="text-muted">Offers: <?php echo e($total_offers_used); ?>/3</small>
                                <?php elseif ($status === 'pending'): ?>
                                    <span class="badge bg-info text-dark">Pending Offer</span>
                                    <br><small class="text-muted">Offers: <?php echo e($total_offers_used); ?>/3</small>
                                <?php elseif ($status === 'rejected'): ?>
                                    <span class="badge bg-danger">Rejected</span>
                                    <br><small class="text-muted">Offers: <?php echo e($total_offers_used); ?>/3</small>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Cancelled</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($status === 'booked' && $is_future): ?>
                                    <form action="cancel_booking.php" method="POST" class="d-inline"
                                          data-confirm="Cancel this booking and restore <?php echo e($seats); ?> seat(s) to the ride?">
                                        <input type="hidden" name="booking_id" value="<?php echo e($b['booking_id']); ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-x-circle me-1"></i>Cancel
                                        </button>
                                    </form>
                                <?php elseif ($status === 'booked' && !$is_future): ?>
                                    <?php if ($has_reviewed): ?>
                                        <span class="badge bg-warning text-dark">Reviewed</span>
                                    <?php else: ?>
                                        <a href="add_review.php?ride_id=<?php echo e($b['ride_id']); ?>" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-star me-1"></i>Add Review
                                        </a>
                                    <?php endif; ?>
                                <?php elseif ($status === 'pending' && $is_future && $b['last_offer_by'] === 'driver'): ?>
                                    <div class="d-flex flex-column gap-1">
                                        <div class="d-flex flex-wrap gap-1">
                                            <form action="negotiate_offer.php" method="POST" class="d-inline"
                                                  data-confirm="Accept driver's counter-offer of ₹<?php echo e(number_format($effective_price, 2)); ?>/seat?">
                                                <input type="hidden" name="booking_id" value="<?php echo e($b['booking_id']); ?>">
                                                <input type="hidden" name="action" value="accept">
                                                <button type="submit" class="btn btn-sm btn-success">Accept</button>
                                            </form>

                                            <form action="negotiate_offer.php" method="POST" class="d-inline"
                                                  data-confirm="Reject driver's counter-offer?">
                                                <input type="hidden" name="booking_id" value="<?php echo e($b['booking_id']); ?>">
                                                <input type="hidden" name="action" value="reject">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Reject</button>
                                            </form>

                                            <form action="cancel_booking.php" method="POST" class="d-inline"
                                                  data-confirm="Cancel this pending offer?">
                                                <input type="hidden" name="booking_id" value="<?php echo e($b['booking_id']); ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-secondary">Cancel</button>
                                            </form>
                                        </div>

                                        <?php if ($total_offers_used < 3 && $listed_price > $min_offer): ?>
                                            <form action="negotiate_offer.php" method="POST" class="d-flex gap-1 align-items-center mt-1">
                                                <input type="hidden" name="booking_id" value="<?php echo e($b['booking_id']); ?>">
                                                <input type="hidden" name="action" value="offer_again">
                                                <input type="number" step="0.01"
                                                       min="<?php echo e($min_offer); ?>"
                                                       max="<?php echo e(number_format($listed_price - 0.01, 2, '.', '')); ?>"
                                                       name="offered_price"
                                                       class="form-control form-control-sm"
                                                       style="width: 105px;"
                                                       placeholder="New offer ₹" required>
                                                <button type="submit" class="btn btn-sm btn-warning text-dark">Offer Again</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                <?php elseif ($status === 'pending' && $is_future): ?>
                                    <form action="cancel_booking.php" method="POST" class="d-inline"
                                          data-confirm="Cancel your pending offer?">
                                        <input type="hidden" name="booking_id" value="<?php echo e($b['booking_id']); ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">Cancel Offer</button>
                                    </form>
                                <?php elseif ($status === 'rejected' && $is_future && !$has_other_active && $total_offers_used < 3 && (int)$b['seats_available'] >= $seats && $listed_price > $min_offer): ?>
                                    <form action="negotiate_offer.php" method="POST" class="d-flex gap-1 align-items-center">
                                        <input type="hidden" name="booking_id" value="<?php echo e($b['booking_id']); ?>">
                                        <input type="hidden" name="action" value="offer_again">
                                        <input type="number" step="0.01"
                                               min="<?php echo e($min_offer); ?>"
                                               max="<?php echo e(number_format($listed_price - 0.01, 2, '.', '')); ?>"
                                               name="offered_price"
                                               class="form-control form-control-sm"
                                               style="width: 105px;"
                                               placeholder="New offer ₹" required>
                                        <button type="submit" class="btn btn-sm btn-warning text-dark">Offer Again</button>
                                    </form>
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
