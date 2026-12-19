
<?php

session_start();
include "../../db.php";

// Check provider login
if (!isset($_SESSION["id"]) || $_SESSION["accountType"] != "provider") {
    header("Location: ../../login.php");
    exit();
}

$provider_id = $_SESSION["id"];
$message = "";

// Get shop information
$sql = "SELECT * FROM shops WHERE user_id='$provider_id'";
$result = mysqli_query($conn, $sql);
$shop = mysqli_fetch_assoc($result);


// Save profile
if (isset($_POST["save"])) {

    $shop_name = mysqli_real_escape_string($conn, $_POST["shop_name"]);
    $address = mysqli_real_escape_string($conn, $_POST["address"]);
    $opening_time = $_POST["opening_time"];
    $closing_time = $_POST["closing_time"];
    $off_day = mysqli_real_escape_string($conn, $_POST["off_day"]);

    // Keep the existing banner if no new image is uploaded
    $banner = $shop["banner"];

    $upload_ok = true;

    // Check if a new banner was selected
    if ($_FILES["banner"]["error"] != 4) {

        if ($_FILES["banner"]["error"] == 0) {

            // Check image size (maximum 5 MB)
            if ($_FILES["banner"]["size"] > 5 * 1024 * 1024) {

                $message = "Image size must be less than 5 MB.";
                $upload_ok = false;

            } else {

                // Check actual image type
                $file_info = finfo_open(FILEINFO_MIME_TYPE);
                $file_type = finfo_file($file_info, $_FILES["banner"]["tmp_name"]);
                finfo_close($file_info);

                $extension = "";

                if ($file_type == "image/jpeg") {
                    $extension = "jpg";
                } elseif ($file_type == "image/png") {
                    $extension = "png";
                } elseif ($file_type == "image/webp") {
                    $extension = "webp";
                } else {
                    $message = "Only JPG, PNG and WEBP images are allowed.";
                    $upload_ok = false;
                }

                if ($upload_ok) {

                    // Create upload folder if it does not exist
                    $folder = "../../uploads/shop-banners/";

                    if (!is_dir($folder)) {
                        mkdir($folder, 0777, true);
                    }

                    // Create a unique image name
                    $file_name = uniqid("shop_", true) . "." . $extension;

                    $destination = $folder . $file_name;

                    if (move_uploaded_file($_FILES["banner"]["tmp_name"], $destination)) {

                        // Save relative file path in database
                        $banner = "uploads/shop-banners/" . $file_name;

                    } else {
                        $message = "Banner upload failed.";
                        $upload_ok = false;
                    }
                }
            }

        } else {
            $message = "There was a problem uploading the image.";
            $upload_ok = false;
        }
    }

    // Update database
    if ($upload_ok) {

        if ($shop_name != "" && $address != "" && $opening_time < $closing_time) {

            $banner = mysqli_real_escape_string($conn, $banner);

            $sql = "UPDATE shops SET
                    shop_name='$shop_name',
                    address='$address',
                    opening_time='$opening_time',
                    closing_time='$closing_time',
                    off_day='$off_day',
                    banner='$banner'
                    WHERE user_id='$provider_id'";

            if (mysqli_query($conn, $sql)) {

                $message = "Shop profile updated successfully!";

                // Get updated information
                $result = mysqli_query($conn, "SELECT * FROM shops WHERE user_id='$provider_id'");
                $shop = mysqli_fetch_assoc($result);

            } else {
                $message = "Unable to update shop profile.";
            }

        } else {
            $message = "Please enter valid information. Closing time must be later than opening time.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Shop profile - QueueLess</title>

    <link rel="stylesheet" href="../../css/style.css">
</head>

<body class="provider-page profile-page">

    <div class="layout">

        <!-- Sidebar -->
        <div class="sidebar">

            <span class="brand">QueueLess</span>

            <a href="provider-dashboard.php">Dashboard</a>
            <a href="provider-appointments.php">Appointments</a>
            <a href="provider-services.php">Services</a>
            <a href="provider-sales.php">Sales</a>
            <a href="provider-profile.php" class="active">Shop profile</a>

        </div>


        <!-- Main Content -->
        <div class="main">

            <!-- Topbar -->
            <div class="topbar">

                <h1>Shop profile</h1>

                <span>
                    <?php echo htmlspecialchars($shop["shop_name"]); ?> |
                    <a href="../../logout.php">Logout</a>
                </span>

            </div>


            <?php if ($shop) { ?>

            <!-- Shop Profile Form -->
            <form class="form-box"
                  style="margin-left:0"
                  method="POST"
                  enctype="multipart/form-data">

                <?php if ($message != "") { ?>
                    <p><?php echo htmlspecialchars($message); ?></p>
                <?php } ?>


                <!-- Shop Banner -->
                <label>Shop Banner</label>

                <?php if (!empty($shop["banner"])) { ?>

                    <img
                        src="../../<?php echo htmlspecialchars($shop["banner"]); ?>"
                        alt="Shop Banner"
                        style="width:100%; max-width:600px; height:200px; object-fit:cover; border-radius:10px; margin:10px 0;"
                    >

                <?php } else { ?>

                    <p>No banner uploaded yet.</p>

                <?php } ?>

                <input
                    type="file"
                    name="banner"
                    accept=".jpg,.jpeg,.png,.webp"
                >

                <small>Upload JPG, PNG or WEBP. Maximum size: 5 MB.</small>
				<br><br>


                <label>Shop name</label>

                <input
                    type="text"
                    name="shop_name"
                    value="<?php echo htmlspecialchars($shop["shop_name"]); ?>"
                    required
                >


                <label>Address</label>

                <input
                    type="text"
                    name="address"
                    value="<?php echo htmlspecialchars($shop["address"]); ?>"
                    required
                >


               <label>Opening time</label>
				<input type="time" name="opening_time"
				value="<?php echo substr($shop["opening_time"], 0, 5); ?>"
				step="60" required>

				<label>Closing time</label>
					<input type="time" name="closing_time"
					value="<?php echo substr($shop["closing_time"], 0, 5); ?>"
					step="60" required>


                <label>Off day</label>

                <select name="off_day">

                    <?php
                    $days = array(
                        "Sunday", "Monday", "Tuesday", "Wednesday",
                        "Thursday", "Friday", "Saturday"
                    );

                    foreach ($days as $day) {
                    ?>

                        <option value="<?php echo $day; ?>"
                            <?php if ($shop["off_day"] == $day) echo "selected"; ?>>
                            <?php echo $day; ?>
                        </option>

                    <?php } ?>

                </select>


                <!-- Shop Status Preview -->
                <p>
					Preview:
					<span class="badge approved">Open</span>
					<br>
					Business Hours:
					<?php echo date("g:i A", strtotime($shop["opening_time"])); ?>
					-
					<?php echo date("g:i A", strtotime($shop["closing_time"])); ?>
					<br>
					Off day: <?php echo htmlspecialchars($shop["off_day"]); ?>
				</p>


                <button class="btn" type="submit" name="save">
                    Save
                </button>

            </form>

            <?php } else { ?>

                <p>No shop profile found. Please contact the administrator.</p>

            <?php } ?>

        </div>

    </div>

</body>
</html>
