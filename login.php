<?php

require 'session.php';
require 'connect.php';

// ALREADY SIGNED IN
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$email = '';

// CHECK EMAIL AND PASSWORD
if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $safeEmail = str_replace("'", "''", $email);

    $sql = "SELECT user_id, first_name, password_hash, user_role FROM Users WHERE email = N'" . $safeEmail . "'";
    $stmt = sqlsrv_query($connection, $sql);

    if ($stmt === false) {
        error_log(print_r(sqlsrv_errors(), true));
        http_response_code(500);
        exit('Sorry, we could not sign you in. Please try again later.');
    }

    $user = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

    if ($user && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['first_name'] = $user['first_name'];
        $_SESSION['user_role'] = $user['user_role'];

        // SEND TO THE RIGHT PAGE
        if ($user['user_role'] === 'Manager') {
            header('Location: admin.php');
            exit;
        }

        if (isset($_SESSION['go_back'])) {
            $goBack = $_SESSION['go_back'];
            unset($_SESSION['go_back']);
            header('Location: ' . $goBack);
            exit;
        }

        header('Location: profile.php');
        exit;
    }

    $error = 'The email or password is not correct. Check both and try again.';
}

$pageTitle = 'Sign in';
require 'header.php';
?>

<!-- SIGN IN FORM -->
<section class="container form-page">
    <div>
        <h1>Sign in</h1>
        <p>Players and facility managers use the same door.</p>

        <?php if ($error !== '') { ?>
            <div class="call call-fault" role="alert"><strong>Fault!</strong> <p><?php echo htmlspecialchars($error); ?></p></div>
        <?php } ?>

        <form method="post" action="login.php">
            <label for="email">Email address</label>
            <input type="email" id="email" name="email" maxlength="100" autocomplete="email" required value="<?php echo htmlspecialchars($email); ?>">

            <label for="password">Password</label>
            <input type="password" id="password" name="password" autocomplete="current-password" required>

            <button class="btn btn-wide" type="submit" name="login">Sign in</button>
        </form>

        <p>New here? <a href="register.php">Create a player account</a></p>
    </div>

    <div class="tint">
        <img src="images/rally.jpg" alt="Player seen from behind, waiting for a high ball at the net" width="1000" height="1250">
    </div>
</section>

<?php require 'footer.php'; ?>
