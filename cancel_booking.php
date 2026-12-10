<?php
/**
 * cancel_booking.php
 * Cancels an active future booking inside a MySQL transaction
 * and restores the booked seats back to rides.seats_available.
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['flash'] = [
        'type' => 'error',
        'message' => 'Invalid request method.',
    ];
    header('Location: my_bookings.php');
    exit;
}

$booking_id = (int)($_POST['booking_id'] ?? 0);
$user_id = (int)$_SESSION['user_id'];

if ($booking_id <= 0) {
    $_SESSION['flash'] = [
        'type' => 'error',
        'message' => 'Invalid booking ID.',
    ];
    header('Location: my_bookings.php');
    exit;
}

mysqli_begin_transaction($conn);
try {
    // Lock booking row and verify ownership (passenger_id = user_id)
    $stmt = mysqli_prepare(
        $conn,
        'SELECT b.id, b.ride_id, b.seats_booked, b.status,
                (r.ride_date > CURDATE() OR (r.ride_date = CURDATE() AND r.ride_time >= CURTIME())) AS is_future
         FROM bookings b
         INNER JOIN rides r ON b.ride_id = r.id
         WHERE b.id = ? AND b.passenger_id = ?
         FOR UPDATE'
    );
    mysqli_stmt_bind_param($stmt, 'ii', $booking_id, $user_id);
    mysqli_stmt_execute($stmt);
    $booking = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$booking) {
        throw new Exception('Booking not found or you are not authorized to cancel it.');
    }

    if ($booking['status'] !== 'booked') {
        throw new Exception('This booking is already cancelled.');
    }

    if ((int)$booking['is_future'] !== 1) {
        throw new Exception('Past rides cannot be cancelled.');
    }

    // Update booking status to 'cancelled'
    $cancel_stmt = mysqli_prepare(
        $conn,
        "UPDATE bookings SET status = 'cancelled' WHERE id = ? AND passenger_id = ?"
    );
    mysqli_stmt_bind_param($cancel_stmt, 'ii', $booking_id, $user_id);
    if (!mysqli_stmt_execute($cancel_stmt)) {
        mysqli_stmt_close($cancel_stmt);
        throw new Exception('Failed to cancel booking.');
    }
    mysqli_stmt_close($cancel_stmt);

    // Restore seats_available to the ride
    $seats_to_restore = (int)$booking['seats_booked'];
    $ride_id = (int)$booking['ride_id'];

    $restore_stmt = mysqli_prepare(
        $conn,
        'UPDATE rides SET seats_available = seats_available + ? WHERE id = ?'
    );
    mysqli_stmt_bind_param($restore_stmt, 'ii', $seats_to_restore, $ride_id);
    if (!mysqli_stmt_execute($restore_stmt)) {
        mysqli_stmt_close($restore_stmt);
        throw new Exception('Failed to restore seats to the ride.');
    }
    mysqli_stmt_close($restore_stmt);

    mysqli_commit($conn);
    $_SESSION['flash'] = [
        'type' => 'success',
        'message' => 'Booking cancelled successfully. ' . $seats_to_restore . ' seat(s) restored.',
    ];
} catch (Exception $ex) {
    mysqli_rollback($conn);
    $_SESSION['flash'] = [
        'type' => 'error',
        'message' => $ex->getMessage(),
    ];
}

header('Location: my_bookings.php');
exit;
