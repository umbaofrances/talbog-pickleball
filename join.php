<?php

require 'session.php';

// COME BACK HERE AFTER SIGN IN
if (isset($_POST['session_id'])) {
    $_SESSION['go_back'] = 'openplay.php';
}

require 'check-player.php';
require 'connect.php';

unset($_SESSION['go_back']);

if (!isset($_POST['session_id'])) {
    header('Location: openplay.php');
    exit;
}

$sessionId = (int) $_POST['session_id'];
$userId = $_SESSION['user_id'];

// LOAD GAME
$sql = "SELECT s.session_name, s.max_players,
        (SELECT COUNT(*) FROM OpenPlayParticipants p WHERE p.session_id = s.session_id) AS player_total,
        (SELECT COUNT(*) FROM OpenPlayParticipants p WHERE p.session_id = s.session_id AND p.user_id = " . $userId . ") AS already_joined
        FROM OpenPlaySessions s
        WHERE s.session_id = " . $sessionId . "
        AND (s.play_date > CAST(GETDATE() AS DATE)
            OR (s.play_date = CAST(GETDATE() AS DATE) AND s.start_time > CAST(GETDATE() AS TIME)))";
$stmt = sqlsrv_query($connection, $sql);

if ($stmt === false) {
    error_log(print_r(sqlsrv_errors(), true));
    http_response_code(500);
    exit('Sorry, we could not load that game. Please try again later.');
}

$game = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

// CHECK THE RULES
if (!$game) {
    $_SESSION['error'] = 'That game has started or is no longer on the schedule.';
    header('Location: openplay.php');
    exit;
}

if ($game['already_joined'] > 0) {
    $_SESSION['error'] = 'You already have a spot in ' . $game['session_name'] . '.';
    header('Location: openplay.php');
    exit;
}

if ($game['player_total'] >= $game['max_players']) {
    $_SESSION['error'] = $game['session_name'] . ' has a full rack. Pick another game.';
    header('Location: openplay.php');
    exit;
}

// SAVE THE SPOT
$sql = "INSERT INTO OpenPlayParticipants (session_id, user_id)
        SELECT s.session_id, " . $userId . "
        FROM OpenPlaySessions s WITH (UPDLOCK)
        WHERE s.session_id = " . $sessionId . "
        AND s.max_players > (SELECT COUNT(*) FROM OpenPlayParticipants p WHERE p.session_id = s.session_id)";
$stmt = sqlsrv_query($connection, $sql);

if ($stmt === false) {
    error_log(print_r(sqlsrv_errors(), true));
    http_response_code(500);
    exit('Sorry, we could not save your spot. Please try again later.');
}

if (sqlsrv_rows_affected($stmt) !== 1) {
    $_SESSION['error'] = 'Someone took the last spot in ' . $game['session_name'] . '. Pick another game.';
    header('Location: openplay.php');
    exit;
}

$_SESSION['success'] = 'You have a spot in ' . $game['session_name'] . '. Bring your paddle and pay at the counter.';
header('Location: profile.php');
exit;

?>
