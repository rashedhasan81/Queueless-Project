
<?php
session_start();

include "../../db.php";

// Admin login check
if (!isset($_SESSION["id"]) || $_SESSION["accountType"] != "admin") {
    header("Location: ../../login.php");
    exit();
}

$message = "";

// Add Banner
if (isset($_POST["add_banner"])) {

    $title = trim($_POST["title"]);

    if ($title == "") {

        $message = "Please enter banner title.";

    } elseif (!isset($_FILES["image"]) || $_FILES["image"]["error"] != 0) {

        $message = "Please select an image.";

    } else {

        $image_info = getimagesize($_FILES["image"]["tmp_name"]);
        $file_size = $_FILES["image"]["size"];

        if ($image_info === false) {

            $message = "Please upload a valid image.";

        } elseif ($file_size > 5 * 1024 * 1024) {

            $message = "Image size must be maximum 5 MB.";

        } else {

            $allowed_types = array("image/jpeg", "image/png", "image/webp");

            if (!in_array($image_info["mime"], $allowed_types)) {

                $message = "Only JPG, PNG and WEBP images are allowed.";

            } else {

                $upload_folder = "../../uploads/banners/";

                if (!is_dir($upload_folder)) {
                    mkdir($upload_folder, 0777, true);
                }

                $extension = strtolower(pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION));

                $image_name = uniqid("banner_") . "." . $extension;

                $image_path = "uploads/banners/" . $image_name;

                if (move_uploaded_file($_FILES["image"]["tmp_name"], $upload_folder . $image_name)) {

                    $title = mysqli_real_escape_string($conn, $title);
                    $image_path = mysqli_real_escape_string($conn, $image_path);

                    $query = "INSERT INTO banners (title, image, status)
                              VALUES ('$title', '$image_path', 'active')";

                    if (mysqli_query($conn, $query)) {
                        header("Location: admin-banners.php");
                        exit();
                    } else {
                        $message = "Could not save banner.";
                    }

                } else {

                    $message = "Image upload failed.";

                }
            }
        }
    }
}


// Activate / Deactivate Banner
if (isset($_POST["change_status"])) {

    $banner_id = (int) $_POST["banner_id"];
    $new_status = $_POST["new_status"];

    if ($new_status == "active" || $new_status == "inactive") {

        $query = "UPDATE banners
                  SET status = '$new_status'
                  WHERE id = $banner_id";

        mysqli_query($conn, $query);

        header("Location: admin-banners.php");
        exit();
    }
}


// Get All Banners
$banner_query = "SELECT * FROM banners ORDER BY id DESC";
$banner_result = mysqli_query($conn, $banner_query);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Banners - QueueLess</title>

    <link rel="stylesheet" href="../../css/style.css">
</head>

<body class="provider-page admin-page">

    <div class="layout">

        <!-- Sidebar -->
        <div class="sidebar">

            <a href="admin-dashboard.php" class="brand">
				<span class="brand-icon">Q</span>
				QueueLess
			</a>

            <a href="admin-dashboard.php">Dashboard</a>
            <a href="admin-providers.php">Providers</a>
            <a href="admin-users.php">Users</a>
            <a href="admin-banners.php" class="active">Banners</a>

        </div>


        <!-- Main Content -->
        <div class="main">

            <!-- Topbar -->
            <div class="topbar">

                <h1>Banners</h1>

                <span>
                    Admin |
                    <a href="../../login.php">Logout</a>
                </span>

            </div>


            <!-- Add Banner Form -->
            <form class="card"
                  style="max-width:360px; margin-bottom:24px"
                  method="POST"
                  enctype="multipart/form-data">

                <h3>Add Banner</h3>

                <?php if ($message != "") { ?>
                    <p class="booking-message">
                        <?php echo htmlspecialchars($message); ?>
                    </p>
                <?php } ?>

                <label>Title</label>

                <input
                    type="text"
                    name="title"
                    placeholder="Enter banner title"
                    required
                >

                <label>Image</label>

                <input
                    type="file"
                    name="image"
                    accept=".jpg,.jpeg,.png,.webp"
                    required
                >

                <p class="muted">Maximum image size: 5 MB</p>

                <button class="btn" type="submit" name="add_banner">
                    Add Banner
                </button>

            </form>


            <!-- Banner List Table -->
            <div class="table-wrap">

                <table>

                    <tr>
                        <th>Image</th>
                        <th>Title</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>

                    <?php if (mysqli_num_rows($banner_result) > 0) { ?>

                    <?php while ($banner = mysqli_fetch_assoc($banner_result)) { ?>

                        <tr>

                          <td>
                            <img
                            src="../../<?php echo htmlspecialchars($banner["image"]); ?>"
                           alt="Banner"
                           style="width:100px; height:55px; object-fit:cover; border-radius:6px;"
                                    >
                         </td>

                           <td>
                                 <?php echo htmlspecialchars($banner["title"]); ?>
                          </td>

                          <td>

                             <?php if ($banner["status"] == "active") { ?>

                                <span class="badge approved">Active</span>

                              <?php } else { ?>

                                <span class="badge cancelled">Inactive</span>

                                 <?php } ?>

                             </td>

                              <td>

								<form method="POST">

                                    <input
                                     type="hidden"
                                     name="banner_id"
                                      value="<?php echo $banner["id"]; ?>"
                                       >

                          <?php if ($banner["status"] == "active") { ?>

                                <input
                                    type="hidden"
                                    name="new_status"
                                    value="inactive"
                                            >

                                     <button
                                      class="btn btn-small btn-danger"
                                      type="submit"
                                      name="change_status"
                                            >
                                                Deactivate
                                            </button>

                                        <?php } else { ?>

                                            <input
                                                type="hidden"
                                                name="new_status"
                                                value="active"
                                            >

                                            <button
                                                class="btn btn-small"
                                                type="submit"
                                                name="change_status"
                                            >
                                                Activate
                                            </button>

                                        <?php } ?>

                                    </form>

                                </td>

                            </tr>

                        <?php } ?>

                    <?php } else { ?>

                        <tr>
                            <td colspan="4" style="text-align:center;">
                                No banners found.
                            </td>
                        </tr>

                    <?php } ?>

                </table>

            </div>

        </div>

    </div>

</body>
</html>
