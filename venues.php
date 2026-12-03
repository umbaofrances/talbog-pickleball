<?php

require 'session.php';
require 'connect.php';

// LOAD VENUES
$sql = "SELECT v.venue_id, v.venue_name, v.address, v.description, v.photo, v.open_time, v.close_time, c.city_name, c.province,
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

$pageTitle = 'Venues';
require 'header.php';
?>

<!-- PAGE HEADING -->
<section class="page-head">
    <div class="kitchen-line"><span></span></div>
    <div class="container">
        <h1>Where we play</h1>
        <p>Same lines, same net height, very different crowds. Find the courts closest to you.</p>
    </div>
</section>

<!-- VENUE LIST -->
<section class="band">
    <div class="container">
        <?php if (count($venues) === 0) { ?>
            <div class="empty">
                <h2>No venues yet</h2>
                <p>A facility manager can list the first one.</p>
                <a class="btn" href="admin-venue-form.php">List your venue</a>
            </div>
        <?php } ?>

        <?php foreach ($venues as $venue) { ?>
            <article class="venue-block">
                <div class="tint">
                    <img src="images/<?php echo htmlspecialchars($venue['photo']); ?>" alt="Pickleball at <?php echo htmlspecialchars($venue['venue_name']); ?>" width="1400" height="900" loading="lazy">
                </div>
                <div>
                    <h2><?php echo htmlspecialchars($venue['city_name']); ?></h2>
                    <p><?php echo htmlspecialchars($venue['description']); ?></p>
                    <p>
                        <strong><?php echo htmlspecialchars($venue['venue_name']); ?></strong><br>
                        <?php echo htmlspecialchars($venue['address'] . ', ' . $venue['city_name'] . ', ' . $venue['province']); ?><br>
                        <?php echo $venue['court_total']; ?> <?php if ($venue['court_total'] === 1) { echo 'court'; } else { echo 'courts'; } ?>,
                        open <?php echo $venue['open_time']->format('g:i A'); ?> to <?php echo $venue['close_time']->format('g:i A'); ?>
                    </p>
                    <form method="post" action="venue.php">
                        <input type="hidden" name="venue_id" value="<?php echo $venue['venue_id']; ?>">
                        <button class="btn" type="submit">See courts and games</button>
                    </form>
                </div>
            </article>
        <?php } ?>
    </div>
</section>

<?php require 'footer.php'; ?>
