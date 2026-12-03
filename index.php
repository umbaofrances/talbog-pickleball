<?php

require 'session.php';
require 'connect.php';

$userId = 0;

if (isset($_SESSION['user_id'])) {
    $userId = $_SESSION['user_id'];
}

// LOAD NEXT GAMES
$sql = "SELECT TOP 8 s.session_id, s.session_name, s.skill_level, s.play_date, s.start_time, s.end_time, s.court_count, s.max_players, s.price, v.venue_name,
        (SELECT COUNT(*) FROM OpenPlayParticipants p WHERE p.session_id = s.session_id) AS player_total,
        (SELECT COUNT(*) FROM OpenPlayParticipants p WHERE p.session_id = s.session_id AND p.user_id = " . $userId . ") AS already_joined
        FROM OpenPlaySessions s
        JOIN Venues v ON v.venue_id = s.venue_id
        WHERE s.play_date > CAST(GETDATE() AS DATE)
        AND s.max_players > (SELECT COUNT(*) FROM OpenPlayParticipants p WHERE p.session_id = s.session_id)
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

// LOAD TOP THREE PLAYERS
$sql = "SELECT TOP 3 u.first_name, u.last_name, SUM(p.games_won) AS total_won, SUM(p.games_lost) AS total_lost
        FROM OpenPlayParticipants p
        JOIN Users u ON u.user_id = p.user_id
        WHERE p.games_won + p.games_lost > 0
        GROUP BY u.user_id, u.first_name, u.last_name
        ORDER BY total_won DESC, total_lost, u.last_name";
$stmt = sqlsrv_query($connection, $sql);

if ($stmt === false) {
    error_log(print_r(sqlsrv_errors(), true));
    http_response_code(500);
    exit('Sorry, we could not load the leaderboard. Please try again later.');
}

$leaders = [];

while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $leaders[] = $row;
}

// LOAD VENUES
$sql = "SELECT v.venue_id, v.venue_name, v.photo, v.open_time, v.close_time, c.city_name,
        (SELECT COUNT(*) FROM Courts WHERE Courts.venue_id = v.venue_id) AS court_total
        FROM Venues v
        JOIN Cities c ON c.city_id = v.city_id
        ORDER BY v.venue_id";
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

$shown = 0;
$place = 0;

$pageTitle = 'Courts, open play and rankings';
require 'header.php';
?>

<!-- HERO -->
<section class="hero">
    <div class="kitchen-line"></div>
    <p class="hero-paint" aria-hidden="true">no volley zone</p>

    <div class="container hero-row">
        <div class="hero-words">
            <h1>
                <span>Serve bounces.</span>
                <span>Return bounces.</span>
                <span>Then, good luck.</span>
            </h1>
            <p>Talbog is Tagalog for bounce. Book a court, jump into open play and chase the top of the leaderboard at our pickleball venues in the Philippines.</p>
            <p><a href="openplay.php">Find an open play near you</a></p>
        </div>

        <a class="ball-button" href="courts.php"><span>Book a court</span></a>
    </div>
</section>

<!-- TICKER -->
<?php if (count($games) > 0) { ?>
    <div class="ticker">
        <input type="checkbox" id="pause-ticker">
        <label for="pause-ticker">Pause</label>

        <div class="ticker-row">
            <?php for ($copy = 1; $copy <= 2; $copy++) { ?>
                <p <?php if ($copy === 2) { echo 'aria-hidden="true"'; } ?>>
                    <?php foreach ($games as $game) { ?>
                        <span><?php echo $game['play_date']->format('D'); ?> <?php echo $game['start_time']->format('g:i A'); ?>, <?php echo htmlspecialchars($game['session_name']); ?> at <?php echo htmlspecialchars($game['venue_name']); ?></span>
                    <?php } ?>
                </p>
            <?php } ?>
        </div>
    </div>
<?php } ?>

<!-- GAMES WITH OPEN SPOTS -->
<section class="band band-fog">
    <div class="container">
        <div class="band-head">
            <h2>Games with open spots</h2>
            <p>Bring a paddle, get paired for doubles and rotate after every game.</p>
        </div>

        <?php if (count($games) === 0) { ?>
            <div class="empty">
                <h3>Still 0-0-2 here</h3>
                <p>No open play is scheduled right now. You can still book a court.</p>
                <a class="btn" href="courts.php">Book a court</a>
            </div>
        <?php } ?>

        <div class="ticket-list">
            <?php foreach ($games as $game) { ?>
                <?php if ($shown < 3) { ?>
                    <?php require 'ticket.php'; ?>
                    <?php $shown = $shown + 1; ?>
                <?php } ?>
            <?php } ?>
        </div>

        <p><a class="big-link" href="openplay.php">See every open play</a></p>
    </div>
</section>

