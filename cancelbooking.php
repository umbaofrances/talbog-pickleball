<?php

require 'session.php';
require 'check-player.php';
require 'connect.php';

if (!isset($_POST['booking_id'])) {
    header('Location: mybookings.php');
    exit;
}

$bookingId = (int) $_POST['booking_id'];

// CANCEL OWN BOOKING
$sql = "UPDATE b
        SET b.booking_status = 'Cancelled'
        FROM Bookings b
        JOIN TimeSlots s ON s.slot_id = b.slot_id
        WHERE b.booking_id = " . $bookingId . " AND b.user_id = " . $_SESSION['user_id'] . " AND b.booking_status = 'Confirmed'
        AND (b.booking_date > CAST(GETDATE() AS DATE)
            OR (b.booking_date = CAST(GETDATE() AS DATE) AND s.start_time > CAST(GETDATE() AS TIME)))";
$stmt = sqlsrv_query($connection, $sql);

if ($stmt === false) {
    error_log(print_r(sqlsrv_errors(), true));
    http_response_code(500);
    exit('Sorry, we could not cancel your booking. Please try again later.');
}

if (sqlsrv_rows_affected($stmt) === 1) {
    $_SESSION['success'] = 'Your booking is cancelled. That hour is free again.';
} else {
    $_SESSION['error'] = 'That booking can no longer be cancelled.';
}

header('Location: mybookings.php');
exit;

?>
