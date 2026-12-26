<?php
/**
 * post_ride.php
 * Allows logged-in users (drivers) to post a new ride using City & Station dropdowns
 * OR a custom pickup/drop address for each city.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_check.php';

$page_title = 'Post a Ride';
$errors = [];

// Load all cities for dropdowns
$c_stmt = mysqli_prepare($conn, 'SELECT id, name, state FROM cities ORDER BY name ASC');
mysqli_stmt_execute($c_stmt);
$cities = mysqli_fetch_all(mysqli_stmt_get_result($c_stmt), MYSQLI_ASSOC);
mysqli_stmt_close($c_stmt);

$city_names_by_id = [];
foreach ($cities as $c) {
    $city_names_by_id[(int)$c['id']] = $c['name'];
}

$pickup_city_id = !empty($_SESSION['user_city_id']) ? (int)$_SESSION['user_city_id'] : 0;
$pickup_station_val = '';
$pickup_custom = '';
$drop_city_id = 0;
$drop_station_val = '';
$drop_custom = '';
$ride_date = date('Y-m-d');
$ride_time = '';
$seats_available = '3';
$price = '';
$car_details = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pickup_city_id = (int)($_POST['pickup_city_id'] ?? 0);
    $pickup_station_val = trim($_POST['pickup_station_id'] ?? '');
    $pickup_custom = trim($_POST['pickup_custom'] ?? '');
    $drop_city_id = (int)($_POST['drop_city_id'] ?? 0);
    $drop_station_val = trim($_POST['drop_station_id'] ?? '');
    $drop_custom = trim($_POST['drop_custom'] ?? '');
    $ride_date = trim($_POST['ride_date'] ?? '');
    $ride_time = trim($_POST['ride_time'] ?? '');
    $seats_available = trim($_POST['seats_available'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $car_details = trim($_POST['car_details'] ?? '');

    $pickup_station_id = null;
    $drop_station_id = null;
    $source = '';
    $destination = '';

    // Validate pickup city
    if ($pickup_city_id <= 0 || !isset($city_names_by_id[$pickup_city_id])) {
        $errors[] = 'Please select a valid pickup city.';
    } else {
        $pickup_city_name = $city_names_by_id[$pickup_city_id];
        if ($pickup_station_val === 'custom') {
            if (strlen($pickup_custom) < 3) {
                $errors[] = 'Please enter a valid custom pickup address (at least 3 characters).';
            } else {
                $source = $pickup_custom . ', ' . $pickup_city_name;
                $pickup_station_id = null;
            }
        } else {
            $ps_id = (int)$pickup_station_val;
            if ($ps_id <= 0) {
                $errors[] = 'Please select a pickup station or choose Custom Address.';
            } else {
                $ps_stmt = mysqli_prepare(
                    $conn,
                    'SELECT s.id, s.name AS station_name, c.name AS city_name
                     FROM stations s
                     INNER JOIN cities c ON s.city_id = c.id
                     WHERE s.id = ? AND s.city_id = ?
                     LIMIT 1'
                );
                mysqli_stmt_bind_param($ps_stmt, 'ii', $ps_id, $pickup_city_id);
                mysqli_stmt_execute($ps_stmt);
                $pickup_row = mysqli_fetch_assoc(mysqli_stmt_get_result($ps_stmt));
                mysqli_stmt_close($ps_stmt);

                if (!$pickup_row) {
                    $errors[] = 'Selected pickup city or station is invalid.';
                } else {
                    $pickup_station_id = (int)$pickup_row['id'];
                    $source = $pickup_row['station_name'] . ', ' . $pickup_row['city_name'];
                }
            }
        }
    }

    // Validate drop city
    if ($drop_city_id <= 0 || !isset($city_names_by_id[$drop_city_id])) {
        $errors[] = 'Please select a valid drop city.';
    } else {
        $drop_city_name = $city_names_by_id[$drop_city_id];
        if ($drop_station_val === 'custom') {
            if (strlen($drop_custom) < 3) {
                $errors[] = 'Please enter a valid custom drop address (at least 3 characters).';
            } else {
                $destination = $drop_custom . ', ' . $drop_city_name;
                $drop_station_id = null;
            }
        } else {
            $ds_id = (int)$drop_station_val;
            if ($ds_id <= 0) {
                $errors[] = 'Please select a drop station or choose Custom Address.';
            } else {
                $ds_stmt = mysqli_prepare(
                    $conn,
                    'SELECT s.id, s.name AS station_name, c.name AS city_name
                     FROM stations s
                     INNER JOIN cities c ON s.city_id = c.id
                     WHERE s.id = ? AND s.city_id = ?
                     LIMIT 1'
                );
                mysqli_stmt_bind_param($ds_stmt, 'ii', $ds_id, $drop_city_id);
                mysqli_stmt_execute($ds_stmt);
                $drop_row = mysqli_fetch_assoc(mysqli_stmt_get_result($ds_stmt));
                mysqli_stmt_close($ds_stmt);

                if (!$drop_row) {
                    $errors[] = 'Selected drop city or station is invalid.';
                } else {
                    $drop_station_id = (int)$drop_row['id'];
                    $destination = $drop_row['station_name'] . ', ' . $drop_row['city_name'];
                }
            }
        }
    }

    // Pickup and drop must differ
    if ($source !== '' && $destination !== '' && strcasecmp($source, $destination) === 0) {
        $errors[] = 'Pickup location and drop location must be different.';
    }

    $date_obj = DateTime::createFromFormat('Y-m-d', $ride_date);
    if (!$date_obj || $date_obj->format('Y-m-d') !== $ride_date) {
        $errors[] = 'Please enter a valid ride date.';
    }

    $time_obj = DateTime::createFromFormat('H:i', $ride_time) ?: DateTime::createFromFormat('H:i:s', $ride_time);
    if (!$time_obj) {
        $errors[] = 'Please enter a valid departure time.';
    }

    // Reject past dates/times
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
        $errors[] = 'Please provide valid car details (e.g. model, color, plate number).';
    }

    if (empty($errors) && $source !== '' && $destination !== '') {
        $driver_id = (int)$_SESSION['user_id'];
        $seats_int = (int)$seats_available;
        $price_float = (float)$price;
        $formatted_time = $time_obj->format('H:i:s');

        $stmt = mysqli_prepare(
            $conn,
            'INSERT INTO rides (driver_id, source, destination, pickup_station_id, drop_station_id, ride_date, ride_time, seats_available, price, car_details)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        mysqli_stmt_bind_param(
            $stmt,
            'issiissids',
            $driver_id,
            $source,
            $destination,
            $pickup_station_id,
            $drop_station_id,
            $ride_date,
            $formatted_time,
            $seats_int,
            $price_float,
            $car_details
        );

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            $_SESSION['flash'] = [
                'type' => 'success',
                'message' => 'Ride posted successfully!',
            ];
            header('Location: my_rides.php');
            exit;
        } else {
            $errors[] = 'Failed to post ride. Please try again.';
        }
        mysqli_stmt_close($stmt);
    }
}

// Pre-load stations for currently selected cities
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
                <h3 class="fw-bold mb-1">Post a Ride</h3>
                <p class="text-muted small mb-4">Select a station or choose <strong>Other / Custom Address</strong> to enter your own pickup or drop address.</p>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo e($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form id="rideForm" action="post_ride.php" method="POST" novalidate>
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
                            <label for="pickup_station_id" class="form-label fw-semibold">Pickup Point</label>
                            <select class="form-select" id="pickup_station_id" name="pickup_station_id"
                                    data-empty-label="-- Select Pickup Station --"
                                    data-allow-custom="true"
                                    data-custom-label="-- Other / Custom Address --"
                                    data-custom-wrap="#pickup_custom_wrap"
                                    required>
                                <option value="">-- Select Pickup Station --</option>
                                <?php foreach ($pickup_stations as $st): ?>
                                    <option value="<?php echo e($st['id']); ?>" <?php echo $pickup_station_val === (string)$st['id'] ? 'selected' : ''; ?>>
                                        <?php echo e($st['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                                <option value="custom" <?php echo $pickup_station_val === 'custom' ? 'selected' : ''; ?>>-- Other / Custom Address --</option>
                            </select>
                            <div class="invalid-feedback">Please select a pickup station or choose Custom Address.</div>

                            <div id="pickup_custom_wrap" class="mt-2 <?php echo $pickup_station_val === 'custom' ? '' : 'd-none'; ?>">
                                <input type="text" class="form-control" id="pickup_custom" name="pickup_custom"
                                       value="<?php echo e($pickup_custom); ?>" placeholder="Enter custom pickup address (e.g. Rajwada Square)">
                                <div class="invalid-feedback">Please enter a valid custom pickup address (at least 3 characters).</div>
                            </div>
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
                            <label for="drop_station_id" class="form-label fw-semibold">Drop Point</label>
                            <select class="form-select" id="drop_station_id" name="drop_station_id"
                                    data-empty-label="-- Select Drop Station --"
                                    data-allow-custom="true"
                                    data-custom-label="-- Other / Custom Address --"
                                    data-custom-wrap="#drop_custom_wrap"
                                    required>
                                <option value="">-- Select Drop Station --</option>
                                <?php foreach ($drop_stations as $st): ?>
                                    <option value="<?php echo e($st['id']); ?>" <?php echo $drop_station_val === (string)$st['id'] ? 'selected' : ''; ?>>
                                        <?php echo e($st['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                                <option value="custom" <?php echo $drop_station_val === 'custom' ? 'selected' : ''; ?>>-- Other / Custom Address --</option>
                            </select>
                            <div class="invalid-feedback">Please select a drop station or choose Custom Address.</div>

                            <div id="drop_custom_wrap" class="mt-2 <?php echo $drop_station_val === 'custom' ? '' : 'd-none'; ?>">
                                <input type="text" class="form-control" id="drop_custom" name="drop_custom"
                                       value="<?php echo e($drop_custom); ?>" placeholder="Enter custom drop address (e.g. MP Nagar Zone 1)">
                                <div class="invalid-feedback">Please enter a valid custom drop address (at least 3 characters).</div>
                            </div>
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
                            <input type="number" step="0.01" min="1" class="form-control" id="price" name="price" value="<?php echo e($price); ?>" placeholder="e.g. 150" required>
                            <div class="invalid-feedback">Price per seat must be at least 1.</div>
                        </div>

                        <div class="col-12">
                            <label for="car_details" class="form-label fw-semibold">Car Details</label>
                            <input type="text" class="form-control" id="car_details" name="car_details" value="<?php echo e($car_details); ?>" placeholder="e.g. Maruti Swift (White) - MH12AB1234" required>
                            <div class="invalid-feedback">Please enter valid car details.</div>
                        </div>
                    </div>

                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary px-4 fw-semibold">
                            <i class="bi bi-check-circle me-1"></i>Post Ride
                        </button>
                        <a href="my_rides.php" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
