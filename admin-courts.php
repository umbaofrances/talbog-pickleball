<?php

require 'session.php';
require 'check-manager.php';
require 'connect.php';

// LOAD COURTS
$sql = "SELECT c.court_id, c.court_name, c.court_type, c.court_use, c.hourly_rate, v.venue_name,
        (SELECT COUNT(*) FROM Bookings b WHERE b.court_id = c.court_id AND b.booking_status = 'Confirmed' AND b.booking_date >= CAST(GETDATE() AS DATE)) AS upcoming_total
        FROM Courts c
        JOIN Venues v ON v.venue_id = c.venue_id
        ORDER BY v.venue_id, c.court_name";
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

$pageTitle = 'Courts desk';
require 'header.php';
?>

<!-- PAGE HEADING -->
<section class="page-head">
    <div class="kitchen-line"><span></span></div>
    <div class="container">
        <h1>Courts</h1>
        <p>Rental courts can be booked by players. Open play courts are kept for group games.</p>
        <a class="btn btn-ball" href="admin-court-form.php">Add a court</a>
    </div>
</section>

<!-- COURT TABLE -->
<section class="band">
    <div class="container">
        <?php if (count($courts) === 0) { ?>
            <div class="empty">
                <h2>No courts yet</h2>
                <p>Add the first court so players can book it.</p>
            </div>
        <?php } else { ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Court</th>
                        <th>Type</th>
                        <th>Used for</th>
                        <th>Hourly rate</th>
                        <th>Booked hours ahead</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($courts as $court) { ?>
                        <tr>
                            <td data-label="Court"><strong><?php echo htmlspecialchars($court['venue_name'] . ', ' . $court['court_name']); ?></strong></td>
                            <td data-label="Type"><?php echo $court['court_type']; ?></td>
                            <td data-label="Used for"><?php echo $court['court_use']; ?></td>
                            <td data-label="Hourly rate">₱<?php echo number_format($court['hourly_rate']); ?></td>
                            <td data-label="Booked ahead"><?php echo $court['upcoming_total']; ?></td>
                            <td data-label="Actions">
                                <div class="action-row">
                                    <form method="post" action="admin-court-form.php">
                                        <input type="hidden" name="court_id" value="<?php echo $court['court_id']; ?>">
                                        <button class="btn btn-small btn-line" type="submit">Update</button>
                                    </form>
                                    <form method="post" action="admin-bookings.php">
                                        <input type="hidden" name="court_filter" value="<?php echo $court['court_id']; ?>">
                                        <button class="btn btn-small btn-line" type="submit">Bookings</button>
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
