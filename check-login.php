<?php

// SIGN IN REQUIRED
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = 'Please sign in first.';
    header('Location: login.php');
    exit;
}

?>
