<?php

require 'session.php';
require 'check-manager.php';
require 'connect.php';

$error = '';
$courtId = 0;
$venueId = 0;
$courtName = '';
$courtType = 'Outdoor';
$courtUse = 'Rental';
$hourlyRate = 300;

if (isset($_POST['court_id'])) {
    $courtId = (int) $_POST['court_id'];
}

if (isset($_POST['save'])) {
    $venueId = (int) $_POST['venue_id'];
    $courtName = trim($_POST['court_name']);
    $courtType = $_POST['court_type'];
    $courtUse = $_POST['court_use'];
    $hourlyRate = (int) $_POST['hourly_rate'];

    $safeCourtName = str_replace("'", "''", $courtName);

    // CHECK THE FORM
    if ($venueId === 0) {
        $error = 'Please choose a venue.';
    } elseif ($courtName === '') {
        $error = 'Please enter the court name.';
    } elseif ($courtType !== 'Indoor' && $courtType !== 'Covered' && $courtType !== 'Outdoor') {
        $error = 'Please choose the court type.';
    } elseif ($courtUse !== 'Rental' && $courtUse !== 'Open Play' && $courtUse !== 'Closed') {
        $error = 'Please choose what the court is used for.';
    } elseif ($hourlyRate < 1 || $hourlyRate > 100000) {
        $error = 'Hourly rate must be from 1 to 100000 pesos.';
    }

    // CHECK IF NAME IS TAKEN
    if ($error === '') {
        $sql = "SELECT court_id FROM Courts WHERE venue_id = " . $venueId . " AND court_name = N'" . $safeCourtName . "' AND court_id <> " . $courtId;
        $stmt = sqlsrv_query($connection, $sql);

        if ($stmt === false) {
            error_log(print_r(sqlsrv_errors(), true));
            http_response_code(500);
            exit('Sorry, we could not check the court name. Please try again later.');
        }

        if (sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $error = 'That venue already has a court with this name.';
        }
    }

    // CHECK BOOKED HOURS BEFORE CHANGING THE USE
    if ($error === '' && $courtUse !== 'Rental') {
        $sql = "SELECT booking_id FROM Bookings WHERE court_id = " . $courtId . " AND booking_status = 'Confirmed' AND booking_date >= CAST(GETDATE() AS DATE)";
        $stmt = sqlsrv_query($connection, $sql);

        if ($stmt === false) {
            error_log(print_r(sqlsrv_errors(), true));
            http_response_code(500);
            exit('Sorry, we could not check the bookings. Please try again later.');
        }

        if (sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $error = 'This court still has booked hours ahead. Cancel them first before changing its use.';
        }
    }

    // SAVE COURT
    if ($error === '') {
        if ($courtId === 0) {
            $sql = "INSERT INTO Courts (venue_id, court_name, court_type, court_use, hourly_rate)
                    VALUES (" . $venueId . ", N'" . $safeCourtName . "', '" . $courtType . "', '" . $courtUse . "', " . $hourlyRate . ")";
        } else {
            $sql = "UPDATE Courts
                    SET venue_id = " . $venueId . ", court_name = N'" . $safeCourtName . "', court_type = '" . $courtType . "', court_use = '" . $courtUse . "', hourly_rate = " . $hourlyRate . "
                    WHERE court_id = " . $courtId;
        }

        $stmt = sqlsrv_query($connection, $sql);

        if ($stmt === false) {
            error_log(print_r(sqlsrv_errors(), true));
            http_response_code(500);
            exit('Sorry, we could not save the court. Please try again later.');
        }

        $_SESSION['success'] = $courtName . ' is saved.';
        header('Location: admin-courts.php');
        exit;
    }
} elseif ($courtId > 0) {

    // LOAD COURT TO UPDATE
    $sql = "SELECT venue_id, court_name, court_type, court_use, hourly_rate FROM Courts WHERE court_id = " . $courtId;
    $stmt = sqlsrv_query($connection, $sql);

    if ($stmt === false) {
        error_log(print_r(sqlsrv_errors(), true));
        http_response_code(500);
        exit('Sorry, we could not load the court. Please try again later.');
    }

    $court = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

    if (!$court) {
        $_SESSION['error'] = 'That court was not found.';
        header('Location: admin-courts.php');
        exit;
    }

    $venueId = $court['venue_id'];
    $courtName = $court['court_name'];
    $courtType = $court['court_type'];
    $courtUse = $court['court_use'];
    $hourlyRate = (int) $court['hourly_rate'];
}

// LOAD VENUES
$sql = "SELECT venue_id, venue_name FROM Venues ORDER BY venue_name";
$stmt = sqlsrv_query($connection, $sql);

if ($stmt === false) {
    error_log(print_r(sqlsrv_errors(), true));
    http_response_code(500);
    exit('Sorry, we could not load the venues. Please try again later.');
}

$venues = [];

while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $venues[] = $row;
}

if ($courtId === 0) {
    $pageTitle = 'Add a court';
} else {
    $pageTitle = 'Update court';
}

require 'header.php';
?>

<!-- COURT FORM -->
<section class="band">
    <div class="container narrow">
        <h1><?php echo $pageTitle; ?></h1>

        <?php if ($error !== '') { ?>
            <div class="call call-fault" role="alert"><strong>Fault!</strong> <p><?php echo htmlspecialchars($error); ?></p></div>
        <?php } ?>

        <form method="post" action="admin-court-form.php">
            <input type="hidden" name="court_id" value="<?php echo $courtId; ?>">

            <label for="venue_id">Venue</label>
            <select id="venue_id" name="venue_id">
                <?php foreach ($venues as $venue) { ?>
                    <option value="<?php echo $venue['venue_id']; ?>" <?php if ($venue['venue_id'] === $venueId) { echo 'selected'; } ?>><?php echo htmlspecialchars($venue['venue_name']); ?></option>
                <?php } ?>
            </select>

            <label for="court_name">Court name</label>
            <input type="text" id="court_name" name="court_name" maxlength="50" required value="<?php echo htmlspecialchars($courtName); ?>">

            <div class="field-row">
                <div>
                    <label for="court_type">Type</label>
                    <select id="court_type" name="court_type">
                        <option <?php if ($courtType === 'Indoor') { echo 'selected'; } ?>>Indoor</option>
                        <option <?php if ($courtType === 'Covered') { echo 'selected'; } ?>>Covered</option>
                        <option <?php if ($courtType === 'Outdoor') { echo 'selected'; } ?>>Outdoor</option>
                    </select>
                </div>
                <div>
                    <label for="court_use">Used for</label>
                    <select id="court_use" name="court_use">
                        <option <?php if ($courtUse === 'Rental') { echo 'selected'; } ?>>Rental</option>
                        <option <?php if ($courtUse === 'Open Play') { echo 'selected'; } ?>>Open Play</option>
                        <option <?php if ($courtUse === 'Closed') { echo 'selected'; } ?>>Closed</option>
                    </select>
                </div>
            </div>

            <label for="hourly_rate">Hourly rate in whole pesos</label>
            <input type="number" id="hourly_rate" name="hourly_rate" min="1" max="100000" required value="<?php echo $hourlyRate; ?>">

            <div class="button-row">
                <button class="btn" type="submit" name="save">Save court</button>
                <a class="btn btn-line" href="admin-courts.php">Back to courts</a>
            </div>
        </form>
    </div>
</section>

<?php require 'footer.php'; ?>
