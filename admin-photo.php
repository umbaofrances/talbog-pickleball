<?php

require 'session.php';
require 'check-manager.php';
require 'connect.php';

if (!isset($_POST['venue_id'])) {
    header('Location: admin-venues.php');
    exit;
}

$venueId = (int) $_POST['venue_id'];
$error = '';

// LOAD VENUE
$sql = "SELECT venue_name, photo FROM Venues WHERE venue_id = " . $venueId;
$stmt = sqlsrv_query($connection, $sql);

if ($stmt === false) {
    error_log(print_r(sqlsrv_errors(), true));
    http_response_code(500);
    exit('Sorry, we could not load the venue. Please try again later.');
}

$venue = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

if (!$venue) {
    $_SESSION['error'] = 'That venue was not found.';
    header('Location: admin-venues.php');
    exit;
}

if (isset($_POST['upload'])) {
    $photo = $_FILES['photo'];
    $extension = strtolower(pathinfo($photo['name'], PATHINFO_EXTENSION));

    // CHECK THE FILE
    if ($photo['error'] !== 0) {
        $error = 'Please choose a photo to upload.';
    } elseif ($photo['size'] > 5000000) {
        $error = 'The photo is too large. Use a file smaller than 5 MB.';
    } elseif ($extension !== 'jpg' && $extension !== 'jpeg' && $extension !== 'png' && $extension !== 'webp') {
        $error = 'Only JPG, PNG and WEBP photos can be uploaded.';
    } elseif (getimagesize($photo['tmp_name']) === false) {
        $error = 'That file is not a real photo. Please choose another one.';
    }

    if ($error === '') {

        // SAVE THE FILE IN THE IMAGES FOLDER
        $fileName = 'upload-venue-' . $venueId . '-' . time() . '.' . $extension;

        if (move_uploaded_file($photo['tmp_name'], 'images/' . $fileName)) {

            // SAVE THE FILE NAME
            $sql = "UPDATE Venues SET photo = '" . $fileName . "' WHERE venue_id = " . $venueId;
            $stmt = sqlsrv_query($connection, $sql);

            if ($stmt === false) {
                error_log(print_r(sqlsrv_errors(), true));
                http_response_code(500);
                exit('Sorry, we could not save the photo. Please try again later.');
            }

            $_SESSION['success'] = $venue['venue_name'] . ' has a new photo.';
            header('Location: admin-venues.php');
            exit;
        }

        $error = 'The photo could not be saved in the images folder. Please try again.';
    }
}

$pageTitle = 'Swap photo';
require 'header.php';
?>

<!-- PHOTO FORM -->
<section class="band">
    <div class="container narrow">
        <h1>Swap the photo</h1>
        <p><?php echo htmlspecialchars($venue['venue_name']); ?> uses this photo now. Photos are tinted on the site and show their real colors on hover.</p>

        <img src="images/<?php echo htmlspecialchars($venue['photo']); ?>" alt="Current photo of <?php echo htmlspecialchars($venue['venue_name']); ?>" width="1400" height="900">

        <?php if ($error !== '') { ?>
            <div class="call call-fault" role="alert"><strong>Fault!</strong> <p><?php echo htmlspecialchars($error); ?></p></div>
        <?php } ?>

        <form method="post" action="admin-photo.php" enctype="multipart/form-data">
            <input type="hidden" name="venue_id" value="<?php echo $venueId; ?>">

            <label for="photo">New photo</label>
            <input type="file" id="photo" name="photo" accept=".jpg,.jpeg,.png,.webp" required>
            <p class="hint">JPG, PNG or WEBP, smaller than 5 MB. Wide action photos look best.</p>

            <div class="button-row">
                <button class="btn" type="submit" name="upload">Upload photo</button>
                <a class="btn btn-line" href="admin-venues.php">Back to venues</a>
            </div>
        </form>
    </div>
</section>

<?php require 'footer.php'; ?>
