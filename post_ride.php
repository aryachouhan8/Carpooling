<?php
/**
 * post_ride.php
 * Allows logged-in users (drivers) to post a new ride.
 * Rejects past dates/times, seats < 1, and price < 1.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_check.php';

$page_title = 'Post a Ride';
$errors = [];

$source = '';
$destination = '';
$ride_date = date('Y-m-d');
$ride_time = '';
$seats_available = '3';
$price = '';
$car_details = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $source = trim($_POST['source'] ?? '');
    $destination = trim($_POST['destination'] ?? '');
    $ride_date = trim($_POST['ride_date'] ?? '');
    $ride_time = trim($_POST['ride_time'] ?? '');
    $seats_available = trim($_POST['seats_available'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $car_details = trim($_POST['car_details'] ?? '');

    // Server-side validation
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

    // Reject past dates/times
    if ($date_obj && $time_obj) {
        $ride_dt = DateTime::createFromFormat('Y-m-d H:i:s', $ride_date . ' ' . $time_obj->format('H:i:s'));
        $now = new DateTime();
        if ($ride_dt < $now) {
            $errors[] = 'Ride date and time cannot be in the past.';
        }
    }

    // Reject seats < 1
    if (filter_var($seats_available, FILTER_VALIDATE_INT) === false || (int)$seats_available < 1 || (int)$seats_available > 10) {
        $errors[] = 'Seats available must be a whole number between 1 and 10.';
    }

    // Reject price < 1
    if (!is_numeric($price) || (float)$price < 1) {
        $errors[] = 'Price per seat must be at least 1.';
    }

    if (strlen($car_details) < 3) {
        $errors[] = 'Please provide valid car details (e.g. model, color, plate number).';
    }

    if (empty($errors)) {
        $driver_id = (int)$_SESSION['user_id'];
        $seats_int = (int)$seats_available;
        $price_float = (float)$price;
        $formatted_time = $time_obj->format('H:i:s');

        $stmt = mysqli_prepare(
            $conn,
            'INSERT INTO rides (driver_id, source, destination, ride_date, ride_time, seats_available, price, car_details)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        mysqli_stmt_bind_param(
            $stmt,
            'issssids',
            $driver_id,
            $source,
            $destination,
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

include __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h3 class="fw-bold mb-1">Post a Ride</h3>
                <p class="text-muted small mb-4">Enter your trip details to share empty seats with passengers.</p>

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
                            <label for="source" class="form-label fw-semibold">Source</label>
                            <input type="text" class="form-control" id="source" name="source" value="<?php echo e($source); ?>" placeholder="e.g. Pune Station" required>
                            <div class="invalid-feedback">Source location is required.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="destination" class="form-label fw-semibold">Destination</label>
                            <input type="text" class="form-control" id="destination" name="destination" value="<?php echo e($destination); ?>" placeholder="e.g. Hinjewadi Phase 2" required>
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
