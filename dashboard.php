<?php
/**
 * dashboard.php
 * Protected user dashboard showing a welcome message, user's city,
 * navigation cards, and upcoming rides from the user's city by default.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_check.php';

$page_title = 'Dashboard';
$user_id = (int)$_SESSION['user_id'];
$user_city_id = !empty($_SESSION['user_city_id']) ? (int)$_SESSION['user_city_id'] : 0;
$user_city_name = $_SESSION['user_city_name'] ?? '';

// Fetch upcoming rides with valid stations or custom "Address, City" format, filtered by user's city if set
$where = [
    '(r.ride_date > CURDATE() OR (r.ride_date = CURDATE() AND r.ride_time >= CURTIME()))',
    'r.seats_available > 0',
    "(r.pickup_station_id IS NOT NULL OR r.source LIKE '%, %')",
    "(r.drop_station_id IS NOT NULL OR r.destination LIKE '%, %')",
];
$types = '';
$params = [];

if ($user_city_id > 0) {
    $where[] = '(ps.city_id = ? OR (r.pickup_station_id IS NULL AND r.source LIKE ?))';
    $types .= 'is';
    $params[] = $user_city_id;
    $params[] = '%, ' . $user_city_name;
}

$sql = 'SELECT r.id, r.driver_id, r.source, r.destination, r.ride_date, r.ride_time,
               r.seats_available, r.price, r.car_details, u.name AS driver_name
        FROM rides r
        INNER JOIN users u ON r.driver_id = u.id
        LEFT JOIN stations ps ON r.pickup_station_id = ps.id
        LEFT JOIN stations ds ON r.drop_station_id = ds.id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY r.ride_date ASC, r.ride_time ASC
        LIMIT 6';

$stmt = mysqli_prepare($conn, $sql);
if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$city_rides = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

include __DIR__ . '/includes/header.php';
?>

<div class="card shadow-sm mb-4 bg-white">
    <div class="card-body p-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center">
        <div>
            <h2 class="fw-bold mb-1">Welcome, <?php echo e($_SESSION['user_name']); ?>!</h2>
            <p class="text-muted mb-0">
                You are signed in as a <strong><?php echo e(ucfirst($_SESSION['user_role'])); ?></strong>
                <?php if ($user_city_name !== ''): ?>
                    &bull; City: <strong class="text-primary"><?php echo e($user_city_name); ?></strong>
                <?php endif; ?>
            </p>
        </div>
        <div class="mt-3 mt-md-0 d-flex flex-wrap gap-2">
            <a href="select_city.php" class="btn btn-outline-primary">
                <i class="bi bi-geo-alt me-1"></i><?php echo $user_city_name !== '' ? 'Change City' : 'Choose City'; ?>
            </a>
            <?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?>
                <a href="admin/admin_dashboard.php" class="btn btn-dark">
                    <i class="bi bi-shield-lock me-1"></i>Admin Dashboard
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="row g-4 mb-5">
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
                <p class="text-muted small mb-4">Find available upcoming rides by city, station, and date.</p>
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

<!-- Upcoming Rides from User's City -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0">
        Upcoming Rides<?php echo $user_city_name !== '' ? ' from ' . e($user_city_name) : ''; ?>
    </h4>
    <a href="search_rides.php" class="btn btn-sm btn-outline-primary">Search All Rides</a>
</div>

<?php if (empty($city_rides)): ?>
    <div class="card shadow-sm">
        <div class="card-body text-center py-4">
            <p class="text-muted mb-2">
                No upcoming rides departing from <?php echo $user_city_name !== '' ? e($user_city_name) : 'your city'; ?> right now.
            </p>
            <div class="d-flex justify-content-center gap-2">
                <a href="post_ride.php" class="btn btn-sm btn-primary">Post a Ride</a>
                <a href="search_rides.php?all=1" class="btn btn-sm btn-outline-secondary">Browse All Cities</a>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($city_rides as $ride): ?>
            <?php $is_own = ((int)$ride['driver_id'] === $user_id); ?>
            <div class="col-md-6 col-lg-4">
                <div class="card feature-card shadow-sm h-100">
                    <div class="card-body d-flex flex-column p-4">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h6 class="fw-bold text-primary mb-0">
                                <?php echo e($ride['source']); ?> &rarr; <?php echo e($ride['destination']); ?>
                            </h6>
                            <span class="fw-bold text-success ms-2">&#8377;<?php echo e(number_format((float)$ride['price'], 2)); ?></span>
                        </div>
                        <p class="text-muted small mb-2">
                            <i class="bi bi-calendar-event me-1"></i><?php echo e(date('d M Y', strtotime($ride['ride_date']))); ?>
                            &nbsp;|&nbsp;
                            <i class="bi bi-clock me-1"></i><?php echo e(date('h:i A', strtotime($ride['ride_time']))); ?>
                        </p>
                        <p class="small mb-1"><strong>Driver:</strong> <?php echo e($ride['driver_name']); ?></p>
                        <p class="small mb-3"><strong>Seats Left:</strong> <span class="badge bg-success"><?php echo e($ride['seats_available']); ?></span></p>
                        <div class="mt-auto pt-2 border-top">
                            <?php if ($is_own): ?>
                                <button type="button" class="btn btn-sm btn-secondary w-100" disabled>Your Ride</button>
                            <?php else: ?>
                                <a href="book_ride.php?ride_id=<?php echo e($ride['id']); ?>" class="btn btn-sm btn-primary w-100">Book Now</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
