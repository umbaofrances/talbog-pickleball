<?php

require 'session.php';
require 'connect.php';

$today = date('Y-m-d');
$lastDay = date('Y-m-d', strtotime('+30 days'));

// REMEMBER THE CHOSEN COURT AND DATE
if (isset($_POST['court_id'])) {
    $_SESSION['court_id'] = (int) $_POST['court_id'];

    if (isset($_POST['booking_date']) && strtotime($_POST['booking_date']) !== false) {
        $_SESSION['booking_date'] = date('Y-m-d', strtotime($_POST['booking_date']));
    }

    header('Location: courts.php');
    exit;
}

// LOAD RENTAL COURTS
$sql = "SELECT c.court_id, c.court_name, v.venue_name
        FROM Courts c
        JOIN Venues v ON v.venue_id = c.venue_id
        WHERE c.court_use = 'Rental'
        ORDER BY v.venue_id, c.court_name";
$stmt = sqlsrv_query($connection, $sql);

if ($stmt === false) {
    error_log(print_r(sqlsrv_errors(), true));
    http_response_code(500);
    exit('Sorry, we could not load the courts. Please try again later.');
}

$courts = [];

while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $courts[] = $row;
}

// DEFAULT COURT AND DATE
$courtId = 0;
$bookingDate = $today;
$freeSlots = 0;

if (date('H:i') >= '21:00') {
    $bookingDate = date('Y-m-d', strtotime('+1 day'));
}

if (count($courts) > 0) {
    $courtId = $courts[0]['court_id'];
}

if (isset($_SESSION['court_id'])) {
    $courtId = $_SESSION['court_id'];
}

if (isset($_SESSION['booking_date']) && $_SESSION['booking_date'] >= $today && $_SESSION['booking_date'] <= $lastDay) {
    $bookingDate = $_SESSION['booking_date'];
}

// LOAD CHOSEN COURT
$sql = "SELECT c.court_name, c.court_type, c.hourly_rate, v.venue_name, v.address, t.city_name, t.province
        FROM Courts c
        JOIN Venues v ON v.venue_id = c.venue_id
        JOIN Cities t ON t.city_id = v.city_id
        WHERE c.court_id = " . $courtId . " AND c.court_use = 'Rental'";
$stmt = sqlsrv_query($connection, $sql);

if ($stmt === false) {
    error_log(print_r(sqlsrv_errors(), true));
    http_response_code(500);
    exit('Sorry, we could not load the court. Please try again later.');
}

$chosenCourt = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

// LOAD HOURS
$sql = "SELECT s.slot_id, s.start_time, b.booking_id
        FROM Courts c
        JOIN Venues v ON v.venue_id = c.venue_id
        JOIN TimeSlots s ON s.start_time >= v.open_time AND s.end_time <= v.close_time
        LEFT JOIN Bookings b ON b.court_id = c.court_id
            AND b.slot_id = s.slot_id
            AND b.booking_date = '" . $bookingDate . "'
            AND b.booking_status <> 'Cancelled'
        WHERE c.court_id = " . $courtId . "
        ORDER BY s.start_time";
$stmt = sqlsrv_query($connection, $sql);

if ($stmt === false) {
    error_log(print_r(sqlsrv_errors(), true));
    http_response_code(500);
    exit('Sorry, we could not load the hours. Please try again later.');
}

$slots = [];

while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $slots[] = $row;
}

$pageTitle = 'Book a court';
require 'header.php';
?>

<!-- PAGE HEADING -->
<section class="page-head">
    <div class="kitchen-line"><span></span></div>
    <div class="container">
        <h1>Book a court</h1>
        <p>Every booking is one hour on a full 20 by 44 foot court, with the net up and the lines clean.</p>
    </div>
</section>

