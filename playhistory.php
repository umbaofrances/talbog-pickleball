<?php

require 'session.php';
require 'check-player.php';
require 'connect.php';

// LOAD FINISHED GAMES
$sql = "SELECT s.session_name, s.play_date, v.venue_name, p.games_won, p.games_lost
        FROM OpenPlayParticipants p
        JOIN OpenPlaySessions s ON s.session_id = p.session_id
        JOIN Venues v ON v.venue_id = s.venue_id
        WHERE p.user_id = " . $_SESSION['user_id'] . "
        AND (s.play_date < CAST(GETDATE() AS DATE)
            OR (s.play_date = CAST(GETDATE() AS DATE) AND s.start_time <= CAST(GETDATE() AS TIME)))
        ORDER BY s.play_date DESC";
$stmt = sqlsrv_query($connection, $sql);

if ($stmt === false) {
    error_log(print_r(sqlsrv_errors(), true));
    http_response_code(500);
    exit('Sorry, we could not load your games. Please try again later.');
}

$plays = [];

while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $plays[] = $row;
}

// LOAD FINISHED AND CANCELLED BOOKINGS
$sql = "SELECT b.booking_date, b.booking_status, s.start_time, c.court_name, v.venue_name
        FROM Bookings b
        JOIN TimeSlots s ON s.slot_id = b.slot_id
        JOIN Courts c ON c.court_id = b.court_id
        JOIN Venues v ON v.venue_id = c.venue_id
        WHERE b.user_id = " . $_SESSION['user_id'] . "
        AND (b.booking_status <> 'Confirmed'
            OR b.booking_date < CAST(GETDATE() AS DATE)
            OR (b.booking_date = CAST(GETDATE() AS DATE) AND s.start_time <= CAST(GETDATE() AS TIME)))
        ORDER BY b.booking_date DESC, s.start_time DESC";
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

$pageTitle = 'Match log';
require 'header.php';
?>

<!-- PAGE HEADING -->
<section class="page-head">
    <div class="kitchen-line"><span></span></div>
    <div class="container">
        <h1>Match log</h1>
        <p>Every open play and court you have finished, newest first.</p>
    </div>
</section>

<section class="band">
    <div class="container">

        <!-- OPEN PLAY RESULTS -->
        <h2>Open play results</h2>

        <?php if (count($plays) === 0) { ?>
            <div class="empty">
                <h3>No results yet</h3>
                <p>Games move here after they start.</p>
                <a class="btn" href="openplay.php">Find an open play</a>
            </div>
        <?php } else { ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Game</th>
                        <th>Venue</th>
                        <th>Won</th>
                        <th>Lost</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($plays as $play) { ?>
                        <tr>
                            <td data-label="Date"><?php echo $play['play_date']->format('M j, Y'); ?></td>
                            <td data-label="Game"><strong><?php echo htmlspecialchars($play['session_name']); ?></strong></td>
                            <td data-label="Venue"><?php echo htmlspecialchars($play['venue_name']); ?></td>
                            <td data-label="Won"><span class="flip"><?php echo $play['games_won']; ?></span></td>
                            <td data-label="Lost"><span class="flip"><?php echo $play['games_lost']; ?></span></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        <?php } ?>

        <!-- PAST COURTS -->
        <h2>Past courts</h2>

        <?php if (count($bookings) === 0) { ?>
            <div class="empty">
                <h3>No past courts yet</h3>
                <p>Finished and cancelled bookings show up here.</p>
                <a class="btn" href="courts.php">Book a court</a>
            </div>
        <?php } else { ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Court</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $booking) { ?>
                        <tr>
                            <td data-label="Date"><?php echo $booking['booking_date']->format('M j, Y'); ?></td>
                            <td data-label="Time"><?php echo $booking['start_time']->format('g:i A'); ?></td>
                            <td data-label="Court"><strong><?php echo htmlspecialchars($booking['venue_name'] . ', ' . $booking['court_name']); ?></strong></td>
                            <td data-label="Status"><span class="status status-<?php echo strtolower($booking['booking_status']); ?>"><?php echo $booking['booking_status']; ?></span></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        <?php } ?>
    </div>
</section>

<?php require 'footer.php'; ?>
