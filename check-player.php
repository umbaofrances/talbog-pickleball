<?php

// SIGN IN REQUIRED
require 'check-login.php';

// PLAYERS ONLY
if ($_SESSION['user_role'] !== 'Player') {
    $_SESSION['error'] = 'That page is for players only.';
    header('Location: admin.php');
    exit;
}

?>
