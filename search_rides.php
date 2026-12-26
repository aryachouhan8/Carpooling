<?php
/**
 * search_rides.php
 * Search upcoming available rides using City and Station dropdowns (loaded via fetch()).
 * Defaults to upcoming rides from the logged-in user's city.
 * Hides past rides, 0-seat rides, and legacy rides without linked pickup/drop stations.
 */

require_once __DIR__ . '/config/db.php';

$page_title = 'Search Rides';
$current_user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
$user_city_id = !empty($_SESSION['user_city_id']) ? (int)$_SESSION['user_city_id'] : 0;

// Load all cities for dropdowns
$c_stmt = mysqli_prepare($conn, 'SELECT id, name, state FROM cities ORDER BY name ASC');
mysqli_stmt_execute($c_stmt);
$cities = mysqli_fetch_all(mysqli_stmt_get_result($c_stmt), MYSQLI_ASSOC);
mysqli_stmt_close($c_stmt);

$city_names_by_id = [];
foreach ($cities as $c) {
    $city_names_by_id[(int)$c['id']] = $c['name'];
}

$is_search_submitted = isset($_GET['searched']);
$show_all = isset($_GET['all']);

$pickup_city_id = isset($_GET['pickup_city_id']) ? (int)$_GET['pickup_city_id'] : 0;
$pickup_station_val = trim($_GET['pickup_station_id'] ?? '');
$pickup_custom = trim($_GET['pickup_custom'] ?? '');
$pickup_station_id = ($pickup_station_val !== '' && $pickup_station_val !== 'custom') ? (int)$pickup_station_val : 0;

$drop_city_id = isset($_GET['drop_city_id']) ? (int)$_GET['drop_city_id'] : 0;
$drop_station_val = trim($_GET['drop_station_id'] ?? '');
$drop_custom = trim($_GET['drop_custom'] ?? '');
$drop_station_id = ($drop_station_val !== '' && $drop_station_val !== 'custom') ? (int)$drop_station_val : 0;

$ride_date = trim($_GET['ride_date'] ?? '');

// Default to user's city on initial load (when neither searched nor ?all=1)
$is_default_city_filter = false;
if (!$is_search_submitted && !$show_all && $user_city_id > 0) {
    $pickup_city_id = $user_city_id;
    $is_default_city_filter = true;
}

$search_error = '';
$rides = [];

