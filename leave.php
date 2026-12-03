<?php

require 'session.php';
require 'check-player.php';
require 'connect.php';

if (!isset($_POST['session_id'])) {
    header('Location: profile.php');
    exit;
}

$sessionId = (int) $_POST['session_id'];

// GIVE UP THE SPOT
$sql = "DELETE p
        FROM OpenPlayParticipants p
        JOIN OpenPlaySessions s ON s.session_id = p.session_id
        WHERE p.session_id = " . $sessionId . " AND p.user_id = " . $_SESSION['user_id'] . "
        AND (s.play_date > CAST(GETDATE() AS DATE)
            OR (s.play_date = CAST(GETDATE() AS DATE) AND s.start_time > CAST(GETDATE() AS TIME)))";
$stmt = sqlsrv_query($connection, $sql);

if ($stmt === false) {
    error_log(print_r(sqlsrv_errors(), true));
    http_response_code(500);
    exit('Sorry, we could not remove you from the game. Please try again later.');
}

if (sqlsrv_rows_affected($stmt) === 1) {
    $_SESSION['success'] = 'You gave up your spot. Another player can take it now.';
} else {
    $_SESSION['error'] = 'You cannot leave a game that has already started.';
}

header('Location: profile.php');
exit;

?>
