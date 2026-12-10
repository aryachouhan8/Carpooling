<?php
/**
 * admin/admin_dashboard.php
 * Admin-only dashboard showing platform statistics and navigation links.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';
require_admin();

$page_title = 'Admin Dashboard';

// Total users count
$stmt = mysqli_prepare($conn, 'SELECT COUNT(*) AS total FROM users');
mysqli_stmt_execute($stmt);
$total_users = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
mysqli_stmt_close($stmt);

// Total rides count
$stmt = mysqli_prepare($conn, 'SELECT COUNT(*) AS total FROM rides');
mysqli_stmt_execute($stmt);
$total_rides = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
mysqli_stmt_close($stmt);

// Active bookings count
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM bookings WHERE status = 'booked'");
mysqli_stmt_execute($stmt);
$active_bookings = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
mysqli_stmt_close($stmt);

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
    <div>
        <h2 class="fw-bold mb-1"><i class="bi bi-shield-lock text-primary me-2"></i>Admin Dashboard</h2>
        <p class="text-muted mb-0">Monitor system activity and manage users and rides.</p>
    </div>
    <div class="d-flex gap-2 mt-3 mt-md-0">
        <a href="manage_users.php" class="btn btn-primary">
            <i class="bi bi-people me-1"></i>Manage Users
        </a>
        <a href="manage_rides.php" class="btn btn-outline-primary">
            <i class="bi bi-car-front me-1"></i>Manage Rides
        </a>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card feature-card shadow-sm h-100 border-start border-4 border-primary">
            <div class="card-body p-4">
                <div class="text-muted small fw-semibold text-uppercase">Total Users</div>
                <div class="display-5 fw-bold text-primary my-2"><?php echo e($total_users); ?></div>
                <a href="manage_users.php" class="small text-decoration-none">View &amp; manage users &rarr;</a>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card feature-card shadow-sm h-100 border-start border-4 border-success">
            <div class="card-body p-4">
                <div class="text-muted small fw-semibold text-uppercase">Total Rides</div>
                <div class="display-5 fw-bold text-success my-2"><?php echo e($total_rides); ?></div>
                <a href="manage_rides.php" class="small text-decoration-none">View &amp; manage rides &rarr;</a>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card feature-card shadow-sm h-100 border-start border-4 border-warning">
            <div class="card-body p-4">
                <div class="text-muted small fw-semibold text-uppercase">Active Bookings</div>
                <div class="display-5 fw-bold text-warning my-2"><?php echo e($active_bookings); ?></div>
                <span class="small text-muted">Currently booked reservations</span>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
