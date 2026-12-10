<?php
/**
 * index.php
 * Landing page with hero section and quick links to Register, Login, and Search Rides.
 */

require_once __DIR__ . '/config/db.php';

$page_title = 'Home';

include __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-banner p-4 p-md-5 mb-5 shadow-sm">
    <div class="row align-items-center">
        <div class="col-lg-8">
            <span class="badge bg-light text-primary mb-3 px-3 py-2 fw-semibold">
                <i class="bi bi-geo-alt-fill me-1"></i>Smart Commute Sharing
            </span>
            <h1 class="display-5 fw-bold mb-3">Online Car Pooling System</h1>
            <p class="lead mb-4 opacity-90">
                Share empty car seats with fellow commuters heading the same way. Save fuel, reduce traffic congestion, and travel affordably every day.
            </p>
            <div class="d-flex flex-wrap gap-2">
                <a href="search_rides.php" class="btn btn-light text-primary fw-semibold px-4 py-2">
                    <i class="bi bi-search me-1"></i>Search Rides
                </a>
                <?php if (!isset($_SESSION['user_id'])): ?>
                    <a href="register.php" class="btn btn-outline-light fw-semibold px-4 py-2">
                        <i class="bi bi-person-plus me-1"></i>Register
                    </a>
                    <a href="login.php" class="btn btn-outline-light fw-semibold px-4 py-2">
                        <i class="bi bi-box-arrow-in-right me-1"></i>Login
                    </a>
                <?php else: ?>
                    <a href="dashboard.php" class="btn btn-outline-light fw-semibold px-4 py-2">
                        <i class="bi bi-speedometer2 me-1"></i>Go to Dashboard
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-lg-4 text-center mt-4 mt-lg-0">
            <i class="bi bi-car-front-fill display-1 opacity-75"></i>
        </div>
    </div>
</section>

<!-- Feature Highlights -->
<section class="row g-4 text-center">
    <div class="col-md-4">
        <div class="card feature-card shadow-sm h-100 p-3">
            <div class="card-body">
                <i class="bi bi-plus-circle-fill fs-1 text-primary mb-3 d-block"></i>
                <h5 class="fw-bold">Post a Ride</h5>
                <p class="text-muted small mb-0">
                    Drivers can publish upcoming trips with route, date, time, available seats, price, and car details.
                </p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card feature-card shadow-sm h-100 p-3">
            <div class="card-body">
                <i class="bi bi-search fs-1 text-success mb-3 d-block"></i>
                <h5 class="fw-bold">Search &amp; Book</h5>
                <p class="text-muted small mb-0">
                    Passengers search upcoming rides by route and date and reserve seats with instant seat updates.
                </p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card feature-card shadow-sm h-100 p-3">
            <div class="card-body">
                <i class="bi bi-star-fill fs-1 text-warning mb-3 d-block"></i>
                <h5 class="fw-bold">Rate &amp; Review</h5>
                <p class="text-muted small mb-0">
                    Passengers can leave ratings and feedback after rides to build a trusted carpooling community.
                </p>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
