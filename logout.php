<?php

require 'session.php';

// SIGN OUT
session_unset();
session_regenerate_id(true);

$_SESSION['success'] = 'You are signed out. See you on court.';
header('Location: index.php');
exit;

?>
