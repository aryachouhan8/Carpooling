<?php
/**
 * includes/navbar.php
 * Dynamic navigation bar that adapts links based on login state and user role.
 */

$base_url = defined('BASE_URL') ? BASE_URL : '/carpool/';
$current_page = basename($_SERVER['PHP_SELF']);
$is_logged_in = isset($_SESSION['user_id']);
$user_role = $_SESSION['user_role'] ?? 'user';
$is_admin = $is_logged_in && ($user_role === 'admin');
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center" href="<?php echo e($base_url); ?>index.php">
            <i class="bi bi-car-front-fill me-2 fs-4"></i>
            <span>CarPool</span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page === 'index.php' ? 'active fw-semibold' : ''; ?>" href="<?php echo e($base_url); ?>index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $current_page === 'search_rides.php' ? 'active fw-semibold' : ''; ?>" href="<?php echo e($base_url); ?>search_rides.php">Search Rides</a>
                </li>

                <?php if ($is_logged_in): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page === 'dashboard.php' ? 'active fw-semibold' : ''; ?>" href="<?php echo e($base_url); ?>dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page === 'post_ride.php' ? 'active fw-semibold' : ''; ?>" href="<?php echo e($base_url); ?>post_ride.php">Post Ride</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page === 'my_rides.php' ? 'active fw-semibold' : ''; ?>" href="<?php echo e($base_url); ?>my_rides.php">My Rides</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo $current_page === 'my_bookings.php' ? 'active fw-semibold' : ''; ?>" href="<?php echo e($base_url); ?>my_bookings.php">My Bookings</a>
                    </li>

                    <?php if ($is_admin): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle <?php echo in_array($current_page, ['admin_dashboard.php', 'manage_users.php', 'manage_rides.php'], true) ? 'active fw-semibold' : ''; ?>"
                               href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-shield-lock me-1"></i>Admin
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="<?php echo e($base_url); ?>admin/admin_dashboard.php">Admin Dashboard</a></li>
                                <li><a class="dropdown-item" href="<?php echo e($base_url); ?>admin/manage_users.php">Manage Users</a></li>
                                <li><a class="dropdown-item" href="<?php echo e($base_url); ?>admin/manage_rides.php">Manage Rides</a></li>
                            </ul>
                        </li>
                    <?php endif; ?>
                <?php endif; ?>
            </ul>

            <ul class="navbar-nav ms-auto align-items-lg-center">
                <?php if ($is_logged_in): ?>
                    <li class="nav-item me-lg-2 mb-2 mb-lg-0">
                        <a class="btn btn-outline-light btn-sm" href="<?php echo e($base_url); ?>select_city.php" title="Change Your City">
                            <i class="bi bi-geo-alt-fill me-1"></i><?php echo e(!empty($_SESSION['user_city_name']) ? $_SESSION['user_city_name'] : 'Set City'); ?>
                        </a>
                    </li>
                    <li class="nav-item me-lg-3 text-white-50 small py-2 py-lg-0">
                        <i class="bi bi-person-circle me-1 text-white"></i>
                        <span class="text-white fw-semibold"><?php echo e($_SESSION['user_name'] ?? 'User'); ?></span>
                        <?php if ($is_admin): ?>
                            <span class="badge bg-warning text-dark ms-1">Admin</span>
                        <?php endif; ?>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-outline-light btn-sm" href="<?php echo e($base_url); ?>logout.php">Logout</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item me-2 mb-2 mb-lg-0">
                        <a class="btn btn-outline-light btn-sm" href="<?php echo e($base_url); ?>login.php">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-light btn-sm text-primary fw-semibold" href="<?php echo e($base_url); ?>register.php">Register</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
