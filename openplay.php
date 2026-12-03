<?php

require 'session.php';
require 'connect.php';

$venueFilter = 0;
$userId = 0;

if (isset($_POST['venue_filter'])) {
    $venueFilter = (int) $_POST['venue_filter'];
}

if (isset($_SESSION['user_id'])) {
    $userId = $_SESSION['user_id'];
}

// LOAD VENUES FOR THE FILTER
$sql = "SELECT venue_id, venue_name FROM Venues ORDER BY venue_id";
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

// LOAD GAMES
$sql = "SELECT s.session_id, s.session_name, s.skill_level, s.play_date, s.start_time, s.end_time, s.court_count, s.max_players, s.price, v.venue_name,
        (SELECT COUNT(*) FROM OpenPlayParticipants p WHERE p.session_id = s.session_id) AS player_total,
        (SELECT COUNT(*) FROM OpenPlayParticipants p WHERE p.session_id = s.session_id AND p.user_id = " . $userId . ") AS already_joined
        FROM OpenPlaySessions s
        JOIN Venues v ON v.venue_id = s.venue_id
        WHERE (s.play_date > CAST(GETDATE() AS DATE)
            OR (s.play_date = CAST(GETDATE() AS DATE) AND s.start_time > CAST(GETDATE() AS TIME)))
        AND (s.venue_id = " . $venueFilter . " OR " . $venueFilter . " = 0)
        ORDER BY s.play_date, s.start_time";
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

$pageTitle = 'Open play';
require 'header.php';
?>

<!-- PAGE HEADING -->
<section class="page-head">
    <div class="kitchen-line"><span></span></div>
    <div class="container">
        <h1>Open play</h1>
        <p>Come alone or with a friend. You get matched for doubles and rotate after every game to 11.</p>
    </div>
</section>

<section class="band band-fog">
    <div class="container">
        <h2>Next games</h2>

        <!-- VENUE FILTER -->
        <form class="chips" method="post" action="openplay.php">
            <button class="chip" type="submit" name="venue_filter" value="0" aria-pressed="<?php if ($venueFilter === 0) { echo 'true'; } else { echo 'false'; } ?>">All venues</button>
            <?php foreach ($venues as $venue) { ?>
                <button class="chip" type="submit" name="venue_filter" value="<?php echo $venue['venue_id']; ?>" aria-pressed="<?php if ($venueFilter === $venue['venue_id']) { echo 'true'; } else { echo 'false'; } ?>"><?php echo htmlspecialchars($venue['venue_name']); ?></button>
            <?php } ?>
        </form>

        <!-- GAMES -->
        <?php if (count($games) === 0) { ?>
            <div class="empty">
                <h3>Still 0-0-2 here</h3>
                <p>No open play is scheduled at this venue yet. Try another venue, or book a court for your own group.</p>
                <a class="btn" href="courts.php">Book a court</a>
            </div>
        <?php } ?>

        <div class="ticket-list">
            <?php foreach ($games as $game) { ?>
                <?php require 'ticket.php'; ?>
            <?php } ?>
        </div>
    </div>
</section>

<!-- LEVEL GUIDE -->
<section class="band">
    <div class="container">
        <h2>Which level should you join</h2>

        <div class="level-guide">
            <div>
                <p class="level">Mixed levels</p>
                <strong class="flip">Any</strong>
                <p>Everyone rotates together. Good for meeting new partners.</p>
            </div>
            <div>
                <p class="level level-beginner">Beginner</p>
                <strong class="flip">2.0+</strong>
                <p>You know the two-bounce rule and you want longer rallies.</p>
            </div>
            <div>
                <p class="level level-intermediate">Intermediate</p>
                <strong class="flip">3.0+</strong>
                <p>You can dink, hit a third shot drop and keep your serve deep.</p>
            </div>
            <div>
                <p class="level level-advanced">Advanced</p>
                <strong class="flip">4.0+</strong>
                <p>You reset fast balls, speed up on purpose and move as a pair.</p>
            </div>
        </div>
    </div>
</section>

<?php require 'footer.php'; ?>
