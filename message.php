<!-- LINE CALLS -->
<?php if (isset($_SESSION['success'])) { ?>
    <div class="call call-in" role="status">
        <strong>In!</strong>
        <p><?php echo htmlspecialchars($_SESSION['success']); ?></p>
    </div>
    <?php unset($_SESSION['success']); ?>
<?php } ?>

<?php if (isset($_SESSION['error'])) { ?>
    <div class="call call-fault" role="alert">
        <strong>Fault!</strong>
        <p><?php echo htmlspecialchars($_SESSION['error']); ?></p>
    </div>
    <?php unset($_SESSION['error']); ?>
<?php } ?>