if (
    $is_search_submitted &&
    $pickup_city_id === 0 &&
    $pickup_station_id === 0 &&
    $pickup_custom === '' &&
    $drop_city_id === 0 &&
    $drop_station_id === 0 &&
    $drop_custom === '' &&
    $ride_date === ''
) {
    $search_error = 'Please select at least one search filter (Pickup, Drop, or Date).';
} else {
    // Validate city & station IDs in PHP via prepared statements
    if ($pickup_city_id > 0 && !isset($city_names_by_id[$pickup_city_id])) {
        $search_error = 'Invalid pickup city selected.';
    }

    if ($search_error === '' && $pickup_station_id > 0) {
        $chk = mysqli_prepare($conn, 'SELECT id, city_id FROM stations WHERE id = ? LIMIT 1');
        mysqli_stmt_bind_param($chk, 'i', $pickup_station_id);
        mysqli_stmt_execute($chk);
        $ps_row = mysqli_fetch_assoc(mysqli_stmt_get_result($chk));
        mysqli_stmt_close($chk);
        if (!$ps_row || ($pickup_city_id > 0 && (int)$ps_row['city_id'] !== $pickup_city_id)) {
            $search_error = 'Invalid pickup station selected.';
        }
    }

    if ($search_error === '' && $drop_city_id > 0 && !isset($city_names_by_id[$drop_city_id])) {
        $search_error = 'Invalid drop city selected.';
    }

    if ($search_error === '' && $drop_station_id > 0) {
        $chk = mysqli_prepare($conn, 'SELECT id, city_id FROM stations WHERE id = ? LIMIT 1');
        mysqli_stmt_bind_param($chk, 'i', $drop_station_id);
        mysqli_stmt_execute($chk);
        $ds_row = mysqli_fetch_assoc(mysqli_stmt_get_result($chk));
        mysqli_stmt_close($chk);
        if (!$ds_row || ($drop_city_id > 0 && (int)$ds_row['city_id'] !== $drop_city_id)) {
            $search_error = 'Invalid drop station selected.';
        }
    }

    if ($search_error === '' && $pickup_station_id > 0 && $drop_station_id > 0 && $pickup_station_id === $drop_station_id) {
        $search_error = 'Pickup station and drop station must be different.';
    }

    // Exclude past rides, 0-seat rides, and legacy free-text rides without ", City" or station FK
    $where_clauses = [
        '(r.ride_date > CURDATE() OR (r.ride_date = CURDATE() AND r.ride_time >= CURTIME()))',
        'r.seats_available > 0',
        "(r.pickup_station_id IS NOT NULL OR r.source LIKE '%, %')",
        "(r.drop_station_id IS NOT NULL OR r.destination LIKE '%, %')",
    ];
    $types = '';
    $params = [];

    if ($pickup_city_id > 0) {
        $where_clauses[] = '(ps.city_id = ? OR (r.pickup_station_id IS NULL AND r.source LIKE ?))';
        $types .= 'is';
        $params[] = $pickup_city_id;
        $params[] = '%, ' . $city_names_by_id[$pickup_city_id];
    }

    if ($pickup_station_id > 0) {
        $where_clauses[] = 'r.pickup_station_id = ?';
        $types .= 'i';
        $params[] = $pickup_station_id;
    } elseif ($pickup_station_val === 'custom' && $pickup_custom !== '') {
        $where_clauses[] = 'r.source LIKE ?';
        $types .= 's';
        $params[] = '%' . $pickup_custom . '%';
    }

    if ($drop_city_id > 0) {
        $where_clauses[] = '(ds.city_id = ? OR (r.drop_station_id IS NULL AND r.destination LIKE ?))';
        $types .= 'is';
        $params[] = $drop_city_id;
        $params[] = '%, ' . $city_names_by_id[$drop_city_id];
    }

    if ($drop_station_id > 0) {
        $where_clauses[] = 'r.drop_station_id = ?';
        $types .= 'i';
        $params[] = $drop_station_id;
    } elseif ($drop_station_val === 'custom' && $drop_custom !== '') {
        $where_clauses[] = 'r.destination LIKE ?';
        $types .= 's';
        $params[] = '%' . $drop_custom . '%';
    }

    if ($ride_date !== '') {
        $date_obj = DateTime::createFromFormat('Y-m-d', $ride_date);
        if (!$date_obj || $date_obj->format('Y-m-d') !== $ride_date) {
            $search_error = 'Please enter a valid date.';
        } else {
            $where_clauses[] = 'r.ride_date = ?';
            $types .= 's';
            $params[] = $ride_date;
        }
    }

    if ($search_error === '') {
        $sql = 'SELECT r.id, r.driver_id, r.source, r.destination, r.ride_date, r.ride_time,
                       r.seats_available, r.price, r.car_details, u.name AS driver_name,
                       (SELECT COALESCE(AVG(rv.rating), 0)
                        FROM reviews rv
                        INNER JOIN rides r2 ON rv.ride_id = r2.id
                        WHERE r2.driver_id = r.driver_id) AS driver_avg_rating,
                       (SELECT COUNT(*)
                        FROM reviews rv
                        INNER JOIN rides r2 ON rv.ride_id = r2.id
                        WHERE r2.driver_id = r.driver_id) AS driver_review_count
                FROM rides r
                INNER JOIN users u ON r.driver_id = u.id
                LEFT JOIN stations ps ON r.pickup_station_id = ps.id
                LEFT JOIN stations ds ON r.drop_station_id = ds.id
                WHERE ' . implode(' AND ', $where_clauses) . '
                ORDER BY r.ride_date ASC, r.ride_time ASC';

        $stmt = mysqli_prepare($conn, $sql);
        if ($types !== '') {
            mysqli_stmt_bind_param($stmt, $types, ...$params);
        }
        mysqli_stmt_execute($stmt);
        $rides = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
        mysqli_stmt_close($stmt);
    }
}

// Pre-load stations for currently selected cities so dropdowns stay populated
$pickup_stations = [];
if ($pickup_city_id > 0) {
    $st_stmt = mysqli_prepare($conn, 'SELECT id, name FROM stations WHERE city_id = ? ORDER BY name ASC');
    mysqli_stmt_bind_param($st_stmt, 'i', $pickup_city_id);
    mysqli_stmt_execute($st_stmt);
    $pickup_stations = mysqli_fetch_all(mysqli_stmt_get_result($st_stmt), MYSQLI_ASSOC);
    mysqli_stmt_close($st_stmt);
}

$drop_stations = [];
if ($drop_city_id > 0) {
    $st_stmt = mysqli_prepare($conn, 'SELECT id, name FROM stations WHERE city_id = ? ORDER BY name ASC');
    mysqli_stmt_bind_param($st_stmt, 'i', $drop_city_id);
    mysqli_stmt_execute($st_stmt);
    $drop_stations = mysqli_fetch_all(mysqli_stmt_get_result($st_stmt), MYSQLI_ASSOC);
    mysqli_stmt_close($st_stmt);
}

