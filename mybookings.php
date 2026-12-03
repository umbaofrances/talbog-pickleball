<?php

require 'session.php';
require 'check-player.php';
require 'connect.php';

// LOAD UPCOMING BOOKINGS
$sql = "SELECT b.booking_id, b.booking_date, s.start_time, s.end_time, c.court_name, c.hourly_rate, v.venue_name
        FROM Bookings b
        JOIN TimeSlots s ON s.slot_id = b.slot_id
        JOIN Courts c ON c.court_id = b.court_id
        JOIN Venues v ON v.venue_id = c.venue_id
        WHERE b.user_id = " . $_SESSION['user_id'] . " AND b.booking_status = 'Confirmed'
        AND (b.booking_date > CAST(GETDATE() AS DATE)
            OR (b.booking_date = CAST(GETDATE() AS DATE) AND s.start_time > CAST(GETDATE() AS TIME)))
        ORDER BY b.booking_date, s.start_time";
$stmt = sqlsrv_query($connection, $sql);

if ($stmt === false) {
    error_log(print_r(sqlsrv_errors(), true));
    http_response_code(500);
    exit('Sorry, we could not load your bookings. Please try again later.');
}

$bookings = [];

while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $bookings[] = $row;
}

$pageTitle = 'My courts';
require 'header.php';
?>

<!-- PAGE HEADING -->
<section class="page-head">
    <div class="kitchen-line"><span></span></div>
    <div class="container">
        <h1>My courts</h1>
        <p>The hours you have booked. Finished and cancelled ones move to your <a href="playhistory.php">match log</a>.</p>
    </div>
</section>

<!-- BOOKING LIST -->
<section class="band">
    <div class="container">
        <?php if (count($bookings) === 0) { ?>
            <div class="empty">
                <h2>No court with your name on it</h2>
                <p>Book an hour and it will show up here.</p>
                <a class="btn" href="courts.php">Book a court</a>
            </div>
        <?php } else { ?>
            <ul class="row-list">
                <?php foreach ($bookings as $booking) { ?>
                    <li class="row-item">
                        <p class="row-date">
                            <?php echo $booking['booking_date']->format('D'); ?>
                            <strong class="flip"><?php echo $booking['booking_date']->format('j'); ?></strong>
                            <?php echo $booking['booking_date']->format('M'); ?>
                        </p>
                        <div class="row-main">
                            <h2><?php echo htmlspecialchars($booking['venue_name'] . ', ' . $booking['court_name']); ?></h2>
                            <p><?php echo $booking['start_time']->format('g:i A'); ?> to <?php echo $booking['end_time']->format('g:i A'); ?></p>
                        </div>
                        <p class="price">₱<?php echo number_format($booking['hourly_rate']); ?></p>
                        <form method="post" action="cancelbooking.php" onsubmit="return confirm('Cancel this booking?');">
                            <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                            <button class="btn btn-fault" type="submit">Cancel booking</button>
                        </form>
                    </li>
                <?php } ?>
            </ul>
        <?php } ?>
    </div>
</section>

<?php require 'footer.php'; ?>
