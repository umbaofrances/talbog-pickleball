<?php

require 'session.php';
require 'connect.php';

// ALREADY SIGNED IN
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$firstName = '';
$lastName = '';
$email = '';
$mobile = '';
$skillLevel = 'Beginner';

if (isset($_POST['register'])) {
    $firstName = trim($_POST['first_name']);
    $lastName = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $mobile = trim($_POST['mobile']);
    $skillLevel = $_POST['skill_level'];
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirm_password'];

    // CHECK THE FORM
    if ($firstName === '' || $lastName === '') {
        $error = 'Please enter your first name and last name.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($mobile !== '' && (!ctype_digit($mobile) || strlen($mobile) < 7)) {
        $error = 'Mobile number must be digits only, like 09171234567.';
    } elseif ($skillLevel !== 'Beginner' && $skillLevel !== 'Intermediate' && $skillLevel !== 'Advanced') {
        $error = 'Please choose your level.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must have at least 8 characters.';
    } elseif ($password !== $confirmPassword) {
        $error = 'The two passwords do not match.';
    }

    // CLEAN THE TEXT
    $safeFirstName = str_replace("'", "''", $firstName);
    $safeLastName = str_replace("'", "''", $lastName);
    $safeEmail = str_replace("'", "''", $email);
    $safeMobile = str_replace("'", "''", $mobile);

    // CHECK IF EMAIL IS TAKEN
    if ($error === '') {
        $sql = "SELECT user_id FROM Users WHERE email = N'" . $safeEmail . "'";
        $stmt = sqlsrv_query($connection, $sql);

        if ($stmt === false) {
            error_log(print_r(sqlsrv_errors(), true));
            http_response_code(500);
            exit('Sorry, we could not check your email. Please try again later.');
        }

        if (sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $error = 'That email already has an account. Sign in or use another email.';
        }
    }

    // SAVE PLAYER
    if ($error === '') {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $sql = "INSERT INTO Users (first_name, last_name, email, mobile, password_hash, skill_level)
                VALUES (N'" . $safeFirstName . "', N'" . $safeLastName . "', N'" . $safeEmail . "', NULLIF('" . $safeMobile . "', ''), '" . $passwordHash . "', '" . $skillLevel . "')";
        $stmt = sqlsrv_query($connection, $sql);

        if ($stmt === false) {
            error_log(print_r(sqlsrv_errors(), true));
            http_response_code(500);
            exit('Sorry, we could not create your account. Please try again later.');
        }

        $_SESSION['success'] = 'Your account is ready. Sign in and take your first serve.';
        header('Location: login.php');
        exit;
    }
}

$pageTitle = 'Create a player account';
require 'header.php';
?>

<!-- REGISTER FORM -->
<section class="container form-page">
    <div>
        <h1>Join the rotation</h1>
        <p>One player account works at every Talbog venue.</p>

        <?php if ($error !== '') { ?>
            <div class="call call-fault" role="alert"><strong>Fault!</strong> <p><?php echo htmlspecialchars($error); ?></p></div>
        <?php } ?>

        <form method="post" action="register.php">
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

            <label for="email">Email address</label>
            <input type="email" id="email" name="email" maxlength="100" autocomplete="email" required value="<?php echo htmlspecialchars($email); ?>">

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

            <div class="field-row">
                <div>
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" minlength="8" autocomplete="new-password" required>
                </div>
                <div>
                    <label for="confirm_password">Repeat password</label>
                    <input type="password" id="confirm_password" name="confirm_password" minlength="8" autocomplete="new-password" required>
                </div>
            </div>
            <p class="hint">Use at least 8 characters.</p>

            <button class="btn btn-wide" type="submit" name="register">Create my account</button>
        </form>

        <p>Already in the rotation? <a href="login.php">Sign in</a></p>
    </div>

    <div class="tint">
        <img src="images/smash.jpg" alt="Player jumping for an overhead smash beside the net" width="1000" height="1250">
    </div>
</section>

<?php require 'footer.php'; ?>
