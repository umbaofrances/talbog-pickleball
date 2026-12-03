<?php

require 'session.php';
require 'check-manager.php';
require 'connect.php';

$error = '';
$sessionId = 0;
$venueId = 0;
$sessionName = '';
$skillLevel = 'Mixed';
$playDate = date('Y-m-d', strtotime('+1 day'));
$startTime = '17:00';
$endTime = '20:00';
$courtCount = 1;
$maxPlayers = 8;
$price = 180;

if (isset($_POST['session_id'])) {
    $sessionId = (int) $_POST['session_id'];
}

if (isset($_POST['save'])) {
    $venueId = (int) $_POST['venue_id'];
    $sessionName = trim($_POST['session_name']);
    $skillLevel = $_POST['skill_level'];
    $playDate = date('Y-m-d', strtotime($_POST['play_date']));
    $startTime = date('H:i', strtotime($_POST['start_time']));
    $endTime = date('H:i', strtotime($_POST['end_time']));
    $courtCount = (int) $_POST['court_count'];
    $maxPlayers = (int) $_POST['max_players'];
    $price = (int) $_POST['price'];

    $safeSessionName = str_replace("'", "''", $sessionName);

    // CHECK THE FORM
    if ($sessionName === '') {
        $error = 'Please enter the name of the game.';
    } elseif ($skillLevel !== 'Mixed' && $skillLevel !== 'Beginner' && $skillLevel !== 'Intermediate' && $skillLevel !== 'Advanced') {
        $error = 'Please choose a level.';
    } elseif ($sessionId === 0 && $playDate < date('Y-m-d')) {
        $error = 'The date cannot be in the past.';
    } elseif ($endTime <= $startTime) {
        $error = 'The game must end later than it starts.';
    } elseif ($courtCount < 1) {
        $error = 'Open play needs at least 1 court.';
    } elseif ($maxPlayers < 2 || $maxPlayers > 40) {
        $error = 'Player limit must be from 2 to 40.';
    } elseif ($price < 0 || $price > 100000) {
        $error = 'Price must be from 0 to 100000 pesos.';
    }

    // CHECK VENUE HOURS AND OPEN PLAY COURTS
    if ($error === '') {
        $sql = "SELECT v.open_time, v.close_time,
                (SELECT COUNT(*) FROM Courts c WHERE c.venue_id = v.venue_id AND c.court_use = 'Open Play') AS open_play_courts
                FROM Venues v
                WHERE v.venue_id = " . $venueId;
        $stmt = sqlsrv_query($connection, $sql);

        if ($stmt === false) {
            error_log(print_r(sqlsrv_errors(), true));
            http_response_code(500);
            exit('Sorry, we could not check the venue. Please try again later.');
        }

        $venueInfo = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

        if (!$venueInfo) {
            $error = 'Please choose a venue.';
        } elseif ($startTime < $venueInfo['open_time']->format('H:i') || $endTime > $venueInfo['close_time']->format('H:i')) {
            $error = 'This venue is open from ' . $venueInfo['open_time']->format('g:i A') . ' to ' . $venueInfo['close_time']->format('g:i A') . '.';
        } elseif ($courtCount > $venueInfo['open_play_courts']) {
            $error = 'Open play courts at this venue: ' . $venueInfo['open_play_courts'] . '. Use fewer courts, or set more courts to Open Play.';
        }
    }

    // CHECK FOR ANOTHER GAME AT THE SAME TIME
    if ($error === '') {
        $sql = "SELECT session_name FROM OpenPlaySessions
                WHERE venue_id = " . $venueId . " AND play_date = '" . $playDate . "' AND session_id <> " . $sessionId . "
                AND start_time < '" . $endTime . "' AND end_time > '" . $startTime . "'";
        $stmt = sqlsrv_query($connection, $sql);

        if ($stmt === false) {
            error_log(print_r(sqlsrv_errors(), true));
            http_response_code(500);
            exit('Sorry, we could not check the schedule. Please try again later.');
        }

        $otherGame = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

        if ($otherGame) {
            $error = $otherGame['session_name'] . ' is already on at this venue at that time.';
        }
    }

    // CHECK PLAYERS WHO ARE ALREADY IN
    if ($error === '') {
        $sql = "SELECT COUNT(*) AS player_total FROM OpenPlayParticipants WHERE session_id = " . $sessionId;
        $stmt = sqlsrv_query($connection, $sql);

        if ($stmt === false) {
            error_log(print_r(sqlsrv_errors(), true));
            http_response_code(500);
            exit('Sorry, we could not check the players. Please try again later.');
        }

        $joined = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

        if ($maxPlayers < $joined['player_total']) {
            $error = 'Player limit cannot be lower than the ' . $joined['player_total'] . ' players who are already in.';
        }
    }

    // SAVE GAME
    if ($error === '') {
        if ($sessionId === 0) {
            $sql = "INSERT INTO OpenPlaySessions (venue_id, session_name, skill_level, play_date, start_time, end_time, court_count, max_players, price)
                    VALUES (" . $venueId . ", N'" . $safeSessionName . "', '" . $skillLevel . "', '" . $playDate . "', '" . $startTime . "', '" . $endTime . "', " . $courtCount . ", " . $maxPlayers . ", " . $price . ")";
        } else {
            $sql = "UPDATE OpenPlaySessions
                    SET venue_id = " . $venueId . ", session_name = N'" . $safeSessionName . "', skill_level = '" . $skillLevel . "', play_date = '" . $playDate . "', start_time = '" . $startTime . "', end_time = '" . $endTime . "', court_count = " . $courtCount . ", max_players = " . $maxPlayers . ", price = " . $price . "
                    WHERE session_id = " . $sessionId;
        }

        $stmt = sqlsrv_query($connection, $sql);

        if ($stmt === false) {
            error_log(print_r(sqlsrv_errors(), true));
            http_response_code(500);
            exit('Sorry, we could not save the game. Please try again later.');
        }

        $_SESSION['success'] = $sessionName . ' is on the schedule.';
        header('Location: admin-openplay.php');
        exit;
    }
} elseif ($sessionId > 0) {

    // LOAD GAME TO UPDATE
    $sql = "SELECT venue_id, session_name, skill_level, play_date, start_time, end_time, court_count, max_players, price
            FROM OpenPlaySessions
            WHERE session_id = " . $sessionId;
    $stmt = sqlsrv_query($connection, $sql);

    if ($stmt === false) {
        error_log(print_r(sqlsrv_errors(), true));
        http_response_code(500);
        exit('Sorry, we could not load the game. Please try again later.');
    }

    $game = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

    if (!$game) {
        $_SESSION['error'] = 'That game was not found.';
        header('Location: admin-openplay.php');
        exit;
    }

    $venueId = $game['venue_id'];
    $sessionName = $game['session_name'];
    $skillLevel = $game['skill_level'];
    $playDate = $game['play_date']->format('Y-m-d');
    $startTime = $game['start_time']->format('H:i');
    $endTime = $game['end_time']->format('H:i');
    $courtCount = $game['court_count'];
    $maxPlayers = $game['max_players'];
    $price = (int) $game['price'];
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

if ($sessionId === 0) {
    $pageTitle = 'Schedule a game';
} else {
    $pageTitle = 'Update game';
}

require 'header.php';
?>

<!-- GAME FORM -->
<section class="band">
    <div class="container narrow">
        <h1><?php echo $pageTitle; ?></h1>

        <?php if ($error !== '') { ?>
            <div class="call call-fault" role="alert"><strong>Fault!</strong> <p><?php echo htmlspecialchars($error); ?></p></div>
        <?php } ?>

        <form method="post" action="admin-openplay-form.php">
            <input type="hidden" name="session_id" value="<?php echo $sessionId; ?>">

            <label for="session_name">Name of the game</label>
            <input type="text" id="session_name" name="session_name" maxlength="80" required value="<?php echo htmlspecialchars($sessionName); ?>">

            <div class="field-row">
                <div>
                    <label for="venue_id">Venue</label>
                    <select id="venue_id" name="venue_id">
                        <?php foreach ($venues as $venue) { ?>
                            <option value="<?php echo $venue['venue_id']; ?>" <?php if ($venue['venue_id'] === $venueId) { echo 'selected'; } ?>><?php echo htmlspecialchars($venue['venue_name']); ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div>
                    <label for="skill_level">Level</label>
                    <select id="skill_level" name="skill_level">
                        <option <?php if ($skillLevel === 'Mixed') { echo 'selected'; } ?>>Mixed</option>
                        <option <?php if ($skillLevel === 'Beginner') { echo 'selected'; } ?>>Beginner</option>
                        <option <?php if ($skillLevel === 'Intermediate') { echo 'selected'; } ?>>Intermediate</option>
                        <option <?php if ($skillLevel === 'Advanced') { echo 'selected'; } ?>>Advanced</option>
                    </select>
                </div>
            </div>

            <label for="play_date">Day</label>
            <input type="date" id="play_date" name="play_date" required value="<?php echo $playDate; ?>">

            <div class="field-row">
                <div>
                    <label for="start_time">First serve</label>
                    <input type="time" id="start_time" name="start_time" required value="<?php echo $startTime; ?>">
                </div>
                <div>
                    <label for="end_time">Last point</label>
                    <input type="time" id="end_time" name="end_time" required value="<?php echo $endTime; ?>">
                </div>
            </div>

            <div class="field-row field-row-three">
                <div>
                    <label for="court_count">Courts</label>
                    <input type="number" id="court_count" name="court_count" min="1" max="20" required value="<?php echo $courtCount; ?>">
                </div>
                <div>
                    <label for="max_players">Player limit</label>
                    <input type="number" id="max_players" name="max_players" min="2" max="40" required value="<?php echo $maxPlayers; ?>">
                </div>
                <div>
                    <label for="price">Price in pesos</label>
                    <input type="number" id="price" name="price" min="0" max="100000" required value="<?php echo $price; ?>">
                </div>
            </div>

            <div class="button-row">
                <button class="btn" type="submit" name="save">Save game</button>
                <a class="btn btn-line" href="admin-openplay.php">Back to games</a>
            </div>
        </form>
    </div>
</section>

<?php require 'footer.php'; ?>
