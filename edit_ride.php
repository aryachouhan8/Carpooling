<?php
/**
 * edit_ride.php
 * Allows only the ride owner (driver) to edit an existing ride using City & Station dropdowns.
 * Updating pickup_station_id & drop_station_id also activates legacy rides in search/dashboard.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/not_found.php';

$page_title = 'Edit Ride';
$user_id = (int)$_SESSION['user_id'];
$ride_id = isset($_GET['id']) ? (int)$_GET['id'] : (int)($_POST['ride_id'] ?? 0);

if ($ride_id <= 0) {
    render_not_found('Ride Not Found', 'The ride ID provided is invalid.', 'my_rides.php', 'Back to My Rides');
}

// Fetch ride + station city IDs so we distinguish 404 vs unauthorized access
$stmt = mysqli_prepare(
    $conn,
    'SELECT r.id, r.driver_id, r.source, r.destination, r.pickup_station_id, r.drop_station_id,
            r.ride_date, r.ride_time, r.seats_available, r.price, r.car_details,
            ps.city_id AS pickup_city_id, ds.city_id AS drop_city_id
     FROM rides r
     LEFT JOIN stations ps ON r.pickup_station_id = ps.id
     LEFT JOIN stations ds ON r.drop_station_id = ds.id
     WHERE r.id = ?
     LIMIT 1'
);
mysqli_stmt_bind_param($stmt, 'i', $ride_id);
mysqli_stmt_execute($stmt);
$ride = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$ride) {
    render_not_found('Ride Not Found', 'No ride exists with ID #' . $ride_id . '.', 'my_rides.php', 'Back to My Rides');
}

if ((int)$ride['driver_id'] !== $user_id) {
    $_SESSION['flash'] = [
        'type' => 'error',
        'message' => 'Access denied: Ride not found or you are not the owner of this ride.',
    ];
    header('Location: my_rides.php');
    exit;
}

// Load all cities
$c_stmt = mysqli_prepare($conn, 'SELECT id, name, state FROM cities ORDER BY name ASC');
mysqli_stmt_execute($c_stmt);
$cities = mysqli_fetch_all(mysqli_stmt_get_result($c_stmt), MYSQLI_ASSOC);
mysqli_stmt_close($c_stmt);

$errors = [];
$pickup_city_id = !empty($ride['pickup_city_id']) ? (int)$ride['pickup_city_id'] : 0;
$pickup_station_id = !empty($ride['pickup_station_id']) ? (int)$ride['pickup_station_id'] : 0;
$drop_city_id = !empty($ride['drop_city_id']) ? (int)$ride['drop_city_id'] : 0;
$drop_station_id = !empty($ride['drop_station_id']) ? (int)$ride['drop_station_id'] : 0;
$ride_date = $ride['ride_date'];
$ride_time = substr($ride['ride_time'], 0, 5);
$seats_available = (string)$ride['seats_available'];
$price = (string)$ride['price'];
$car_details = $ride['car_details'];
$is_legacy_ride = ($pickup_station_id === 0 || $drop_station_id === 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pickup_city_id = (int)($_POST['pickup_city_id'] ?? 0);
    $pickup_station_id = (int)($_POST['pickup_station_id'] ?? 0);
    $drop_city_id = (int)($_POST['drop_city_id'] ?? 0);
    $drop_station_id = (int)($_POST['drop_station_id'] ?? 0);
    $ride_date = trim($_POST['ride_date'] ?? '');
    $ride_time = trim($_POST['ride_time'] ?? '');
    $seats_available = trim($_POST['seats_available'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $car_details = trim($_POST['car_details'] ?? '');

    // Validate pickup city & station
    $pickup_row = null;
    if ($pickup_city_id <= 0 || $pickup_station_id <= 0) {
        $errors[] = 'Please select both pickup city and pickup station.';
    } else {
        $ps_stmt = mysqli_prepare(
            $conn,
            'SELECT s.id, s.name AS station_name, c.name AS city_name
             FROM stations s
             INNER JOIN cities c ON s.city_id = c.id
             WHERE s.id = ? AND s.city_id = ?
             LIMIT 1'
        );
        mysqli_stmt_bind_param($ps_stmt, 'ii', $pickup_station_id, $pickup_city_id);
        mysqli_stmt_execute($ps_stmt);
        $pickup_row = mysqli_fetch_assoc(mysqli_stmt_get_result($ps_stmt));
        mysqli_stmt_close($ps_stmt);

        if (!$pickup_row) {
            $errors[] = 'Selected pickup city or station is invalid.';
        }
    }

    // Validate drop city & station
    $drop_row = null;
    if ($drop_city_id <= 0 || $drop_station_id <= 0) {
        $errors[] = 'Please select both drop city and drop station.';
    } else {
        $ds_stmt = mysqli_prepare(
            $conn,
            'SELECT s.id, s.name AS station_name, c.name AS city_name
             FROM stations s
             INNER JOIN cities c ON s.city_id = c.id
             WHERE s.id = ? AND s.city_id = ?
             LIMIT 1'
        );
        mysqli_stmt_bind_param($ds_stmt, 'ii', $drop_station_id, $drop_city_id);
        mysqli_stmt_execute($ds_stmt);
        $drop_row = mysqli_fetch_assoc(mysqli_stmt_get_result($ds_stmt));
        mysqli_stmt_close($ds_stmt);

        if (!$drop_row) {
            $errors[] = 'Selected drop city or station is invalid.';
        }
    }

    // Pickup and drop must differ
    if ($pickup_station_id > 0 && $drop_station_id > 0 && $pickup_station_id === $drop_station_id) {
        $errors[] = 'Pickup station and drop station must be different.';
    }

    $date_obj = DateTime::createFromFormat('Y-m-d', $ride_date);
    if (!$date_obj || $date_obj->format('Y-m-d') !== $ride_date) {
        $errors[] = 'Please enter a valid ride date.';
    }

    $time_obj = DateTime::createFromFormat('H:i', $ride_time) ?: DateTime::createFromFormat('H:i:s', $ride_time);
    if (!$time_obj) {
        $errors[] = 'Please enter a valid departure time.';
    }

    if ($date_obj && $time_obj) {
        $ride_dt = DateTime::createFromFormat('Y-m-d H:i:s', $ride_date . ' ' . $time_obj->format('H:i:s'));
        $now = new DateTime();
        if ($ride_dt < $now) {
            $errors[] = 'Ride date and time cannot be in the past.';
        }
    }

    if (filter_var($seats_available, FILTER_VALIDATE_INT) === false || (int)$seats_available < 1 || (int)$seats_available > 10) {
        $errors[] = 'Seats available must be a whole number between 1 and 10.';
    }

    if (!is_numeric($price) || (float)$price < 1) {
        $errors[] = 'Price per seat must be at least 1.';
    }

    if (strlen($car_details) < 3) {
        $errors[] = 'Please provide valid car details.';
    }

    if (empty($errors) && $pickup_row && $drop_row) {
        $source = $pickup_row['station_name'] . ', ' . $pickup_row['city_name'];
        $destination = $drop_row['station_name'] . ', ' . $drop_row['city_name'];
        $seats_int = (int)$seats_available;
        $price_float = (float)$price;
        $formatted_time = $time_obj->format('H:i:s');

        $upd_stmt = mysqli_prepare(
            $conn,
            'UPDATE rides
             SET source = ?, destination = ?, pickup_station_id = ?, drop_station_id = ?,
                 ride_date = ?, ride_time = ?, seats_available = ?, price = ?, car_details = ?
             WHERE id = ? AND driver_id = ?'
        );
        mysqli_stmt_bind_param(
            $upd_stmt,
            'ssiissidsii',
            $source,
            $destination,
            $pickup_station_id,
            $drop_station_id,
            $ride_date,
            $formatted_time,
            $seats_int,
            $price_float,
            $car_details,
            $ride_id,
            $user_id
        );

        if (mysqli_stmt_execute($upd_stmt)) {
            mysqli_stmt_close($upd_stmt);
            $_SESSION['flash'] = [
                'type' => 'success',
                'message' => 'Ride updated successfully!',
            ];
            header('Location: my_rides.php');
            exit;
        } else {
            $errors[] = 'Failed to update ride. Please try again.';
        }
        mysqli_stmt_close($upd_stmt);
    }
}

// Pre-load stations for currently selected pickup & drop cities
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

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h3 class="fw-bold mb-1">Edit Ride</h3>
                <p class="text-muted small mb-4">Update your ride's pickup/drop stations, schedule, seats, or fare.</p>

                <?php if ($is_legacy_ride): ?>
                    <div class="alert alert-warning small">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        <strong>Previous route:</strong> <?php echo e($ride['source']); ?> &rarr; <?php echo e($ride['destination']); ?>.
                        Please select a pickup and drop city/station below so passengers can find this ride in search.
                    </div>
                <?php endif; ?>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo e($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form id="rideForm" action="edit_ride.php?id=<?php echo e($ride_id); ?>" method="POST" novalidate>
                    <input type="hidden" name="ride_id" value="<?php echo e($ride_id); ?>">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="pickup_city_id" class="form-label fw-semibold">Pickup City</label>
                            <select class="form-select" id="pickup_city_id" name="pickup_city_id"
                                    data-station-target="#pickup_station_id" required>
                                <option value="">-- Select Pickup City --</option>
                                <?php foreach ($cities as $c): ?>
                                    <option value="<?php echo e($c['id']); ?>" <?php echo $pickup_city_id === (int)$c['id'] ? 'selected' : ''; ?>>
                                        <?php echo e($c['name']); ?> (<?php echo e($c['state']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback">Please select a pickup city.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="pickup_station_id" class="form-label fw-semibold">Pickup Station</label>
                            <select class="form-select" id="pickup_station_id" name="pickup_station_id"
                                    data-empty-label="-- Select Pickup Station --"
                                    <?php echo $pickup_city_id <= 0 ? 'disabled' : ''; ?> required>
                                <option value="">-- Select Pickup Station --</option>
                                <?php foreach ($pickup_stations as $st): ?>
                                    <option value="<?php echo e($st['id']); ?>" <?php echo $pickup_station_id === (int)$st['id'] ? 'selected' : ''; ?>>
                                        <?php echo e($st['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback">Please select a pickup station.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="drop_city_id" class="form-label fw-semibold">Drop City</label>
                            <select class="form-select" id="drop_city_id" name="drop_city_id"
                                    data-station-target="#drop_station_id" required>
                                <option value="">-- Select Drop City --</option>
                                <?php foreach ($cities as $c): ?>
                                    <option value="<?php echo e($c['id']); ?>" <?php echo $drop_city_id === (int)$c['id'] ? 'selected' : ''; ?>>
                                        <?php echo e($c['name']); ?> (<?php echo e($c['state']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback">Please select a drop city.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="drop_station_id" class="form-label fw-semibold">Drop Station</label>
                            <select class="form-select" id="drop_station_id" name="drop_station_id"
                                    data-empty-label="-- Select Drop Station --"
                                    <?php echo $drop_city_id <= 0 ? 'disabled' : ''; ?> required>
                                <option value="">-- Select Drop Station --</option>
                                <?php foreach ($drop_stations as $st): ?>
                                    <option value="<?php echo e($st['id']); ?>" <?php echo $drop_station_id === (int)$st['id'] ? 'selected' : ''; ?>>
                                        <?php echo e($st['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback">Please select a drop station.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="ride_date" class="form-label fw-semibold">Ride Date</label>
                            <input type="date" class="form-control" id="ride_date" name="ride_date" value="<?php echo e($ride_date); ?>" min="<?php echo date('Y-m-d'); ?>" required>
                            <div class="invalid-feedback">Please select a valid future date.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="ride_time" class="form-label fw-semibold">Departure Time</label>
                            <input type="time" class="form-control" id="ride_time" name="ride_time" value="<?php echo e($ride_time); ?>" required>
                            <div class="invalid-feedback">Please select a valid departure time.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="seats_available" class="form-label fw-semibold">Seats Available</label>
                            <input type="number" class="form-control" id="seats_available" name="seats_available" value="<?php echo e($seats_available); ?>" min="1" max="10" required>
                            <div class="invalid-feedback">Seats available must be between 1 and 10.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="price" class="form-label fw-semibold">Price per Seat (&#8377;)</label>
                            <input type="number" step="0.01" min="1" class="form-control" id="price" name="price" value="<?php echo e($price); ?>" required>
                            <div class="invalid-feedback">Price per seat must be at least 1.</div>
                        </div>

                        <div class="col-12">
                            <label for="car_details" class="form-label fw-semibold">Car Details</label>
                            <input type="text" class="form-control" id="car_details" name="car_details" value="<?php echo e($car_details); ?>" required>
                            <div class="invalid-feedback">Please enter valid car details.</div>
                        </div>
                    </div>

                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary px-4 fw-semibold">
                            <i class="bi bi-save me-1"></i>Save Changes
                        </button>
                        <a href="my_rides.php" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
