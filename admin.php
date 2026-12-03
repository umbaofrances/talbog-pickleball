<?php

require 'session.php';
require 'check-manager.php';
require 'connect.php';

// LOAD LATEST MESSAGES
$sql = "SELECT TOP 5 sender_name, sender_email, message_text, sent_at FROM ContactMessages ORDER BY sent_at DESC, message_id DESC";
$stmt = sqlsrv_query($connection, $sql);

if ($stmt === false) {
    error_log(print_r(sqlsrv_errors(), true));
    http_response_code(500);
    exit('Sorry, we could not load the messages. Please try again later.');
}

$messages = [];

while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $messages[] = $row;
}

$pageTitle = 'Manager desk';
require 'header.php';
?>

<!-- PAGE HEADING -->
<section class="page-head">
    <div class="kitchen-line"><span></span></div>
    <div class="container">
        <h1>Manager desk</h1>
        <p>Good to see you, <?php echo htmlspecialchars($_SESSION['first_name']); ?>. Keep the nets up and the rack moving.</p>
    </div>
</section>

<!-- DESK LINKS -->
<section class="band">
    <div class="container">
        <div class="desk-links">
            <a class="desk-link" href="admin-venues.php">
                <strong>Venues</strong>
                Add a venue, update its details and swap its photo
            </a>
            <a class="desk-link" href="admin-openplay.php">
                <strong>Games</strong>
                Schedule open play, see who is in and record scores
            </a>
            <a class="desk-link" href="admin-courts.php">
                <strong>Courts</strong>
                Add courts, set hourly rates and choose what each one is for
            </a>
            <a class="desk-link" href="admin-bookings.php">
                <strong>Bookings</strong>
                See every booked hour, mark it played or cancel it
            </a>
        </div>
    </div>
</section>

<!-- FRONT DESK MESSAGES -->
<section class="band band-fog">
    <div class="container">
        <div class="band-head">
            <h2>Front desk questions</h2>
            <p>The five newest messages from the contact form.</p>
        </div>

        <?php if (count($messages) === 0) { ?>
            <div class="empty">
                <h3>No questions yet</h3>
                <p>Messages from the contact form will show up here.</p>
            </div>
        <?php } ?>

        <ul>
            <?php foreach ($messages as $message) { ?>
                <li class="message-item">
                    <h3><?php echo htmlspecialchars($message['sender_name']); ?></h3>
                    <p class="hint"><?php echo htmlspecialchars($message['sender_email']); ?>, <?php echo $message['sent_at']->format('M j, Y g:i A'); ?></p>
                    <p><?php echo nl2br(htmlspecialchars($message['message_text'])); ?></p>
                </li>
            <?php } ?>
        </ul>
    </div>
</section>

<?php require 'footer.php'; ?>
