<?php

require 'session.php';
require 'check-manager.php';
require 'connect.php';

$error = '';
$venueId = 0;
$venueName = '';
$address = '';
$cityName = '';
$province = '';
$description = '';
$openTime = '06:00';
$closeTime = '22:00';

if (isset($_POST['venue_id'])) {
    $venueId = (int) $_POST['venue_id'];
}

if (isset($_POST['save'])) {
    $venueName = trim($_POST['venue_name']);
    $address = trim($_POST['address']);
    $cityName = trim($_POST['city_name']);
    $province = trim($_POST['province']);
    $description = trim($_POST['description']);
    $openTime = date('H:i', strtotime($_POST['open_time']));
    $closeTime = date('H:i', strtotime($_POST['close_time']));

    // CHECK THE FORM
    if ($venueName === '' || $address === '' || $cityName === '' || $province === '' || $description === '') {
        $error = 'Please fill in every box.';
    } elseif (date('i', strtotime($openTime)) !== '00' || date('i', strtotime($closeTime)) !== '00') {
        $error = 'Opening and closing time must be a full hour, like 6:00 AM.';
    } elseif ($openTime < '05:00' || $closeTime > '22:00') {
        $error = 'Venues can open from 5:00 AM and must close by 10:00 PM.';
    } elseif ($closeTime <= $openTime) {
        $error = 'Closing time must be later than opening time.';
    }

    // CLEAN THE TEXT
    $safeName = str_replace("'", "''", $venueName);
    $safeAddress = str_replace("'", "''", $address);
    $safeCity = str_replace("'", "''", $cityName);
    $safeProvince = str_replace("'", "''", $province);
    $safeDescription = str_replace("'", "''", $description);

    // CHECK IF NAME IS TAKEN
    if ($error === '') {
        $sql = "SELECT venue_id FROM Venues WHERE venue_name = N'" . $safeName . "' AND venue_id <> " . $venueId;
        $stmt = sqlsrv_query($connection, $sql);

        if ($stmt === false) {
            error_log(print_r(sqlsrv_errors(), true));
            http_response_code(500);
            exit('Sorry, we could not check the venue name. Please try again later.');
        }

        if (sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $error = 'Another venue already uses that name.';
        }
    }

    if ($error === '') {

        // ADD THE CITY IF IT IS NEW
        $sql = "IF NOT EXISTS (SELECT city_id FROM Cities WHERE city_name = N'" . $safeCity . "' AND province = N'" . $safeProvince . "')
                INSERT INTO Cities (city_name, province) VALUES (N'" . $safeCity . "', N'" . $safeProvince . "')";
        $stmt = sqlsrv_query($connection, $sql);

        if ($stmt === false) {
            error_log(print_r(sqlsrv_errors(), true));
            http_response_code(500);
            exit('Sorry, we could not save the city. Please try again later.');
        }

        // GET THE CITY ID
        $sql = "SELECT city_id FROM Cities WHERE city_name = N'" . $safeCity . "' AND province = N'" . $safeProvince . "'";
        $stmt = sqlsrv_query($connection, $sql);

        if ($stmt === false) {
            error_log(print_r(sqlsrv_errors(), true));
            http_response_code(500);
            exit('Sorry, we could not find the city. Please try again later.');
        }

        $city = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

        // SAVE VENUE
        if ($venueId === 0) {
            $sql = "INSERT INTO Venues (venue_name, address, city_id, manager_id, description, open_time, close_time)
                    VALUES (N'" . $safeName . "', N'" . $safeAddress . "', " . $city['city_id'] . ", " . $_SESSION['user_id'] . ", N'" . $safeDescription . "', '" . $openTime . "', '" . $closeTime . "')";
            $_SESSION['success'] = $venueName . ' is on the map. Swap its photo and add its courts next.';
        } else {
            $sql = "UPDATE Venues
                    SET venue_name = N'" . $safeName . "', address = N'" . $safeAddress . "', city_id = " . $city['city_id'] . ", description = N'" . $safeDescription . "', open_time = '" . $openTime . "', close_time = '" . $closeTime . "'
                    WHERE venue_id = " . $venueId;
            $_SESSION['success'] = $venueName . ' is updated.';
        }

        $stmt = sqlsrv_query($connection, $sql);

        if ($stmt === false) {
            unset($_SESSION['success']);
            error_log(print_r(sqlsrv_errors(), true));
            http_response_code(500);
            exit('Sorry, we could not save the venue. Please try again later.');
        }

        header('Location: admin-venues.php');
        exit;
    }
} elseif ($venueId > 0) {

    // LOAD VENUE TO UPDATE
    $sql = "SELECT v.venue_name, v.address, v.description, v.open_time, v.close_time, c.city_name, c.province
            FROM Venues v
            JOIN Cities c ON c.city_id = v.city_id
            WHERE v.venue_id = " . $venueId;
    $stmt = sqlsrv_query($connection, $sql);

    if ($stmt === false) {
        error_log(print_r(sqlsrv_errors(), true));
        http_response_code(500);
        exit('Sorry, we could not load the venue. Please try again later.');
    }

    $venue = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

    if (!$venue) {
        $_SESSION['error'] = 'That venue was not found.';
        header('Location: admin-venues.php');
        exit;
    }

    $venueName = $venue['venue_name'];
    $address = $venue['address'];
    $cityName = $venue['city_name'];
    $province = $venue['province'];
    $description = $venue['description'];
    $openTime = $venue['open_time']->format('H:i');
    $closeTime = $venue['close_time']->format('H:i');
}

