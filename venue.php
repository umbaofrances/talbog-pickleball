<?php

require 'session.php';
require 'connect.php';

// REMEMBER THE CHOSEN VENUE
if (isset($_POST['venue_id'])) {
    $_SESSION['venue_id'] = (int) $_POST['venue_id'];
    header('Location: venue.php');
    exit;
}

if (!isset($_SESSION['venue_id'])) {
    header('Location: venues.php');
    exit;
}

$venueId = $_SESSION['venue_id'];
$userId = 0;

if (isset($_SESSION['user_id'])) {
    $userId = $_SESSION['user_id'];
}

// LOAD VENUE
$sql = "SELECT v.venue_name, v.address, v.description, v.photo, v.open_time, v.close_time, c.city_name, c.province, u.first_name, u.last_name
        FROM Venues v
        JOIN Cities c ON c.city_id = v.city_id
        JOIN Users u ON u.user_id = v.manager_id
        WHERE v.venue_id = " . $venueId;
$stmt = sqlsrv_query($connection, $sql);

if ($stmt === false) {
    error_log(print_r(sqlsrv_errors(), true));
    http_response_code(500);
    exit('Sorry, we could not load the venue. Please try again later.');
}

$venue = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

if (!$venue) {
    unset($_SESSION['venue_id']);
    $_SESSION['error'] = 'That venue was not found. Pick one from the list.';
    header('Location: venues.php');
    exit;
}

// LOAD COURTS
$sql = "SELECT court_id, court_name, court_type, court_use, hourly_rate FROM Courts WHERE venue_id = " . $venueId . " ORDER BY court_name";
$stmt = sqlsrv_query($connection, $sql);

if ($stmt === false) {
    error_log(print_r(sqlsrv_errors(), true));
    http_response_code(500);
    exit('Sorry, we could not load the courts. Please try again later.');
}

$courts = [];

while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $courts[] = $row;
}

// LOAD NEXT GAMES
$sql = "SELECT TOP 3 s.session_id, s.session_name, s.skill_level, s.play_date, s.start_time, s.end_time, s.court_count, s.max_players, s.price, v.venue_name,
        (SELECT COUNT(*) FROM OpenPlayParticipants p WHERE p.session_id = s.session_id) AS player_total,
        (SELECT COUNT(*) FROM OpenPlayParticipants p WHERE p.session_id = s.session_id AND p.user_id = " . $userId . ") AS already_joined
        FROM OpenPlaySessions s
        JOIN Venues v ON v.venue_id = s.venue_id
        WHERE s.venue_id = " . $venueId . " AND s.play_date > CAST(GETDATE() AS DATE)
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

// LOAD SNACK BAR MENU
$sql = "SELECT m.item_name, vm.price
        FROM VenueMenuItems vm
        JOIN MenuItems m ON m.menu_item_id = vm.menu_item_id
        WHERE vm.venue_id = " . $venueId . "
        ORDER BY m.category, m.item_name";
$stmt = sqlsrv_query($connection, $sql);

if ($stmt === false) {
    error_log(print_r(sqlsrv_errors(), true));
    http_response_code(500);
    exit('Sorry, we could not load the menu. Please try again later.');
}

$menuItems = [];

while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $menuItems[] = $row;
}

$pageTitle = $venue['venue_name'];
require 'header.php';
?>

<!-- VENUE HEADING -->
<section class="page-head">
    <div class="kitchen-line"><span></span></div>
    <div class="container venue-top">
        <div>
            <h1><?php echo htmlspecialchars($venue['venue_name']); ?></h1>
            <p><?php echo htmlspecialchars($venue['description']); ?></p>
        </div>
        <div class="tint">
            <img src="images/<?php echo htmlspecialchars($venue['photo']); ?>" alt="Pickleball at <?php echo htmlspecialchars($venue['venue_name']); ?>" width="1400" height="900">
        </div>
    </div>
</section>

<!-- COURTS -->
<section class="band band-fog">
    <div class="container">
        <div class="band-head">
            <h2>The courts</h2>
            <p>
                <?php echo htmlspecialchars($venue['address'] . ', ' . $venue['city_name'] . ', ' . $venue['province']); ?>.
                Open <?php echo $venue['open_time']->format('g:i A'); ?> to <?php echo $venue['close_time']->format('g:i A'); ?>.
                Facility manager: <?php echo htmlspecialchars($venue['first_name'] . ' ' . $venue['last_name']); ?>.
            </p>
        </div>

        <?php if (count($courts) === 0) { ?>
            <div class="empty">
                <h3>No lines painted yet</h3>
                <p>This venue has no courts listed yet. Please check another venue.</p>
                <a class="btn" href="venues.php">See all venues</a>
            </div>
        <?php } ?>

        <ul class="court-cards">
            <?php foreach ($courts as $court) { ?>
                <li>
                    <div class="mini-court <?php if ($court['court_use'] === 'Closed') { echo 'court-taken'; } ?>"></div>
                    <h3><?php echo htmlspecialchars($court['court_name']); ?></h3>

                    <?php if ($court['court_use'] === 'Rental') { ?>
                        <p><?php echo $court['court_type']; ?>, ₱<?php echo number_format($court['hourly_rate']); ?> per hour</p>
                        <form method="post" action="courts.php">
                            <input type="hidden" name="court_id" value="<?php echo $court['court_id']; ?>">
                            <button class="btn" type="submit">See free hours</button>
                        </form>
                    <?php } elseif ($court['court_use'] === 'Open Play') { ?>
                        <p><?php echo $court['court_type']; ?>, kept for open play</p>
                        <a class="btn btn-line" href="openplay.php">Find a game</a>
                    <?php } else { ?>
                        <p><?php echo $court['court_type']; ?>, closed for now</p>
                    <?php } ?>
                </li>
            <?php } ?>
        </ul>
    </div>
</section>

<!-- NEXT GAMES -->
<section class="band">
    <div class="container">
        <h2>Next games here</h2>

        <?php if (count($games) === 0) { ?>
            <div class="empty">
                <h3>Still 0-0-2 here</h3>
                <p>No open play is scheduled at this venue yet.</p>
                <a class="btn" href="openplay.php">See other venues</a>
            </div>
        <?php } ?>

        <div class="ticket-list ticket-list-fog">
            <?php foreach ($games as $game) { ?>
                <?php require 'ticket.php'; ?>
            <?php } ?>
        </div>
    </div>
</section>

<!-- SNACK BAR -->
<section class="snack-menu">
    <div class="container">
        <h2>Snack bar</h2>

        <?php if (count($menuItems) === 0) { ?>
            <p>The menu is not posted yet. Ask at the counter.</p>
        <?php } ?>

        <ul>
            <?php foreach ($menuItems as $item) { ?>
                <li><?php echo htmlspecialchars($item['item_name']); ?> <strong>₱<?php echo number_format($item['price']); ?></strong></li>
            <?php } ?>
        </ul>
    </div>
</section>

<?php require 'footer.php'; ?>
