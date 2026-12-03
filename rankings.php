<?php

require 'session.php';
require 'connect.php';

// LOAD LEADERBOARD
$sql = "SELECT TOP 20 u.first_name, u.last_name, u.skill_level,
        COUNT(*) AS plays, SUM(p.games_won) AS total_won, SUM(p.games_lost) AS total_lost
        FROM OpenPlayParticipants p
        JOIN Users u ON u.user_id = p.user_id
        WHERE p.games_won + p.games_lost > 0
        GROUP BY u.user_id, u.first_name, u.last_name, u.skill_level
        ORDER BY total_won DESC, total_lost, u.last_name";
$stmt = sqlsrv_query($connection, $sql);

if ($stmt === false) {
    error_log(print_r(sqlsrv_errors(), true));
    http_response_code(500);
    exit('Sorry, we could not load the leaderboard. Please try again later.');
}

$players = [];

while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $players[] = $row;
}

$place = 0;
$rank = 0;

$pageTitle = 'Leaderboard';
require 'header.php';
?>

<!-- PAGE HEADING -->
<section class="page-head">
    <div class="kitchen-line"><span></span></div>
    <div class="container">
        <h1>Leaderboard</h1>
        <p>Ranked by games won in open play. Same number of wins? Fewer losses goes first.</p>
    </div>
</section>

<?php if (count($players) === 0) { ?>
    <section class="band">
        <div class="container">
            <div class="empty">
                <h2>The podium is empty</h2>
                <p>Scores show up here after a facility manager records them.</p>
                <a class="btn" href="openplay.php">Find an open play</a>
            </div>
        </div>
    </section>
<?php } else { ?>

    <!-- PODIUM -->
    <section class="band podium-band">
        <div class="container">
            <ol class="podium">
                <?php foreach ($players as $player) { ?>
                    <?php $place = $place + 1; ?>
                    <?php if ($place <= 3) { ?>
                        <li class="podium-<?php echo $place; ?>">
                            <p class="podium-name"><?php echo htmlspecialchars($player['first_name'] . ' ' . $player['last_name']); ?></p>
                            <div class="podium-block">
                                <strong><?php echo $place; ?></strong>
                                <p><span class="flip"><?php echo $player['total_won']; ?></span> wins</p>
                            </div>
                        </li>
                    <?php } ?>
                <?php } ?>
            </ol>
        </div>
    </section>

    <!-- FULL TABLE -->
    <section class="band">
        <div class="container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Player</th>
                        <th>Level</th>
                        <th>Open plays</th>
                        <th>Won</th>
                        <th>Lost</th>
                        <th>Win rate</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($players as $player) { ?>
                        <?php $rank = $rank + 1; ?>
                        <?php $winRate = round($player['total_won'] / ($player['total_won'] + $player['total_lost']) * 100); ?>
                        <tr>
                            <td data-label="Rank"><span class="rank-number"><?php echo $rank; ?></span></td>
                            <td data-label="Player"><strong><?php echo htmlspecialchars($player['first_name'] . ' ' . $player['last_name']); ?></strong></td>
                            <td data-label="Level"><?php echo $player['skill_level']; ?></td>
                            <td data-label="Open plays"><?php echo $player['plays']; ?></td>
                            <td data-label="Won"><span class="flip"><?php echo $player['total_won']; ?></span></td>
                            <td data-label="Lost"><?php echo $player['total_lost']; ?></td>
                            <td data-label="Win rate">
                                <?php echo $winRate; ?>%
                                <div class="win-bar"><span style="width: <?php echo $winRate; ?>%"></span></div>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </section>
<?php } ?>

<?php require 'footer.php'; ?>