if ($venueId === 0) {
    $pageTitle = 'List your venue';
} else {
    $pageTitle = 'Update venue';
}

require 'header.php';
?>

<!-- VENUE FORM -->
<section class="band">
    <div class="container narrow">
        <h1><?php echo $pageTitle; ?></h1>

        <?php if ($error !== '') { ?>
            <div class="call call-fault" role="alert"><strong>Fault!</strong> <p><?php echo htmlspecialchars($error); ?></p></div>
        <?php } ?>

        <form method="post" action="admin-venue-form.php">
            <input type="hidden" name="venue_id" value="<?php echo $venueId; ?>">

            <label for="venue_name">Venue name</label>
            <input type="text" id="venue_name" name="venue_name" maxlength="80" required value="<?php echo htmlspecialchars($venueName); ?>">

            <label for="address">Street</label>
            <input type="text" id="address" name="address" maxlength="150" required value="<?php echo htmlspecialchars($address); ?>">

            <div class="field-row">
                <div>
                    <label for="city_name">City</label>
                    <input type="text" id="city_name" name="city_name" maxlength="60" required value="<?php echo htmlspecialchars($cityName); ?>">
                </div>
                <div>
                    <label for="province">Province</label>
                    <input type="text" id="province" name="province" maxlength="60" required value="<?php echo htmlspecialchars($province); ?>">
                </div>
            </div>

            <label for="description">What it is like to play there</label>
            <textarea id="description" name="description" rows="4" maxlength="400" required><?php echo htmlspecialchars($description); ?></textarea>

            <div class="field-row">
                <div>
                    <label for="open_time">Opens at</label>
                    <input type="time" id="open_time" name="open_time" min="05:00" max="21:00" step="3600" required value="<?php echo $openTime; ?>">
                </div>
                <div>
                    <label for="close_time">Closes at</label>
                    <input type="time" id="close_time" name="close_time" min="06:00" max="22:00" step="3600" required value="<?php echo $closeTime; ?>">
                </div>
            </div>
            <p class="hint">Use full hours between 5:00 AM and 10:00 PM.</p>

            <div class="button-row">
                <button class="btn" type="submit" name="save">Save venue</button>
                <a class="btn btn-line" href="admin-venues.php">Back to venues</a>
            </div>
        </form>
    </div>
</section>

<?php require 'footer.php'; ?>
