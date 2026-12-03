<?php

require 'session.php';
require 'check-manager.php';
require 'connect.php';

// LOAD VENUES
$sql = "SELECT v.venue_id, v.venue_name, v.address, v.photo, c.city_name, c.province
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

$pageTitle = 'Venues desk';
require 'header.php';
?>

<!-- PAGE HEADING -->
<section class="page-head">
    <div class="kitchen-line"><span></span></div>
    <div class="container">
        <h1>Venues</h1>
        <p>Add a new venue, update its details or swap its photo.</p>
        <a class="btn btn-ball" href="admin-venue-form.php">Add a venue</a>
    </div>
</section>

<!-- VENUE LIST -->
<section class="band">
    <div class="container">
        <?php if (count($venues) === 0) { ?>
            <div class="empty">
                <h2>No venues yet</h2>
                <p>Add the first venue to start adding courts.</p>
            </div>
        <?php } else { ?>
            <ul class="row-list">
                <?php foreach ($venues as $venue) { ?>
                    <li class="row-item">
                        <img class="row-photo" src="images/<?php echo htmlspecialchars($venue['photo']); ?>" alt="" width="1400" height="900" loading="lazy">
                        <div class="row-main">
                            <h2><?php echo htmlspecialchars($venue['venue_name']); ?></h2>
                            <p><?php echo htmlspecialchars($venue['address'] . ', ' . $venue['city_name'] . ', ' . $venue['province']); ?></p>
                        </div>
                        <form method="post" action="admin-photo.php">
                            <input type="hidden" name="venue_id" value="<?php echo $venue['venue_id']; ?>">
                            <button class="btn" type="submit">Swap photo</button>
                        </form>
                        <form method="post" action="admin-venue-form.php">
                            <input type="hidden" name="venue_id" value="<?php echo $venue['venue_id']; ?>">
                            <button class="btn btn-line" type="submit">Update details</button>
                        </form>
                    </li>
                <?php } ?>
            </ul>
        <?php } ?>
    </div>
</section>

<?php require 'footer.php'; ?>
