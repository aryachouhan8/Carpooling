<?php
/**
 * negotiate_offer.php
 * Handles price negotiation actions via POST:
 *   - accept: driver accepts passenger offer OR passenger accepts driver counter-offer (transactional)
 *   - reject: driver or passenger rejects a pending offer
 *   - counter: driver counters a passenger's pending offer
 *   - offer_again: passenger submits a new offer (max 3 total offers per ride)
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Invalid request method.'];
    header('Location: dashboard.php');
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$booking_id = (int)($_POST['booking_id'] ?? 0);
$action = trim($_POST['action'] ?? '');
$redirect_page = ($_POST['from'] ?? '') === 'driver' ? 'my_rides.php' : 'my_bookings.php';

if ($booking_id <= 0 || !in_array($action, ['accept', 'reject', 'counter', 'offer_again'], true)) {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Invalid negotiation request.'];
    header('Location: ' . $redirect_page);
    exit;
}

mysqli_begin_transaction($conn);
try {
    // Lock both booking and ride rows using SELECT ... FOR UPDATE
    $stmt = mysqli_prepare(
        $conn,
        'SELECT b.id, b.ride_id, b.passenger_id, b.seats_booked, b.offered_price, b.final_price,
                b.last_offer_by, b.offer_count, b.status,
                r.driver_id, r.price AS listed_price, r.seats_available,
                (r.ride_date > CURDATE() OR (r.ride_date = CURDATE() AND r.ride_time >= CURTIME())) AS is_upcoming
         FROM bookings b
         INNER JOIN rides r ON b.ride_id = r.id
         WHERE b.id = ?
         FOR UPDATE'
    );
    mysqli_stmt_bind_param($stmt, 'i', $booking_id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$row) {
        throw new Exception('Offer or booking not found.');
    }

    $driver_id = (int)$row['driver_id'];
    $passenger_id = (int)$row['passenger_id'];
    $ride_id = (int)$row['ride_id'];
    $seats_booked = (int)$row['seats_booked'];
    $seats_available = (int)$row['seats_available'];
    $listed_price = round((float)$row['listed_price'], 2);
    $min_offer = round($listed_price * 0.50, 2);
    $is_upcoming = ((int)$row['is_upcoming'] === 1);

    if ($user_id !== $driver_id && $user_id !== $passenger_id) {
        throw new Exception('You are not authorized to act on this offer.');
    }

    if ($user_id === $driver_id) {
        $redirect_page = 'my_rides.php';
    } else {
        $redirect_page = 'my_bookings.php';
    }

    if ($action === 'accept') {
        if ($row['status'] !== 'pending') {
            throw new Exception('Only pending offers can be accepted.');
        }
        if (!$is_upcoming) {
            throw new Exception('Cannot accept an offer for a past-dated ride.');
        }

        // Nobody can accept their own offer
        if ($row['last_offer_by'] === 'passenger' && $user_id !== $driver_id) {
            throw new Exception('You cannot accept your own offer.');
        }
        if ($row['last_offer_by'] === 'driver' && $user_id !== $passenger_id) {
            throw new Exception('You cannot accept your own counter-offer.');
        }

        // Ensure passenger has no other active 'booked' booking on this ride
        $dup_stmt = mysqli_prepare(
            $conn,
            "SELECT id FROM bookings WHERE ride_id = ? AND passenger_id = ? AND id != ? AND status = 'booked' LIMIT 1"
        );
        mysqli_stmt_bind_param($dup_stmt, 'iii', $ride_id, $passenger_id, $booking_id);
        mysqli_stmt_execute($dup_stmt);
        $dup = mysqli_fetch_assoc(mysqli_stmt_get_result($dup_stmt));
        mysqli_stmt_close($dup_stmt);
        if ($dup) {
            throw new Exception('Passenger already has an active booking for this ride.');
        }

        if ($seats_booked > $seats_available) {
            throw new Exception('Not enough seats available (' . $seats_available . ' left) to accept this offer.');
        }

        $agreed_price = round((float)$row['offered_price'], 2);

        $acc_stmt = mysqli_prepare(
            $conn,
            "UPDATE bookings SET final_price = ?, status = 'booked' WHERE id = ?"
        );
        mysqli_stmt_bind_param($acc_stmt, 'di', $agreed_price, $booking_id);
        if (!mysqli_stmt_execute($acc_stmt)) {
            mysqli_stmt_close($acc_stmt);
            throw new Exception('Failed to accept offer.');
        }
        mysqli_stmt_close($acc_stmt);

        $seat_stmt = mysqli_prepare(
            $conn,
            'UPDATE rides SET seats_available = seats_available - ? WHERE id = ?'
        );
        mysqli_stmt_bind_param($seat_stmt, 'ii', $seats_booked, $ride_id);
        if (!mysqli_stmt_execute($seat_stmt)) {
            mysqli_stmt_close($seat_stmt);
            throw new Exception('Failed to update ride seats.');
        }
        mysqli_stmt_close($seat_stmt);

        mysqli_commit($conn);
        $_SESSION['flash'] = [
            'type' => 'success',
            'message' => 'Offer accepted at ₹' . number_format($agreed_price, 2) . ' per seat! Booking confirmed.',
        ];
        header('Location: ' . $redirect_page);
        exit;
    } elseif ($action === 'reject') {
        if ($row['status'] !== 'pending') {
            throw new Exception('Only pending offers can be rejected.');
        }

        $rej_stmt = mysqli_prepare($conn, "UPDATE bookings SET status = 'rejected' WHERE id = ?");
        mysqli_stmt_bind_param($rej_stmt, 'i', $booking_id);
        if (!mysqli_stmt_execute($rej_stmt)) {
            mysqli_stmt_close($rej_stmt);
            throw new Exception('Failed to reject offer.');
        }
        mysqli_stmt_close($rej_stmt);

        mysqli_commit($conn);
        $_SESSION['flash'] = [
            'type' => 'success',
            'message' => 'Offer rejected.',
        ];
        header('Location: ' . $redirect_page);
        exit;
    } elseif ($action === 'counter') {
        if ($user_id !== $driver_id) {
            throw new Exception('Only the ride driver can send a counter-offer.');
        }
        if ($row['status'] !== 'pending' || $row['last_offer_by'] !== 'passenger') {
            throw new Exception('You can only counter a pending passenger offer.');
        }
        if (!$is_upcoming) {
            throw new Exception('Cannot counter an offer on a past-dated ride.');
        }

        $counter_raw = trim($_POST['counter_price'] ?? '');
        if (!is_numeric($counter_raw)) {
            throw new Exception('Please enter a valid counter price.');
        }

        $counter_price = round((float)$counter_raw, 2);
        if ($counter_price < $min_offer || $counter_price > $listed_price) {
            throw new Exception(
                'Counter price must be between ₹' . number_format($min_offer, 2) .
                ' and ₹' . number_format($listed_price, 2) . '.'
            );
        }

        $cnt_stmt = mysqli_prepare(
            $conn,
            "UPDATE bookings SET offered_price = ?, last_offer_by = 'driver', status = 'pending' WHERE id = ?"
        );
        mysqli_stmt_bind_param($cnt_stmt, 'di', $counter_price, $booking_id);
        if (!mysqli_stmt_execute($cnt_stmt)) {
            mysqli_stmt_close($cnt_stmt);
            throw new Exception('Failed to send counter-offer.');
        }
        mysqli_stmt_close($cnt_stmt);

        mysqli_commit($conn);
        $_SESSION['flash'] = [
            'type' => 'success',
            'message' => 'Counter-offer of ₹' . number_format($counter_price, 2) . ' per seat sent to the passenger.',
        ];
        header('Location: ' . $redirect_page);
        exit;
    } elseif ($action === 'offer_again') {
        if ($user_id !== $passenger_id) {
            throw new Exception('Only the passenger can submit a new offer.');
        }
        if (!$is_upcoming) {
            throw new Exception('Cannot make an offer on a past-dated ride.');
        }

        $can_reoffer = ($row['status'] === 'rejected') || ($row['status'] === 'pending' && $row['last_offer_by'] === 'driver');
        if (!$can_reoffer) {
            throw new Exception('You cannot offer again on this request right now.');
        }

        // Prevent duplicate active/pending requests across rows
        $dup_stmt = mysqli_prepare(
            $conn,
            "SELECT id FROM bookings WHERE ride_id = ? AND passenger_id = ? AND id != ? AND status IN ('booked', 'pending') LIMIT 1"
        );
        mysqli_stmt_bind_param($dup_stmt, 'iii', $ride_id, $passenger_id, $booking_id);
        mysqli_stmt_execute($dup_stmt);
        $dup = mysqli_fetch_assoc(mysqli_stmt_get_result($dup_stmt));
        mysqli_stmt_close($dup_stmt);
        if ($dup) {
            throw new Exception('You already have another active or pending request for this ride.');
        }

        // Enforce maximum 3 offers per ride
        $sum_stmt = mysqli_prepare(
            $conn,
            'SELECT COALESCE(SUM(offer_count), 0) AS used_offers FROM bookings WHERE ride_id = ? AND passenger_id = ?'
        );
        mysqli_stmt_bind_param($sum_stmt, 'ii', $ride_id, $passenger_id);
        mysqli_stmt_execute($sum_stmt);
        $used_offers = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($sum_stmt))['used_offers'];
        mysqli_stmt_close($sum_stmt);

        if ($used_offers >= 3) {
            throw new Exception('Maximum of 3 offers reached for this ride.');
        }

        if ($seats_booked > $seats_available) {
            throw new Exception('Not enough seats available (' . $seats_available . ' left).');
        }

        $offer_raw = trim($_POST['offered_price'] ?? '');
        if (!is_numeric($offer_raw)) {
            throw new Exception('Please enter a valid offer price.');
        }

        $new_offer = round((float)$offer_raw, 2);
        if ($new_offer < $min_offer || $new_offer >= $listed_price) {
            throw new Exception(
                'Offer per seat must be at least ₹' . number_format($min_offer, 2) .
                ' (50% of listed price) and less than ₹' . number_format($listed_price, 2) . '.'
            );
        }

        $upd_stmt = mysqli_prepare(
            $conn,
            "UPDATE bookings
             SET offered_price = ?, last_offer_by = 'passenger', offer_count = offer_count + 1, status = 'pending'
             WHERE id = ?"
        );
        mysqli_stmt_bind_param($upd_stmt, 'di', $new_offer, $booking_id);
        if (!mysqli_stmt_execute($upd_stmt)) {
            mysqli_stmt_close($upd_stmt);
            throw new Exception('Failed to submit new offer.');
        }
        mysqli_stmt_close($upd_stmt);

        mysqli_commit($conn);
        $_SESSION['flash'] = [
            'type' => 'success',
            'message' => 'New offer of ₹' . number_format($new_offer, 2) . ' per seat sent to the driver!',
        ];
        header('Location: ' . $redirect_page);
        exit;
    }
} catch (Exception $ex) {
    mysqli_rollback($conn);
    $_SESSION['flash'] = [
        'type' => 'error',
        'message' => $ex->getMessage(),
    ];
    header('Location: ' . $redirect_page);
    exit;
}