include __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4">
    <div>
        <h2 class="fw-bold mb-1">Search Rides</h2>
        <p class="text-muted mb-0">
            <?php if ($is_default_city_filter && !empty($_SESSION['user_city_name'])): ?>
                Showing upcoming rides from <strong><?php echo e($_SESSION['user_city_name']); ?></strong> by default.
            <?php else: ?>
                Filter upcoming rides by pickup city/station, drop city/station, or travel date.
            <?php endif; ?>
        </p>
    </div>
    <?php if ($user_city_id > 0): ?>
        <div class="mt-2 mt-md-0">
            <a href="search_rides.php?all=1" class="btn btn-sm btn-outline-primary">Show All Cities</a>
        </div>
    <?php endif; ?>
</div>

<!-- Search Form -->
<div class="card shadow-sm mb-4">
    <div class="card-body p-4">
        <div id="searchClientError" class="alert alert-danger <?php echo $search_error !== '' ? '' : 'd-none'; ?>">
            <?php echo e($search_error); ?>
        </div>

        <form id="searchForm" action="search_rides.php" method="GET" class="row g-3 align-items-end">
            <input type="hidden" name="searched" value="1">

            <div class="col-md-3">
                <label for="pickup_city_id" class="form-label fw-semibold">Pickup City</label>
                <select class="form-select" id="pickup_city_id" name="pickup_city_id"
                        data-station-target="#pickup_station_id">
                    <option value="">-- Any Pickup City --</option>
                    <?php foreach ($cities as $c): ?>
                        <option value="<?php echo e($c['id']); ?>" <?php echo $pickup_city_id === (int)$c['id'] ? 'selected' : ''; ?>>
                            <?php echo e($c['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3">
                <label for="pickup_station_id" class="form-label fw-semibold">Pickup Station / Area</label>
                <select class="form-select" id="pickup_station_id" name="pickup_station_id"
                        data-empty-label="-- Any Pickup Station --"
                        data-allow-custom="true"
                        data-custom-label="-- Other / Custom Address --"
                        data-custom-wrap="#pickup_custom_wrap">
                    <option value="">-- Any Pickup Station --</option>
                    <?php foreach ($pickup_stations as $st): ?>
                        <option value="<?php echo e($st['id']); ?>" <?php echo $pickup_station_val === (string)$st['id'] ? 'selected' : ''; ?>>
                            <?php echo e($st['name']); ?>
                        </option>
                    <?php endforeach; ?>
                    <option value="custom" <?php echo $pickup_station_val === 'custom' ? 'selected' : ''; ?>>-- Other / Custom Address --</option>
                </select>
                <div id="pickup_custom_wrap" class="mt-2 <?php echo $pickup_station_val === 'custom' ? '' : 'd-none'; ?>">
                    <input type="text" class="form-control form-control-sm" id="pickup_custom" name="pickup_custom"
                           value="<?php echo e($pickup_custom); ?>" placeholder="Search pickup address">
                </div>
            </div>

            <div class="col-md-3">
                <label for="drop_city_id" class="form-label fw-semibold">Drop City</label>
                <select class="form-select" id="drop_city_id" name="drop_city_id"
                        data-station-target="#drop_station_id">
                    <option value="">-- Any Drop City --</option>
                    <?php foreach ($cities as $c): ?>
                        <option value="<?php echo e($c['id']); ?>" <?php echo $drop_city_id === (int)$c['id'] ? 'selected' : ''; ?>>
                            <?php echo e($c['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3">
                <label for="drop_station_id" class="form-label fw-semibold">Drop Station / Area</label>
                <select class="form-select" id="drop_station_id" name="drop_station_id"
                        data-empty-label="-- Any Drop Station --"
                        data-allow-custom="true"
                        data-custom-label="-- Other / Custom Address --"
                        data-custom-wrap="#drop_custom_wrap">
                    <option value="">-- Any Drop Station --</option>
                    <?php foreach ($drop_stations as $st): ?>
                        <option value="<?php echo e($st['id']); ?>" <?php echo $drop_station_val === (string)$st['id'] ? 'selected' : ''; ?>>
                            <?php echo e($st['name']); ?>
                        </option>
                    <?php endforeach; ?>
                    <option value="custom" <?php echo $drop_station_val === 'custom' ? 'selected' : ''; ?>>-- Other / Custom Address --</option>
                </select>
                <div id="drop_custom_wrap" class="mt-2 <?php echo $drop_station_val === 'custom' ? '' : 'd-none'; ?>">
                    <input type="text" class="form-control form-control-sm" id="drop_custom" name="drop_custom"
                           value="<?php echo e($drop_custom); ?>" placeholder="Search drop address">
                </div>
            </div>

            <div class="col-md-3">
                <label for="ride_date" class="form-label fw-semibold">Date</label>
                <input type="date" class="form-control" id="ride_date" name="ride_date"
                       value="<?php echo e($ride_date); ?>" min="<?php echo date('Y-m-d'); ?>">
            </div>

            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100 fw-semibold">
                    <i class="bi bi-search me-1"></i>Search
                </button>
                <a href="search_rides.php?all=1" class="btn btn-outline-secondary" title="Clear Filters & Show All">
                    <i class="bi bi-x-lg"></i>
                </a>
            </div>
        </form>
        <div class="form-text mt-2">Select at least one filter (Pickup, Drop, or Date) to search.</div>
    </div>
</div>

<!-- Search Results -->
<?php if ($search_error === ''): ?>
    <?php if (empty($rides)): ?>
        <div class="card shadow-sm">
            <div class="card-body text-center py-5">
                <i class="bi bi-search fs-1 text-muted mb-3 d-block"></i>
                <h5>No rides found</h5>
                <p class="text-muted mb-0">
                    Try changing the pickup/drop city, station, or travel date to see more upcoming rides.
                </p>
            </div>
        </div>
    <?php else: ?>
        <p class="text-muted small mb-3">
            Showing <strong><?php echo e(count($rides)); ?></strong> upcoming available ride(s), sorted by earliest departure.
        </p>

        <div class="row g-3">
            <?php foreach ($rides as $ride): ?>
                <?php
                    $is_own_ride = ($current_user_id > 0 && (int)$ride['driver_id'] === $current_user_id);
                ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card feature-card shadow-sm h-100">
                        <div class="card-body d-flex flex-column p-4">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h5 class="fw-bold text-primary mb-0">
                                    <?php echo e($ride['source']); ?> &rarr; <?php echo e($ride['destination']); ?>
                                </h5>
                                <span class="fs-5 fw-bold text-success ms-2">
                                    &#8377;<?php echo e(number_format((float)$ride['price'], 2)); ?>
                                </span>
                            </div>

                            <p class="text-muted small mb-3">
                                <i class="bi bi-calendar-event me-1"></i><?php echo e(date('d M Y', strtotime($ride['ride_date']))); ?>
                                &nbsp;|&nbsp;
                                <i class="bi bi-clock me-1"></i><?php echo e(date('h:i A', strtotime($ride['ride_time']))); ?>
                            </p>

                            <ul class="list-unstyled small mb-3">
                                <li class="mb-1">
                                    <i class="bi bi-person-fill text-secondary me-2"></i>
                                    <strong>Driver:</strong> <?php echo e($ride['driver_name']); ?>
                                    <?php if ((int)$ride['driver_review_count'] > 0): ?>
                                        <span class="text-warning ms-1 fw-semibold">
                                            <i class="bi bi-star-fill"></i>
                                            <?php echo e(number_format((float)$ride['driver_avg_rating'], 1)); ?>
                                            <span class="text-muted fw-normal">(<?php echo e($ride['driver_review_count']); ?>)</span>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted ms-1">(No ratings yet)</span>
                                    <?php endif; ?>
                                </li>
                                <li class="mb-1">
                                    <i class="bi bi-car-front-fill text-secondary me-2"></i>
                                    <strong>Car:</strong> <?php echo e($ride['car_details']); ?>
                                </li>
                                <li>
                                    <i class="bi bi-people-fill text-secondary me-2"></i>
                                    <strong>Seats Left:</strong>
                                    <span class="badge bg-success"><?php echo e($ride['seats_available']); ?></span>
                                </li>
                            </ul>

                            <div class="mt-auto pt-3 border-top">
                                <?php if ($is_own_ride): ?>
                                    <button type="button" class="btn btn-secondary w-100" disabled>
                                        Your Ride (Cannot Book)
                                    </button>
                                <?php elseif ($current_user_id > 0): ?>
                                    <div class="d-flex gap-2">
                                        <a href="book_ride.php?ride_id=<?php echo e($ride['id']); ?>" class="btn btn-primary flex-grow-1 fw-semibold">
                                            <i class="bi bi-ticket-perforated me-1"></i>Book Now
                                        </a>
                                        <a href="book_ride.php?ride_id=<?php echo e($ride['id']); ?>&mode=offer" class="btn btn-outline-warning text-dark fw-semibold">
                                            Make Offer
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <a href="login.php" class="btn btn-outline-primary w-100 fw-semibold">
                                        Login to Book
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
