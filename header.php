<?php $currentPage = basename($_SERVER['PHP_SELF']); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="description" content="Book a pickleball court, join open play and climb the leaderboard at Talbog venues in the Philippines.">
    <meta name="theme-color" content="#ffffff">
    <title><?php echo htmlspecialchars($pageTitle); ?> | Talbog Pickleball</title>
    <link rel="icon" href="images/ball.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Anybody:ital,wdth,wght@0,75..125,700..900;1,75..125,700..900&family=Onest:wght@400..700&display=swap">
    <link rel="stylesheet" href="style.css">
</head>
<body <?php if (isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'Manager') { echo 'class="manager"'; } ?>>

<a class="skip-link" href="#main">Skip to main content</a>

<!-- NAVIGATION -->
<header class="site-header">
    <div class="container header-row">
        <a class="logo" href="index.php" aria-label="Talbog home">talb<span class="logo-ball"></span>g</a>

        <nav class="site-nav" aria-label="Main">
            <?php if (isset($_SESSION['user_id']) && $_SESSION['user_role'] === 'Manager') { ?>

                <!-- MANAGER LINKS -->
                <a href="admin.php" <?php if ($currentPage === 'admin.php') { echo 'aria-current="page"'; } ?>><img src="images/icon-desk.svg" alt="" width="24" height="24">Desk</a>
                <a href="admin-venues.php" <?php if ($currentPage === 'admin-venues.php') { echo 'aria-current="page"'; } ?>><img src="images/icon-venue.svg" alt="" width="24" height="24">Venues</a>
                <a href="admin-courts.php" <?php if ($currentPage === 'admin-courts.php') { echo 'aria-current="page"'; } ?>><img src="images/icon-book.svg" alt="" width="24" height="24">Courts</a>
                <a href="admin-openplay.php" <?php if ($currentPage === 'admin-openplay.php') { echo 'aria-current="page"'; } ?>><img src="images/icon-play.svg" alt="" width="24" height="24">Games</a>
                <a href="admin-bookings.php" <?php if ($currentPage === 'admin-bookings.php') { echo 'aria-current="page"'; } ?>><img src="images/icon-calendar.svg" alt="" width="24" height="24">Bookings</a>

            <?php } else { ?>

                <!-- PLAYER LINKS -->
                <a href="openplay.php" <?php if ($currentPage === 'openplay.php') { echo 'aria-current="page"'; } ?>><img src="images/icon-play.svg" alt="" width="24" height="24">Open play</a>
                <a href="courts.php" <?php if ($currentPage === 'courts.php') { echo 'aria-current="page"'; } ?>><img src="images/icon-book.svg" alt="" width="24" height="24">Book a court</a>
                <a href="venues.php" <?php if ($currentPage === 'venues.php') { echo 'aria-current="page"'; } ?>><img src="images/icon-venue.svg" alt="" width="24" height="24">Venues</a>
                <a href="rankings.php" <?php if ($currentPage === 'rankings.php') { echo 'aria-current="page"'; } ?>><img src="images/icon-leaders.svg" alt="" width="24" height="24">Leaderboard</a>
                <a class="wide-only" href="contact.php" <?php if ($currentPage === 'contact.php') { echo 'aria-current="page"'; } ?>>Contact</a>

                <?php if (isset($_SESSION['user_id'])) { ?>
                    <a href="profile.php" <?php if ($currentPage === 'profile.php') { echo 'aria-current="page"'; } ?>><img src="images/icon-me.svg" alt="" width="24" height="24">My game</a>
                <?php } else { ?>
                    <a class="phone-only" href="login.php" <?php if ($currentPage === 'login.php') { echo 'aria-current="page"'; } ?>><img src="images/icon-me.svg" alt="" width="24" height="24">Sign in</a>
                <?php } ?>

            <?php } ?>
        </nav>

        <div class="header-side">
            <?php if (isset($_SESSION['user_id'])) { ?>
                <a class="btn btn-small btn-line" href="logout.php">Sign out</a>
            <?php } else { ?>
                <a class="wide-only" href="login.php">Sign in</a>
                <a class="btn btn-small" href="register.php">Join</a>
            <?php } ?>
        </div>
    </div>

    <!-- NET -->
    <div class="net"></div>
</header>

<?php require 'message.php'; ?>

<main id="main">
