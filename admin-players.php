<?php

require 'session.php';
require 'check-manager.php';
require 'connect.php';

// REMEMBER THE CHOSEN GAME
if (isset($_POST['session_id'])) {
    $_SESSION['score_session_id'] = (int) $_POST['session_id'];
}

if (!isset($_SESSION['score_session_id'])) {
    header('Location: admin-openplay.php');
    exit;
}

$sessionId = $_SESSION['score_session_id'];

// SAVE SCORE
if (isset($_POST['save_score'])) {
    $playerId = (int) $_POST['user_id'];
    $gamesWon = (int) $_POST['games_won'];
    $gamesLost = (int) $_POST['games_lost'];

    if ($gamesWon < 0 || $gamesWon > 50 || $gamesLost < 0 || $gamesLost > 50) {
        $_SESSION['error'] = 'Games won and lost must be from 0 to 50.';
    } else {
        $sql = "UPDATE OpenPlayParticipants
                SET games_won = " . $gamesWon . ", games_lost = " . $gamesLost . "
                WHERE session_id = " . $sessionId . " AND user_id = " . $playerId;
        $stmt = sqlsrv_query($connection, $sql);

        if ($stmt === false) {
            error_log(print_r(sqlsrv_errors(), true));
            http_response_code(500);
            exit('Sorry, we could not save the score. Please try again later.');
        }

        $_SESSION['success'] = 'The score is on the board.';
    }

    header('Location: admin-players.php');
    exit;
}

// LOAD GAME
$sql = "SELECT s.session_name, s.play_date, v.venue_name
        FROM OpenPlaySessions s
        JOIN Venues v ON v.venue_id = s.venue_id
        WHERE s.session_id = " . $sessionId;
$stmt = sqlsrv_query($connection, $sql);

if ($stmt === false) {
    error_log(print_r(sqlsrv_errors(), true));
    http_response_code(500);
    exit('Sorry, we could not load the game. Please try again later.');
}

$game = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

if (!$game) {
    unset($_SESSION['score_session_id']);
    $_SESSION['error'] = 'That game was not found.';
    header('Location: admin-openplay.php');
    exit;
}

// LOAD PLAYERS
$sql = "SELECT u.user_id, u.first_name, u.last_name, u.skill_level, p.games_won, p.games_lost
        FROM OpenPlayParticipants p
        JOIN Users u ON u.user_id = p.user_id
        WHERE p.session_id = " . $sessionId . "
        ORDER BY u.last_name, u.first_name";
$stmt = sqlsrv_query($connection, $sql);

if ($stmt === false) {
    error_log(print_r(sqlsrv_errors(), true));
    http_response_code(500);
    exit('Sorry, we could not load the players. Please try again later.');
}

$players = [];

while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $players[] = $row;
}

$pageTitle = 'Scores';
require 'header.php';
?>

<!-- PAGE HEADING -->
<section class="page-head">
    <div class="kitchen-line"><span></span></div>
    <div class="container">
        <h1>Scores</h1>
        <p><?php echo htmlspecialchars($game['session_name']); ?> at <?php echo htmlspecialchars($game['venue_name']); ?>, <?php echo $game['play_date']->format('F j, Y'); ?></p>
        <a class="btn btn-white" href="admin-openplay.php">Back to games</a>
    </div>
</section>

<!-- PLAYER LIST -->
<section class="band">
    <div class="container">
        <?php if (count($players) === 0) { ?>
            <div class="empty">
                <h2>The rack is empty</h2>
                <p>Players show up here after they claim a spot.</p>
            </div>
        <?php } else { ?>
            <ul class="row-list">
                <?php foreach ($players as $player) { ?>
                    <li class="row-item">
                        <div class="row-main">
                            <h2><?php echo htmlspecialchars($player['first_name'] . ' ' . $player['last_name']); ?></h2>
                            <p><?php echo $player['skill_level']; ?></p>
                        </div>
                        <form class="score-form" method="post" action="admin-players.php">
                            <input type="hidden" name="user_id" value="<?php echo $player['user_id']; ?>">
                            <div>
                                <label for="won-<?php echo $player['user_id']; ?>">Won</label>
                                <input type="number" id="won-<?php echo $player['user_id']; ?>" name="games_won" min="0" max="50" required value="<?php echo $player['games_won']; ?>">
                            </div>
                            <div>
                                <label for="lost-<?php echo $player['user_id']; ?>">Lost</label>
                                <input type="number" id="lost-<?php echo $player['user_id']; ?>" name="games_lost" min="0" max="50" required value="<?php echo $player['games_lost']; ?>">
                            </div>
                            <button class="btn" type="submit" name="save_score">Save score</button>
                        </form>
                    </li>
                <?php } ?>
            </ul>
        <?php } ?>
    </div>
</section>

<?php require 'footer.php'; ?>
