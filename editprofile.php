<?php

require 'session.php';
require 'check-player.php';
require 'connect.php';

$error = '';

// LOAD PLAYER
$sql = "SELECT first_name, last_name, email, mobile, skill_level FROM Users WHERE user_id = " . $_SESSION['user_id'];
$stmt = sqlsrv_query($connection, $sql);

if ($stmt === false) {
    error_log(print_r(sqlsrv_errors(), true));
    http_response_code(500);
    exit('Sorry, we could not load your details. Please try again later.');
}

$player = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

$firstName = $player['first_name'];
$lastName = $player['last_name'];
$email = $player['email'];
$mobile = (string) $player['mobile'];
$skillLevel = $player['skill_level'];

if (isset($_POST['save'])) {
    $firstName = trim($_POST['first_name']);
    $lastName = trim($_POST['last_name']);
    $mobile = trim($_POST['mobile']);
    $skillLevel = $_POST['skill_level'];

    // CHECK THE FORM
    if ($firstName === '' || $lastName === '') {
        $error = 'Please enter your first name and last name.';
    } elseif ($mobile !== '' && (!ctype_digit($mobile) || strlen($mobile) < 7)) {
        $error = 'Mobile number must be digits only, like 09171234567.';
    } elseif ($skillLevel !== 'Beginner' && $skillLevel !== 'Intermediate' && $skillLevel !== 'Advanced') {
        $error = 'Please choose your level.';
    }

    // SAVE DETAILS
    if ($error === '') {
        $safeFirstName = str_replace("'", "''", $firstName);
        $safeLastName = str_replace("'", "''", $lastName);
        $safeMobile = str_replace("'", "''", $mobile);

        $sql = "UPDATE Users
                SET first_name = N'" . $safeFirstName . "', last_name = N'" . $safeLastName . "', mobile = NULLIF('" . $safeMobile . "', ''), skill_level = '" . $skillLevel . "'
                WHERE user_id = " . $_SESSION['user_id'];
        $stmt = sqlsrv_query($connection, $sql);

        if ($stmt === false) {
            error_log(print_r(sqlsrv_errors(), true));
            http_response_code(500);
            exit('Sorry, we could not save your details. Please try again later.');
        }

        $_SESSION['first_name'] = $firstName;
        $_SESSION['success'] = 'Your details are saved.';
        header('Location: profile.php');
        exit;
    }
}

$pageTitle = 'Your details';
require 'header.php';
?>

<!-- DETAILS FORM -->
<section class="band">
    <div class="container narrow">
        <h1>Your details</h1>
        <p>You sign in with <?php echo htmlspecialchars($email); ?>.</p>

        <?php if ($error !== '') { ?>
            <div class="call call-fault" role="alert"><strong>Fault!</strong> <p><?php echo htmlspecialchars($error); ?></p></div>
        <?php } ?>

        <form method="post" action="editprofile.php">
            <div class="field-row">
                <div>
                    <label for="first_name">First name</label>
                    <input type="text" id="first_name" name="first_name" maxlength="50" autocomplete="given-name" required value="<?php echo htmlspecialchars($firstName); ?>">
                </div>
                <div>
                    <label for="last_name">Last name</label>
                    <input type="text" id="last_name" name="last_name" maxlength="50" autocomplete="family-name" required value="<?php echo htmlspecialchars($lastName); ?>">
                </div>
            </div>

            <div class="field-row">
                <div>
                    <label for="mobile">Mobile (optional)</label>
                    <input type="tel" id="mobile" name="mobile" maxlength="15" autocomplete="tel" value="<?php echo htmlspecialchars($mobile); ?>">
                </div>
                <div>
                    <label for="skill_level">Your level</label>
                    <select id="skill_level" name="skill_level">
                        <option <?php if ($skillLevel === 'Beginner') { echo 'selected'; } ?>>Beginner</option>
                        <option <?php if ($skillLevel === 'Intermediate') { echo 'selected'; } ?>>Intermediate</option>
                        <option <?php if ($skillLevel === 'Advanced') { echo 'selected'; } ?>>Advanced</option>
                    </select>
                </div>
            </div>

            <div class="button-row">
                <button class="btn" type="submit" name="save">Save my details</button>
                <a class="btn btn-line" href="profile.php">Back to my game</a>
            </div>
        </form>
    </div>
</section>

<?php require 'footer.php'; ?>
