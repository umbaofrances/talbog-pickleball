<?php

require 'session.php';

// COME BACK HERE AFTER SIGN IN
if (isset($_POST['slot_id'])) {
    $_SESSION['go_back'] = 'courts.php';
}

require 'check-player.php';
require 'connect.php';

unset($_SESSION['go_back']);

if (!isset($_POST['court_id']) || !isset($_POST['booking_date']) || !isset($_POST['slot_id'])) {
    header('Location: courts.php');
    exit;
}

$courtId = (int) $_POST['court_id'];
$slotId = (int) $_POST['slot_id'];
$bookingDate = date('Y-m-d', strtotime($_POST['booking_date']));
$today = date('Y-m-d');
$lastDay = date('Y-m-d', strtotime('+30 days'));

// LOAD COURT AND HOUR
$sql = "SELECT c.court_name, c.hourly_rate, v.venue_name, s.start_time, s.end_time
        FROM Courts c
        JOIN Venues v ON v.venue_id = c.venue_id
        JOIN TimeSlots s ON s.start_time >= v.open_time AND s.end_time <= v.close_time
        WHERE c.court_id = " . $courtId . " AND s.slot_id = " . $slotId . " AND c.court_use = 'Rental'";
$stmt = sqlsrv_query($connection, $sql);

if ($stmt === false) {
    error_log(print_r(sqlsrv_errors(), true));
    http_response_code(500);
    exit('Sorry, we could not load that hour. Please try again later.');
}

$slot = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

// CHECK COURT, DATE AND TIME
if (!$slot) {
    $_SESSION['error'] = 'That court or hour cannot be booked. Pick a free court.';
    header('Location: courts.php');
    exit;
}

if ($bookingDate < $today || $bookingDate > $lastDay) {
    $_SESSION['error'] = 'Pick a day from today up to 30 days ahead.';
    header('Location: courts.php');
    exit;
}

if ($bookingDate === $today && $slot['start_time']->format('H:i') <= date('H:i')) {
    $_SESSION['error'] = 'That hour has already started. Pick a later one.';
    header('Location: courts.php');
    exit;
}

// CHECK DOUBLE BOOKING
$sql = "SELECT booking_id FROM Bookings
        WHERE court_id = " . $courtId . " AND booking_date = '" . $bookingDate . "' AND slot_id = " . $slotId . " AND booking_status <> 'Cancelled'";
$stmt = sqlsrv_query($connection, $sql);

if ($stmt === false) {
    error_log(print_r(sqlsrv_errors(), true));
    http_response_code(500);
    exit('Sorry, we could not check that hour. Please try again later.');
}

if (sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $_SESSION['error'] = 'Another player already has that hour. Pick a free court.';
    header('Location: courts.php');
    exit;
}

// SAVE BOOKING
if (isset($_POST['confirm'])) {
    $sql = "INSERT INTO Bookings (court_id, user_id, slot_id, booking_date)
            VALUES (" . $courtId . ", " . $_SESSION['user_id'] . ", " . $slotId . ", '" . $bookingDate . "')";
    $stmt = sqlsrv_query($connection, $sql);

    if ($stmt === false) {
        error_log(print_r(sqlsrv_errors(), true));
        $_SESSION['error'] = 'The booking was not saved because that hour is no longer free. Pick another one.';
        header('Location: courts.php');
        exit;
    }

    $_SESSION['success'] = 'The court is yours for an hour. Bring your paddle and pay at the counter.';
    header('Location: mybookings.php');
    exit;
}

$pageTitle = 'Confirm your court';
require 'header.php';
?>

<!-- BOOKING SUMMARY -->
<section class="band band-fog">
    <div class="container narrow">
        <h1>Lock in this court?</h1>

        <div class="big-ticket">
            <p class="ticket-date">
                <?php echo date('D', strtotime($bookingDate)); ?>
                <strong class="flip"><?php echo date('j', strtotime($bookingDate)); ?></strong>
                <?php echo date('M', strtotime($bookingDate)); ?>
            </p>
            <dl class="facts">
                <dt>Court</dt>
                <dd><?php echo htmlspecialchars($slot['court_name']); ?></dd>
                <dt>Venue</dt>
                <dd><?php echo htmlspecialchars($slot['venue_name']); ?></dd>
                <dt>Day</dt>
                <dd><?php echo date('l, F j, Y', strtotime($bookingDate)); ?></dd>
                <dt>Time</dt>
                <dd><?php echo $slot['start_time']->format('g:i A'); ?> to <?php echo $slot['end_time']->format('g:i A'); ?></dd>
                <dt>To pay</dt>
                <dd>₱<?php echo number_format($slot['hourly_rate']); ?> at the counter</dd>
            </dl>
        </div>

        <form class="button-row" method="post" action="book.php">
            <input type="hidden" name="court_id" value="<?php echo $courtId; ?>">
            <input type="hidden" name="booking_date" value="<?php echo $bookingDate; ?>">
            <input type="hidden" name="slot_id" value="<?php echo $slotId; ?>">
            <button class="btn" type="submit" name="confirm">Confirm this court</button>
            <a class="btn btn-line" href="courts.php">Pick another hour</a>
        </form>
    </div>
</section>

<?php require 'footer.php'; ?>