<!-- FOUR SHOTS -->
<section class="band">
    <div class="container">
        <h2>Four shots into your first game</h2>

        <ol class="shots">
            <li>
                <strong class="flip">1</strong>
                <h3>Serve</h3>
                <p>Make a player account. One short form and you are in the rotation.</p>
            </li>
            <li>
                <strong class="flip">2</strong>
                <h3>Return</h3>
                <p>Pick a private court by the hour, or an open play at your level.</p>
            </li>
            <li>
                <strong class="flip">3</strong>
                <h3>Third shot drop</h3>
                <p>Show up ten minutes early, warm up and pay at the counter.</p>
            </li>
            <li>
                <strong class="flip">4</strong>
                <h3>Kitchen line</h3>
                <p>Win games. The manager records your score and your name climbs.</p>
            </li>
        </ol>
    </div>
</section>

<!-- TOP THREE -->
<section class="band band-night">
    <div class="container">
        <div class="band-head">
            <h2>Who holds the kitchen line</h2>
            <p>The three players with the most open play wins.</p>
        </div>

        <?php if (count($leaders) === 0) { ?>
            <div class="empty">
                <h3>The podium is empty</h3>
                <p>Scores show up here after the first open play is recorded.</p>
            </div>
        <?php } ?>

        <ol class="podium">
            <?php foreach ($leaders as $leader) { ?>
                <?php $place = $place + 1; ?>
                <li class="podium-<?php echo $place; ?>">
                    <p class="podium-name"><?php echo htmlspecialchars($leader['first_name'] . ' ' . $leader['last_name']); ?></p>
                    <div class="podium-block">
                        <strong><?php echo $place; ?></strong>
                        <p><span class="flip"><?php echo $leader['total_won']; ?></span> wins</p>
                    </div>
                </li>
            <?php } ?>
        </ol>

        <p><a class="big-link" href="rankings.php">See the full leaderboard</a></p>
    </div>
</section>

<!-- VENUES -->
<section class="band">
    <div class="container">
        <h2>Pick your home court</h2>

        <?php foreach ($venues as $venue) { ?>
            <form method="post" action="venue.php">
                <input type="hidden" name="venue_id" value="<?php echo $venue['venue_id']; ?>">
                <button class="city-row" type="submit">
                    <span class="city-name"><?php echo htmlspecialchars($venue['city_name']); ?></span>
                    <span class="city-info">
                        <?php echo htmlspecialchars($venue['venue_name']); ?><br>
                        <?php echo $venue['court_total']; ?> <?php if ($venue['court_total'] === 1) { echo 'court'; } else { echo 'courts'; } ?>,
                        <?php echo $venue['open_time']->format('g A'); ?> to <?php echo $venue['close_time']->format('g A'); ?>
                    </span>
                    <span class="city-photo"><img src="images/<?php echo htmlspecialchars($venue['photo']); ?>" alt="" width="1400" height="900" loading="lazy"></span>
                </button>
            </form>
        <?php } ?>
    </div>
</section>

<!-- SNACK BAR -->
<p class="snack-strip">Between games, every venue has a small bar for coffee, juice and snacks.</p>

<!-- YOUR SERVE -->
<section class="serve">
    <div class="container">
        <h2>Your serve</h2>

        <?php if (isset($_SESSION['user_id'])) { ?>
            <p>You are signed in, so the next point is yours.</p>
            <div class="button-row">
                <a class="btn btn-ball" href="openplay.php">Find an open play</a>
                <a class="btn btn-white" href="courts.php">Book a court</a>
            </div>
        <?php } else { ?>
            <p>Make a player account, then book a court or claim a spot in open play.</p>
            <div class="button-row">
                <a class="btn btn-ball" href="register.php">Create a player account</a>
                <a class="btn btn-white" href="login.php">Sign in</a>
            </div>
        <?php } ?>

        <p>Do you run a pickleball facility? <a href="admin-venue-form.php">List your venue</a></p>
    </div>
</section>

<!-- CONTACT FORM -->
<section class="band">
    <div class="container">
        <div class="band-head">
            <h2>Ask the front desk</h2>
            <p>Courts, levels, group bookings or a lost paddle.</p>
        </div>

        <form class="desk-form" method="post" action="contact.php">
            <div>
                <label for="sender_name">Your name</label>
                <input type="text" id="sender_name" name="sender_name" maxlength="100" autocomplete="name" required>
            </div>
            <div>
                <label for="sender_email">Email address</label>
                <input type="email" id="sender_email" name="sender_email" maxlength="100" autocomplete="email" required>
            </div>
            <div class="desk-question">
                <label for="message_text">Your question</label>
                <textarea id="message_text" name="message_text" rows="3" maxlength="1000" required></textarea>
            </div>
            <button class="btn" type="submit" name="send">Send to the desk</button>
        </form>
    </div>
</section>

<?php require 'footer.php'; ?>