<section class="band band-fog">
    <div class="container">

        <!-- COURT PICKER -->
        <form class="picker" method="post" action="courts.php">
            <div>
                <label for="court_id">Which court</label>
                <select id="court_id" name="court_id">
                    <?php foreach ($courts as $court) { ?>
                        <option value="<?php echo $court['court_id']; ?>" <?php if ($court['court_id'] === $courtId) { echo 'selected'; } ?>><?php echo htmlspecialchars($court['venue_name'] . ', ' . $court['court_name']); ?></option>
                    <?php } ?>
                </select>
            </div>
            <div>
                <label for="booking_date">What day</label>
                <input type="date" id="booking_date" name="booking_date" min="<?php echo $today; ?>" max="<?php echo $lastDay; ?>" value="<?php echo $bookingDate; ?>" required>
            </div>
            <button class="btn" type="submit">Show the hours</button>
        </form>

        <!-- NEXT SEVEN DAYS -->
        <form class="days" method="post" action="courts.php">
            <input type="hidden" name="court_id" value="<?php echo $courtId; ?>">
            <?php for ($i = 0; $i < 7; $i++) { ?>
                <?php $day = strtotime('+' . $i . ' days'); ?>
                <button class="day" type="submit" name="booking_date" value="<?php echo date('Y-m-d', $day); ?>" aria-pressed="<?php if (date('Y-m-d', $day) === $bookingDate) { echo 'true'; } else { echo 'false'; } ?>">
                    <?php echo date('D', $day); ?>
                    <strong><?php echo date('j', $day); ?></strong>
                    <?php echo date('M', $day); ?>
                </button>
            <?php } ?>
        </form>

        <?php if (!$chosenCourt) { ?>
            <div class="empty">
                <h2>This court is not for booking right now</h2>
                <p>Choose another court above, or claim a spot in open play.</p>
                <a class="btn" href="openplay.php">Find an open play</a>
            </div>
        <?php } else { ?>

            <!-- CHOSEN COURT -->
            <div class="score-bar">
                <div>
                    <h2><?php echo htmlspecialchars($chosenCourt['venue_name'] . ', ' . $chosenCourt['court_name']); ?></h2>
                    <p><?php echo htmlspecialchars($chosenCourt['court_type'] . ' court on ' . $chosenCourt['address'] . ', ' . $chosenCourt['city_name'] . ', ' . $chosenCourt['province']); ?></p>
                </div>
                <p class="price">₱<?php echo number_format($chosenCourt['hourly_rate']); ?> <small>per hour</small></p>
            </div>

            <!-- COURT GRID -->
            <form class="mini-courts" method="post" action="book.php">
                <input type="hidden" name="court_id" value="<?php echo $courtId; ?>">
                <input type="hidden" name="booking_date" value="<?php echo $bookingDate; ?>">

                <?php foreach ($slots as $slot) { ?>
                    <?php if ($slot['booking_id'] !== null) { ?>
                        <button class="mini-court court-taken" type="button" disabled>
                            <span class="court-time"><?php echo $slot['start_time']->format('g A'); ?></span>
                            <span class="court-state">Taken</span>
                        </button>
                    <?php } elseif ($bookingDate === $today && $slot['start_time']->format('H:i') <= date('H:i')) { ?>
                        <button class="mini-court court-over" type="button" disabled>
                            <span class="court-time"><?php echo $slot['start_time']->format('g A'); ?></span>
                            <span class="court-state">Over</span>
                        </button>
                    <?php } else { ?>
                        <?php $freeSlots = $freeSlots + 1; ?>
                        <button class="mini-court" type="submit" name="slot_id" value="<?php echo $slot['slot_id']; ?>">
                            <span class="court-time"><?php echo $slot['start_time']->format('g A'); ?></span>
                            <span class="court-state">Free</span>
                        </button>
                    <?php } ?>
                <?php } ?>
            </form>

            <?php if ($freeSlots === 0) { ?>
                <p class="hint">No free hours on <?php echo date('l, F j', strtotime($bookingDate)); ?>. Pick another day or another court.</p>
            <?php } else { ?>
                <p class="hint">Hours for <?php echo date('l, F j', strtotime($bookingDate)); ?>. Pick a free court and you will see a summary before anything is saved. A court under the net is taken.</p>
            <?php } ?>
        <?php } ?>
    </div>
</section>

<?php require 'footer.php'; ?>
