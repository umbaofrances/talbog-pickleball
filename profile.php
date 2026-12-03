<?php

require 'session.php';
require 'check-player.php';
require 'connect.php';

// LOAD PLAYER
$sql = "SELECT first_name, skill_level,
        (SELECT COUNT(*) FROM OpenPlayParticipants p WHERE p.user_id = Users.user_id AND p.games_won + p.games_lost > 0) AS plays,
        (SELECT ISNULL(SUM(p.games_won), 0) FROM OpenPlayParticipants p WHERE p.user_id = Users.user_id) AS total_won,
        (SELECT ISNULL(SUM(p.games_lost), 0) FROM OpenPlayParticipants p WHERE p.user_id = Users.user_id) AS total_lost
        FROM Users
        WHERE user_id = " . $_SESSION['user_id'];
$stmt = sqlsrv_query($connection, $sql);

if ($stmt === false) {
    error_log(print_r(sqlsrv_errors(), true));
    http_response_code(500);
    exit('Sorry, we could not load your page. Please try again later.');
}

$player = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

// LOAD UPCOMING GAMES
$sql = "SELECT s.session_id, s.session_name, s.play_date, s.start_time, s.end_time, v.venue_name
        FROM OpenPlayParticipants p
        JOIN OpenPlaySessions s ON s.session_id = p.session_id
        JOIN Venues v ON v.venue_id = s.venue_id
        WHERE p.user_id = " . $_SESSION['user_id'] . "
        AND (s.play_date > CAST(GETDATE() AS DATE)
            OR (s.play_date = CAST(GETDATE() AS DATE) AND s.start_time > CAST(GETDATE() AS TIME)))
        ORDER BY s.play_date, s.start_time";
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

$pageTitle = 'My game';
require 'header.php';
?>

<!-- PAGE HEADING -->
<section class="page-head">
    <div class="kitchen-line"><span></span></div>
    <div class="container">
        <h1>You're up, <?php echo htmlspecialchars($player['first_name']); ?></h1>
        <p>Your numbers, your next games and the way to everything else you play.</p>
    </div>
</section>

<section class="band">
    <div class="container">

        <!-- PLAYER CARD -->
        <div class="player-card">
            <p><span class="flip"><?php echo $player['plays']; ?></span> open plays</p>
            <p><span class="flip"><?php echo $player['total_won']; ?></span> games won</p>
            <p><span class="flip"><?php echo $player['total_lost']; ?></span> games lost</p>
            <p class="level level-<?php echo strtolower($player['skill_level']); ?>"><?php echo $player['skill_level']; ?></p>
        </div>

        <div class="player-page">

            <!-- COURT MENU -->
            <nav class="court-menu" aria-label="My pages">
                <a href="mybookings.php">My courts</a>
                <a href="playhistory.php">Match log</a>
                <a href="rankings.php">Leader-<br>board</a>
                <a href="editprofile.php">My details</a>
            </nav>

            <!-- UPCOMING GAMES -->
            <div>
                <h2>Next on court</h2>

                <?php if (count($plays) === 0) { ?>
                    <div class="empty">
                        <h3>Your paddle is not in the queue</h3>
                        <p>Claim a spot in an open play and it will show up here.</p>
                        <a class="btn" href="openplay.php">Find an open play</a>
                    </div>
                <?php } else { ?>
                    <ul class="row-list">
                        <?php foreach ($plays as $play) { ?>
                            <li class="row-item">
                                <p class="row-date">
                                    <?php echo $play['play_date']->format('D'); ?>
                                    <strong class="flip"><?php echo $play['play_date']->format('j'); ?></strong>
                                    <?php echo $play['play_date']->format('M'); ?>
                                </p>
                                <div class="row-main">
                                    <h3><?php echo htmlspecialchars($play['session_name']); ?></h3>
                                    <p><?php echo $play['start_time']->format('g:i A'); ?> to <?php echo $play['end_time']->format('g:i A'); ?>, <?php echo htmlspecialchars($play['venue_name']); ?></p>
                                </div>
                                <form method="post" action="leave.php" onsubmit="return confirm('Give up your spot in this game?');">
                                    <input type="hidden" name="session_id" value="<?php echo $play['session_id']; ?>">
                                    <button class="btn btn-fault" type="submit">Give up my spot</button>
                                </form>
                            </li>
                        <?php } ?>
                    </ul>
                <?php } ?>
            </div>
        </div>
    </div>
</section>

<?php require 'footer.php'; ?>
