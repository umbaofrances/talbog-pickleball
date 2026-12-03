<?php

require 'session.php';
require 'check-manager.php';
require 'connect.php';

// REMEMBER THE CHOSEN COURT
if (isset($_POST['court_filter'])) {
    $_SESSION['court_filter'] = (int) $_POST['court_filter'];
    header('Location: admin-bookings.php');
    exit;
}

$courtFilter = 0;

if (isset($_SESSION['court_filter'])) {
    $courtFilter = $_SESSION['court_filter'];
}

// MARK OR CANCEL BOOKING
if (isset($_POST['booking_id']) && isset($_POST['new_status'])) {
    $bookingId = (int) $_POST['booking_id'];
    $newStatus = $_POST['new_status'];

    if ($newStatus === 'Completed' || $newStatus === 'Cancelled') {
        $sql = "UPDATE Bookings SET booking_status = '" . $newStatus . "' WHERE booking_id = " . $bookingId . " AND booking_status = 'Confirmed'";
        $stmt = sqlsrv_query($connection, $sql);

        if ($stmt === false) {
            error_log(print_r(sqlsrv_errors(), true));
            http_response_code(500);
            exit('Sorry, we could not update the booking. Please try again later.');
        }

        $_SESSION['success'] = 'The booking is now marked as ' . strtolower($newStatus) . '.';
    }

    header('Location: admin-bookings.php');
    exit;
}

// LOAD COURTS FOR THE FILTER
$sql = "SELECT c.court_id, c.court_name, v.venue_name
        FROM Courts c
        JOIN Venues v ON v.venue_id = c.venue_id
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

// LOAD BOOKINGS
$sql = "SELECT b.booking_id, b.booking_date, b.booking_status, s.start_time, c.court_name, v.venue_name, u.first_name, u.last_name
        FROM Bookings b
        JOIN TimeSlots s ON s.slot_id = b.slot_id
        JOIN Courts c ON c.court_id = b.court_id
        JOIN Venues v ON v.venue_id = c.venue_id
        JOIN Users u ON u.user_id = b.user_id
        WHERE (b.court_id = " . $courtFilter . " OR " . $courtFilter . " = 0)
        ORDER BY b.booking_date DESC, v.venue_id, c.court_name, s.start_time";
$stmt = sqlsrv_query($connection, $sql);

if ($stmt === false) {
    error_log(print_r(sqlsrv_errors(), true));
    http_response_code(500);
    exit('Sorry, we could not load the bookings. Please try again later.');
}

$bookings = [];

while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $bookings[] = $row;
}

$pageTitle = 'Bookings desk';
require 'header.php';
?>

<!-- PAGE HEADING -->
<section class="page-head">
    <div class="kitchen-line"><span></span></div>
    <div class="container">
        <h1>Bookings</h1>
        <p>Mark an hour as completed after the game, or cancel it to free the court again.</p>
    </div>
</section>

<section class="band">
    <div class="container">

        <!-- COURT FILTER -->
        <form class="picker picker-short" method="post" action="admin-bookings.php">
            <div>
                <label for="court_filter">Which court</label>
                <select id="court_filter" name="court_filter">
                    <option value="0">All courts</option>
                    <?php foreach ($courts as $court) { ?>
                        <option value="<?php echo $court['court_id']; ?>" <?php if ($court['court_id'] === $courtFilter) { echo 'selected'; } ?>><?php echo htmlspecialchars($court['venue_name'] . ', ' . $court['court_name']); ?></option>
                    <?php } ?>
                </select>
            </div>
            <button class="btn" type="submit">Show bookings</button>
        </form>

        <!-- BOOKING TABLE -->
        <?php if (count($bookings) === 0) { ?>
            <div class="empty">
                <h2>No booked hours on this court</h2>
                <p>Choose another court, or All courts to see everything.</p>
            </div>
        <?php } else { ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Court</th>
                        <th>Player</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $booking) { ?>
                        <tr>
                            <td data-label="Date"><?php echo $booking['booking_date']->format('M j, Y'); ?></td>
                            <td data-label="Time"><?php echo $booking['start_time']->format('g:i A'); ?></td>
                            <td data-label="Court"><strong><?php echo htmlspecialchars($booking['venue_name'] . ', ' . $booking['court_name']); ?></strong></td>
                            <td data-label="Player"><?php echo htmlspecialchars($booking['first_name'] . ' ' . $booking['last_name']); ?></td>
                            <td data-label="Status"><span class="status status-<?php echo strtolower($booking['booking_status']); ?>"><?php echo $booking['booking_status']; ?></span></td>
                            <td data-label="Actions">
                                <?php if ($booking['booking_status'] === 'Confirmed') { ?>
                                    <div class="action-row">
                                        <form method="post" action="admin-bookings.php">
                                            <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                                            <button class="btn btn-small btn-line" type="submit" name="new_status" value="Completed">Completed</button>
                                        </form>
                                        <form method="post" action="admin-bookings.php" onsubmit="return confirm('Cancel this booking?');">
                                            <input type="hidden" name="booking_id" value="<?php echo $booking['booking_id']; ?>">
                                            <button class="btn btn-small btn-fault" type="submit" name="new_status" value="Cancelled">Cancel</button>
                                        </form>
                                    </div>
                                <?php } else { ?>
                                    Nothing to do
                                <?php } ?>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        <?php } ?>
    </div>
</section>

<?php require 'footer.php'; ?>
