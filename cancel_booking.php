<?php
/**
 * cancel_booking.php
 * Cancels a passenger's active 'booked' booking or 'pending' offer inside a MySQL transaction.
 * Restores seats ONLY if the booking status was 'booked' (cancelling a pending offer must not add seats).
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

    if (!in_array($booking['status'], ['booked', 'pending'], true)) {
        throw new Exception('Only active bookings or pending offers can be cancelled.');
    }

    if ((int)$booking['is_future'] !== 1) {
        throw new Exception('Past rides cannot be cancelled.');
    }

    $was_booked = ($booking['status'] === 'booked');

    // Update booking status to 'cancelled'
    $cancel_stmt = mysqli_prepare(
        $conn,
        "UPDATE bookings SET status = 'cancelled' WHERE id = ? AND passenger_id = ?"
    );
    mysqli_stmt_bind_param($cancel_stmt, 'ii', $booking_id, $user_id);
    if (!mysqli_stmt_execute($cancel_stmt)) {
        mysqli_stmt_close($cancel_stmt);
        throw new Exception('Failed to cancel request.');
    }
    mysqli_stmt_close($cancel_stmt);

    // Restore seats ONLY if it had been 'booked' (pending offers never reduced seats)
    $seats_to_restore = (int)$booking['seats_booked'];
    $ride_id = (int)$booking['ride_id'];

    if ($was_booked) {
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
    }

    mysqli_commit($conn);
    $_SESSION['flash'] = [
        'type' => 'success',
        'message' => $was_booked
            ? 'Booking cancelled successfully. ' . $seats_to_restore . ' seat(s) restored.'
            : 'Pending offer cancelled.',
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
