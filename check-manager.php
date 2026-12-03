<?php

// SIGN IN REQUIRED
require 'check-login.php';

// FACILITY MANAGERS ONLY
if ($_SESSION['user_role'] !== 'Manager') {
    $_SESSION['error'] = 'That page is for facility managers only.';
    header('Location: profile.php');
    exit;
}

?>
