<?php

require 'session.php';
require 'connect.php';

$error = '';
$senderName = '';
$senderEmail = '';
$messageText = '';

if (isset($_POST['send'])) {
    $senderName = trim($_POST['sender_name']);
    $senderEmail = trim($_POST['sender_email']);
    $messageText = trim($_POST['message_text']);

    // CHECK THE FORM
    if ($senderName === '') {
        $error = 'Please enter your name.';
    } elseif (!filter_var($senderEmail, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($messageText === '') {
        $error = 'Please write your question.';
    }

    // SAVE MESSAGE
    if ($error === '') {
        $safeName = str_replace("'", "''", $senderName);
        $safeEmail = str_replace("'", "''", $senderEmail);
        $safeText = str_replace("'", "''", $messageText);

        $sql = "INSERT INTO ContactMessages (sender_name, sender_email, message_text)
                VALUES (N'" . $safeName . "', N'" . $safeEmail . "', N'" . $safeText . "')";
        $stmt = sqlsrv_query($connection, $sql);

        if ($stmt === false) {
            error_log(print_r(sqlsrv_errors(), true));
            http_response_code(500);
            exit('Sorry, we could not save your message. Please try again later.');
        }

        $_SESSION['success'] = 'Your question is at the front desk. A facility manager will read it.';
        header('Location: contact.php');
        exit;
    }
}

$pageTitle = 'Contact';
require 'header.php';
?>

<!-- CONTACT FORM -->
<section class="container form-page">
    <div>
        <h1>Ask the front desk</h1>
        <p>Courts, levels, group bookings or a lost paddle.</p>

        <?php if ($error !== '') { ?>
            <div class="call call-fault" role="alert"><strong>Fault!</strong> <p><?php echo htmlspecialchars($error); ?></p></div>
        <?php } ?>

        <form method="post" action="contact.php">
            <label for="sender_name">Your name</label>
            <input type="text" id="sender_name" name="sender_name" maxlength="100" autocomplete="name" required value="<?php echo htmlspecialchars($senderName); ?>">

            <label for="sender_email">Email address</label>
            <input type="email" id="sender_email" name="sender_email" maxlength="100" autocomplete="email" required value="<?php echo htmlspecialchars($senderEmail); ?>">

            <label for="message_text">Your question</label>
            <textarea id="message_text" name="message_text" rows="6" maxlength="1000" required><?php echo htmlspecialchars($messageText); ?></textarea>

            <button class="btn btn-wide" type="submit" name="send">Send to the desk</button>
        </form>
    </div>

    <div class="tint">
        <img src="images/footwork.jpg" alt="Player stepping back to the baseline with a paddle in hand" width="1000" height="1250">
    </div>
</section>

<?php require 'footer.php'; ?>
