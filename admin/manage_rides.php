<?php
/**
 * admin/manage_rides.php
 * Admin-only page to view all posted rides with driver details and delete any ride.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_admin();

$page_title = 'Manage Rides';

// Handle ride deletion via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_ride_id'])) {
    $ride_id = (int)$_POST['delete_ride_id'];

    if ($ride_id <= 0) {
        $_SESSION['flash'] = [
            'type' => 'error',
            'message' => 'Invalid ride ID.',
        ];
    } else {
        $del_stmt = mysqli_prepare($conn, 'DELETE FROM rides WHERE id = ?');
        mysqli_stmt_bind_param($del_stmt, 'i', $ride_id);
        mysqli_stmt_execute($del_stmt);
        $affected = mysqli_stmt_affected_rows($del_stmt);
        mysqli_stmt_close($del_stmt);

        if ($affected > 0) {
            $_SESSION['flash'] = [
                'type' => 'success',
                'message' => 'Ride deleted successfully.',
            ];
        } else {
            $_SESSION['flash'] = [
                'type' => 'error',
                'message' => 'Ride not found.',
            ];
        }
    }

    header('Location: manage_rides.php');
    exit;
}

// Fetch all rides with driver name
$stmt = mysqli_prepare(
    $conn,
    'SELECT r.id, r.source, r.destination, r.ride_date, r.ride_time,
            r.seats_available, r.price, r.car_details, u.name AS driver_name
     FROM rides r
     INNER JOIN users u ON r.driver_id = u.id
     ORDER BY r.ride_date DESC, r.ride_time DESC'
);
mysqli_stmt_execute($stmt);
$rides = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">Manage Rides</h2>
        <p class="text-muted mb-0">View all rides across the platform and remove invalid or outdated listings.</p>
    </div>
    <a href="admin_dashboard.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Back to Dashboard
    </a>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Driver</th>
                    <th>Route</th>
                    <th>Date &amp; Time</th>
                    <th>Car Details</th>
                    <th>Seats Left</th>
                    <th>Price</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rides)): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">No rides found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rides as $r): ?>
                        <tr>
                            <td><?php echo e($r['id']); ?></td>
                            <td class="fw-semibold"><?php echo e($r['driver_name']); ?></td>
                            <td><?php echo e($r['source']); ?> &rarr; <?php echo e($r['destination']); ?></td>
                            <td>
                                <?php echo e(date('d M Y', strtotime($r['ride_date']))); ?><br>
                                <small class="text-muted"><?php echo e(date('h:i A', strtotime($r['ride_time']))); ?></small>
                            </td>
                            <td class="small"><?php echo e($r['car_details']); ?></td>
                            <td><span class="badge bg-primary"><?php echo e($r['seats_available']); ?></span></td>
                            <td>&#8377;<?php echo e(number_format((float)$r['price'], 2)); ?></td>
                            <td>
                                <form action="manage_rides.php" method="POST" class="d-inline"
                                      data-confirm="Delete ride #<?php echo e($r['id']); ?> (<?php echo e($r['source']); ?> to <?php echo e($r['destination']); ?>)?">
                                    <input type="hidden" name="delete_ride_id" value="<?php echo e($r['id']); ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-trash me-1"></i>Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
