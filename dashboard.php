<?php
/**
 * dashboard.php
 * Protected user dashboard showing a welcome message and navigation cards.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_check.php';

$page_title = 'Dashboard';

include __DIR__ . '/includes/header.php';
?>

<div class="card shadow-sm mb-4 bg-white">
    <div class="card-body p-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center">
        <div>
            <h2 class="fw-bold mb-1">Welcome, <?php echo e($_SESSION['user_name']); ?>!</h2>
            <p class="text-muted mb-0">
                You are signed in as a <strong><?php echo e(ucfirst($_SESSION['user_role'])); ?></strong>. Choose an action below to get started.
            </p>
        </div>
        <?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?>
            <div class="mt-3 mt-md-0">
                <a href="admin/admin_dashboard.php" class="btn btn-dark">
                    <i class="bi bi-shield-lock me-1"></i>Admin Dashboard
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="row g-4">
    <div class="col-md-6 col-lg-3">
        <div class="card feature-card shadow-sm h-100">
            <div class="card-body d-flex flex-column p-4">
                <i class="bi bi-plus-circle-fill fs-1 text-primary mb-3"></i>
                <h5 class="fw-bold">Post a Ride</h5>
                <p class="text-muted small mb-4">Offer empty seats on your upcoming trip and share fuel costs.</p>
                <a href="post_ride.php" class="btn btn-primary mt-auto w-100">Post a Ride</a>
            </div>
        </div>
    </div>

    <div class="col-md-6 col-lg-3">
        <div class="card feature-card shadow-sm h-100">
            <div class="card-body d-flex flex-column p-4">
                <i class="bi bi-car-front-fill fs-1 text-success mb-3"></i>
                <h5 class="fw-bold">My Rides</h5>
                <p class="text-muted small mb-4">View, edit, or delete the rides you have posted as a driver.</p>
                <a href="my_rides.php" class="btn btn-outline-success mt-auto w-100">My Rides</a>
            </div>
        </div>
    </div>

    <div class="col-md-6 col-lg-3">
        <div class="card feature-card shadow-sm h-100">
            <div class="card-body d-flex flex-column p-4">
                <i class="bi bi-search fs-1 text-info mb-3"></i>
                <h5 class="fw-bold">Search Rides</h5>
                <p class="text-muted small mb-4">Find available upcoming rides by source, destination, and date.</p>
                <a href="search_rides.php" class="btn btn-outline-info mt-auto w-100">Search Rides</a>
            </div>
        </div>
    </div>

    <div class="col-md-6 col-lg-3">
        <div class="card feature-card shadow-sm h-100">
            <div class="card-body d-flex flex-column p-4">
                <i class="bi bi-ticket-perforated-fill fs-1 text-warning mb-3"></i>
                <h5 class="fw-bold">My Bookings</h5>
                <p class="text-muted small mb-4">Track your booked seats, cancel trips, or leave ride reviews.</p>
                <a href="my_bookings.php" class="btn btn-outline-warning text-dark mt-auto w-100">My Bookings</a>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
