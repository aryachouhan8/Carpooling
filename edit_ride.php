<?php
/**
 * edit_ride.php
 * Allows only the ride owner (driver) to edit an existing ride.
 * Uses prepared statements and strict ownership checks.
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

// Fetch ride by ID first so we distinguish 404 vs unauthorized access
$stmt = mysqli_prepare(
    $conn,
    'SELECT id, driver_id, source, destination, ride_date, ride_time, seats_available, price, car_details
     FROM rides
     WHERE id = ?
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

$errors = [];
$source = $ride['source'];
$destination = $ride['destination'];
$ride_date = $ride['ride_date'];
$ride_time = substr($ride['ride_time'], 0, 5);
$seats_available = (string)$ride['seats_available'];
$price = (string)$ride['price'];
$car_details = $ride['car_details'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $source = trim($_POST['source'] ?? '');
    $destination = trim($_POST['destination'] ?? '');
    $ride_date = trim($_POST['ride_date'] ?? '');
    $ride_time = trim($_POST['ride_time'] ?? '');
    $seats_available = trim($_POST['seats_available'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $car_details = trim($_POST['car_details'] ?? '');

    if ($source === '') {
        $errors[] = 'Source location is required.';
    }
    if ($destination === '') {
        $errors[] = 'Destination location is required.';
    } elseif (strcasecmp($source, $destination) === 0) {
        $errors[] = 'Source and destination cannot be the same.';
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

    if (empty($errors)) {
        $seats_int = (int)$seats_available;
        $price_float = (float)$price;
        $formatted_time = $time_obj->format('H:i:s');

        $upd_stmt = mysqli_prepare(
            $conn,
            'UPDATE rides
             SET source = ?, destination = ?, ride_date = ?, ride_time = ?,
                 seats_available = ?, price = ?, car_details = ?
             WHERE id = ? AND driver_id = ?'
        );
        mysqli_stmt_bind_param(
            $upd_stmt,
            'ssssidsii',
            $source,
            $destination,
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

include __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h3 class="fw-bold mb-1">Edit Ride</h3>
                <p class="text-muted small mb-4">Update your ride route, schedule, seats, or fare.</p>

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
                            <label for="source" class="form-label fw-semibold">Source</label>
                            <input type="text" class="form-control" id="source" name="source" value="<?php echo e($source); ?>" required>
                            <div class="invalid-feedback">Source location is required.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="destination" class="form-label fw-semibold">Destination</label>
                            <input type="text" class="form-control" id="destination" name="destination" value="<?php echo e($destination); ?>" required>
                            <div class="invalid-feedback">Destination location is required.</div>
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
