<?php

require 'session.php';
require 'check-manager.php';
require 'connect.php';

// DELETE GAME
if (isset($_POST['delete'])) {
    $sessionId = (int) $_POST['session_id'];

    $sql = "DELETE FROM OpenPlaySessions WHERE session_id = " . $sessionId;
    $stmt = sqlsrv_query($connection, $sql);

    if ($stmt === false) {
        error_log(print_r(sqlsrv_errors(), true));
        http_response_code(500);
        exit('Sorry, we could not delete the game. Please try again later.');
    }

    $_SESSION['success'] = 'The game is off the schedule.';
    header('Location: admin-openplay.php');
    exit;
}

// LOAD GAMES
$sql = "SELECT s.session_id, s.session_name, s.skill_level, s.play_date, s.start_time, s.end_time, s.max_players, s.price, v.venue_name,
        (SELECT COUNT(*) FROM OpenPlayParticipants p WHERE p.session_id = s.session_id) AS player_total
        FROM OpenPlaySessions s
        JOIN Venues v ON v.venue_id = s.venue_id
        ORDER BY s.play_date DESC, s.start_time DESC";
$stmt = sqlsrv_query($connection, $sql);

if ($stmt === false) {
    error_log(print_r(sqlsrv_errors(), true));
    http_response_code(500);
    exit('Sorry, we could not load the games. Please try again later.');
}

$games = [];

while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $games[] = $row;
}

$pageTitle = 'Games desk';
require 'header.php';
?>

<!-- PAGE HEADING -->
<section class="page-head">
    <div class="kitchen-line"><span></span></div>
    <div class="container">
        <h1>Games</h1>
        <p>Set up open play, check who is in and record the scores after the last point.</p>
        <a class="btn btn-ball" href="admin-openplay-form.php">Schedule a game</a>
    </div>
</section>

<!-- GAME TABLE -->
<section class="band">
    <div class="container">
        <?php if (count($games) === 0) { ?>
            <div class="empty">
                <h2>Nothing on the schedule</h2>
                <p>Schedule the first game so players can claim a spot.</p>
            </div>
        <?php } else { ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>When</th>
                        <th>Game</th>
                        <th>Level</th>
                        <th>Spots taken</th>
                        <th>Price</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($games as $game) { ?>
                        <tr>
                            <td data-label="When">
                                <?php echo $game['play_date']->format('M j, Y'); ?><br>
                                <?php echo $game['start_time']->format('g:i A'); ?> to <?php echo $game['end_time']->format('g:i A'); ?>
                            </td>
                            <td data-label="Game">
                                <strong><?php echo htmlspecialchars($game['session_name']); ?></strong><br>
                                <?php echo htmlspecialchars($game['venue_name']); ?>
                            </td>
                            <td data-label="Level"><?php echo $game['skill_level']; ?></td>
                            <td data-label="Spots taken"><?php echo $game['player_total']; ?> of <?php echo $game['max_players']; ?></td>
                            <td data-label="Price">₱<?php echo number_format($game['price']); ?></td>
                            <td data-label="Actions">
                                <div class="action-row">
                                    <form method="post" action="admin-players.php">
                                        <input type="hidden" name="session_id" value="<?php echo $game['session_id']; ?>">
                                        <button class="btn btn-small btn-line" type="submit">Scores</button>
                                    </form>
                                    <form method="post" action="admin-openplay-form.php">
                                        <input type="hidden" name="session_id" value="<?php echo $game['session_id']; ?>">
                                        <button class="btn btn-small btn-line" type="submit">Update</button>
                                    </form>
                                    <form method="post" action="admin-openplay.php" onsubmit="return confirm('Delete this game and its player list?');">
                                        <input type="hidden" name="session_id" value="<?php echo $game['session_id']; ?>">
                                        <button class="btn btn-small btn-fault" type="submit" name="delete">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        <?php } ?>
    </div>
</section>

<?php require 'footer.php'; ?>
