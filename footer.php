</main>

<!-- FOOTER -->
<footer class="site-footer">
    <div class="container footer-row">
        <p class="footer-logo">talb<span class="logo-ball"></span>g</p>

        <nav class="footer-links" aria-label="Footer">
            <a href="openplay.php">Open play</a>
            <a href="courts.php">Book a court</a>
            <a href="venues.php">Venues</a>
            <a href="rankings.php">Leaderboard</a>
            <a href="contact.php">Contact</a>
            <a href="admin-venue-form.php">List your venue</a>
            <?php if (isset($_SESSION['user_id'])) { ?>
                <a href="logout.php">Sign out</a>
            <?php } else { ?>
                <a href="login.php">Sign in</a>
            <?php } ?>
        </nav>
    </div>

    <!-- CREDIT LINE -->
    <div class="container">
        <p class="credit">© 2026 Frances Nicole Umbao. All rights reserved.</p>
    </div>
</footer>

</body>
</html>
