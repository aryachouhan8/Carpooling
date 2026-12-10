<?php
/**
 * delete_ride.php
 * Deletes a ride via POST request after verifying ownership (driver_id = user_id).
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['flash'] = [
        'type' => 'error',
        'message' => 'Invalid request method for deleting a ride.',
    ];
    header('Location: my_rides.php');
    exit;
}

$ride_id = (int)($_POST['ride_id'] ?? 0);
$user_id = (int)$_SESSION['user_id'];

if ($ride_id <= 0) {
    $_SESSION['flash'] = [
        'type' => 'error',
        'message' => 'Invalid ride ID.',
    ];
    header('Location: my_rides.php');
    exit;
}

// Delete only if the ride belongs to the logged-in driver
$stmt = mysqli_prepare($conn, 'DELETE FROM rides WHERE id = ? AND driver_id = ?');
mysqli_stmt_bind_param($stmt, 'ii', $ride_id, $user_id);
mysqli_stmt_execute($stmt);
$affected = mysqli_stmt_affected_rows($stmt);
mysqli_stmt_close($stmt);

if ($affected > 0) {
    $_SESSION['flash'] = [
        'type' => 'success',
        'message' => 'Ride deleted successfully.',
    ];
} else {
    $_SESSION['flash'] = [
        'type' => 'error',
        'message' => 'Access denied: Ride not found or you are not the owner of this ride.',
    ];
}

header('Location: my_rides.php');
exit;
