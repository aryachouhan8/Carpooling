<?php
/**
 * add_review.php
 * Allows a passenger to rate (1-5) and comment on a ride they booked,
 * only once per ride and only after the ride date/time has passed.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_check.php';
require_once __DIR__ . '/includes/not_found.php';

$page_title = 'Add Review';
$user_id = (int)$_SESSION['user_id'];
$ride_id = isset($_GET['ride_id']) ? (int)$_GET['ride_id'] : (int)($_POST['ride_id'] ?? 0);

if ($ride_id <= 0) {
    render_not_found('Ride Not Found', 'The ride ID provided is invalid or missing.', 'my_bookings.php', 'Back to My Bookings');
}

// Fetch ride + driver details + whether ride date/time has passed
$stmt = mysqli_prepare(
    $conn,
    'SELECT r.id, r.driver_id, r.source, r.destination, r.ride_date, r.ride_time,
            u.name AS driver_name,
            (r.ride_date < CURDATE() OR (r.ride_date = CURDATE() AND r.ride_time < CURTIME())) AS has_passed
     FROM rides r
     INNER JOIN users u ON r.driver_id = u.id
     WHERE r.id = ?
     LIMIT 1'
);
mysqli_stmt_bind_param($stmt, 'i', $ride_id);
mysqli_stmt_execute($stmt);
$ride = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$ride) {
    render_not_found('Ride Not Found', 'No ride was found with ID #' . $ride_id . '.', 'my_bookings.php', 'Back to My Bookings');
}

// Check passenger booking eligibility (must have an active/completed 'booked' booking and not be driver)
$b_stmt = mysqli_prepare(
    $conn,
    "SELECT id FROM bookings WHERE ride_id = ? AND passenger_id = ? AND status = 'booked' LIMIT 1"
);
mysqli_stmt_bind_param($b_stmt, 'ii', $ride_id, $user_id);
mysqli_stmt_execute($b_stmt);
$has_booked = (bool)mysqli_fetch_assoc(mysqli_stmt_get_result($b_stmt));
mysqli_stmt_close($b_stmt);

// Check if user already reviewed this ride
$r_stmt = mysqli_prepare(
    $conn,
    'SELECT id FROM reviews WHERE ride_id = ? AND reviewer_id = ? LIMIT 1'
);
mysqli_stmt_bind_param($r_stmt, 'ii', $ride_id, $user_id);
mysqli_stmt_execute($r_stmt);
$already_reviewed = (bool)mysqli_fetch_assoc(mysqli_stmt_get_result($r_stmt));
mysqli_stmt_close($r_stmt);

$is_driver = ((int)$ride['driver_id'] === $user_id);
$has_passed = ((int)$ride['has_passed'] === 1);

if ($is_driver) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Drivers cannot review their own ride.'];
    header('Location: my_rides.php');
    exit;
}

if (!$has_booked) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Only passengers who booked this ride can submit a review.'];
    header('Location: my_bookings.php');
    exit;
}

if (!$has_passed) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'You can submit a review only after the ride date and time have passed.'];
    header('Location: my_bookings.php');
    exit;
}

if ($already_reviewed) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'You have already reviewed this ride.'];
    header('Location: my_bookings.php');
    exit;
}

$errors = [];
$rating = '5';
$comment = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = trim($_POST['rating'] ?? '');
    $comment = trim($_POST['comment'] ?? '');

    if (filter_var($rating, FILTER_VALIDATE_INT) === false || (int)$rating < 1 || (int)$rating > 5) {
        $errors[] = 'Rating must be between 1 and 5.';
    }
    if (strlen($comment) < 3) {
        $errors[] = 'Please enter a comment (at least 3 characters).';
    }

    if (empty($errors)) {
        $rating_int = (int)$rating;
        $ins_stmt = mysqli_prepare(
            $conn,
            'INSERT INTO reviews (ride_id, reviewer_id, rating, comment) VALUES (?, ?, ?, ?)'
        );
        mysqli_stmt_bind_param($ins_stmt, 'iiis', $ride_id, $user_id, $rating_int, $comment);

        if (mysqli_stmt_execute($ins_stmt)) {
            mysqli_stmt_close($ins_stmt);
            $_SESSION['flash'] = [
                'type' => 'success',
                'message' => 'Thank you! Your review has been submitted.',
            ];
            header('Location: my_bookings.php');
            exit;
        } else {
            $errors[] = 'Could not save your review. Please try again.';
        }
        mysqli_stmt_close($ins_stmt);
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h3 class="fw-bold mb-1">Rate &amp; Review Ride</h3>
                <p class="text-muted small mb-4">Share feedback about your trip with <?php echo e($ride['driver_name']); ?>.</p>

                <div class="bg-light rounded p-3 mb-4 small">
                    <div class="fw-bold text-primary mb-1">
                        <?php echo e($ride['source']); ?> &rarr; <?php echo e($ride['destination']); ?>
                    </div>
                    <div>
                        <i class="bi bi-calendar-event me-1"></i><?php echo e(date('d M Y', strtotime($ride['ride_date']))); ?>
                        &nbsp;|&nbsp;
                        <i class="bi bi-clock me-1"></i><?php echo e(date('h:i A', strtotime($ride['ride_time']))); ?>
                    </div>
                </div>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0 ps-3">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo e($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form id="reviewForm" action="add_review.php?ride_id=<?php echo e($ride_id); ?>" method="POST" novalidate>
                    <input type="hidden" name="ride_id" value="<?php echo e($ride_id); ?>">

                    <div class="mb-3">
                        <label for="rating" class="form-label fw-semibold">Rating (1 to 5)</label>
                        <select class="form-select" id="rating" name="rating" required>
                            <option value="5" <?php echo $rating === '5' ? 'selected' : ''; ?>>5 - Excellent</option>
                            <option value="4" <?php echo $rating === '4' ? 'selected' : ''; ?>>4 - Good</option>
                            <option value="3" <?php echo $rating === '3' ? 'selected' : ''; ?>>3 - Average</option>
                            <option value="2" <?php echo $rating === '2' ? 'selected' : ''; ?>>2 - Poor</option>
                            <option value="1" <?php echo $rating === '1' ? 'selected' : ''; ?>>1 - Very Poor</option>
                        </select>
                        <div class="invalid-feedback">Please select a rating between 1 and 5.</div>
                    </div>

                    <div class="mb-3">
                        <label for="comment" class="form-label fw-semibold">Comment</label>
                        <textarea class="form-control" id="comment" name="comment" rows="3"
                                  placeholder="How was the ride?" required><?php echo e($comment); ?></textarea>
                        <div class="invalid-feedback">Please enter a comment (at least 3 characters).</div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary px-4 fw-semibold">
                            <i class="bi bi-star-fill me-1"></i>Submit Review
                        </button>
                        <a href="my_bookings.php" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
