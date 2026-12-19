
	<?php

	session_start();

	include "../../db.php";

	// Check provider login
	if (!isset($_SESSION["id"]) || $_SESSION["accountType"] != "provider") {
		header("Location: ../../login.php");
		exit();
	}

	$provider_id = $_SESSION["id"];


	// Get shop information
	$sql = "SELECT id, shop_name FROM shops
			WHERE user_id = '$provider_id'";

	$result = mysqli_query($conn, $sql);
	$shop = mysqli_fetch_assoc($result);

	if (!$shop) {
		die("Shop not found.");
	}

	$shop_id = $shop["id"];
	$shop_name = $shop["shop_name"];


	// Default form values
	$service_name = "";
	$price = "";
	$duration = "";
	$edit_id = "";


// Add or Update Service
	if (isset($_POST["save"])) {

    $service_name = mysqli_real_escape_string($conn, trim($_POST["service_name"]));
    $price = $_POST["price"];
    $duration = $_POST["duration"];

    $edit_id = (int) $_POST["edit_id"];

    if ($service_name != "" && $price >= 0 && $duration > 0) {

        if ($edit_id > 0) {

            // Update existing service
            $sql = "UPDATE services
                    SET service_name = '$service_name',
                        price = '$price',
                        duration = '$duration'
                    WHERE id = '$edit_id'
                    AND shop_id = '$shop_id'
                    AND status = 'active'";

        } else {

            // Insert new service
            $sql = "INSERT INTO services
                    (shop_id, service_name, price, duration)
                    VALUES
                    ('$shop_id', '$service_name', '$price', '$duration')";

        }

        mysqli_query($conn, $sql);

        header("Location: provider-services.php");
        exit();

    } else {

        $message = "Please enter valid service information.";

    }
}


// Delete Service (Set inactive)
if (isset($_POST["delete"])) {

    $delete_id = (int) $_POST["service_id"];

    $sql = "UPDATE services
            SET status = 'inactive'
            WHERE id = '$delete_id'
            AND shop_id = '$shop_id'";

    mysqli_query($conn, $sql);

    header("Location: provider-services.php");
    exit();
}


// Get service information for editing
if (isset($_GET["edit"])) {

    $edit_id = (int) $_GET["edit"];

    $sql = "SELECT * FROM services
            WHERE id = '$edit_id'
            AND shop_id = '$shop_id'
            AND status = 'active'";

    $result = mysqli_query($conn, $sql);

    if (mysqli_num_rows($result) > 0) {

        $service = mysqli_fetch_assoc($result);

        $service_name = $service["service_name"];
        $price = $service["price"];
        $duration = $service["duration"];

    } else {

        $edit_id = "";

    }
}


// Get all active services
$sql = "SELECT * FROM services
        WHERE shop_id = '$shop_id'
        AND status = 'active'
        ORDER BY id DESC";

$services_result = mysqli_query($conn, $sql);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Services - QueueLess</title>

    <link rel="stylesheet" href="../../css/style.css">
</head>

<body class="provider-page services-page">

    <div class="layout">

        <!-- Sidebar -->
        <div class="sidebar">

            <span class="brand">QueueLess</span>

            <a href="provider-dashboard.php">Dashboard</a>
            <a href="provider-appointments.php">Appointments</a>
            <a href="provider-services.php" class="active">Services</a>
			<a href="workers.php">Workers</a>
            <a href="provider-sales.php">Sales</a>
            <a href="provider-profile.php">Shop profile</a>

        </div>


        <!-- Main Content -->
        <div class="main">

            <!-- Topbar -->
            <div class="topbar">

                <h1>Services</h1>

                <span>
                    <span style="color: darkblue;">
                        <?php echo htmlspecialchars($shop_name); ?>
                    </span>
                    |
                    <a href="../../login.php">Logout</a>
                </span>

            </div>


            <!-- Add Service Button -->
            <p>
                <a href="provider-services.php#service-form"
                   class="btn">
                    + Add service
                </a>
            </p>

            <br>


            <!-- Services Table -->
            <div class="table-wrap">

                <table>

                    <tr>
                        <th>Service</th>
                        <th>Price</th>
                        <th>Duration</th>
                        <th></th>
                    </tr>


                    <?php

                    if (mysqli_num_rows($services_result) > 0) {

                        while ($service = mysqli_fetch_assoc($services_result)) {

                    ?>

                    <tr>

                        <td>
                            <?php echo htmlspecialchars($service["service_name"]); ?>
                        </td>

                        <td>
                            <?php echo number_format($service["price"], 2); ?> BDT
                        </td>

                        <td>
                            <?php echo $service["duration"]; ?> min
                        </td>

                        <td>

                            <a href="provider-services.php?edit=<?php echo $service["id"]; ?>#service-form"
                               class="btn btn-small btn-outline">
                                Edit
                            </a>


                            <form method="POST" style="display:inline;"
                                  onsubmit="return confirm('Are you sure you want to delete this service?');">

                                <input type="hidden"
                                       name="service_id"
                                       value="<?php echo $service["id"]; ?>">

                                <button type="submit"
                                        name="delete"
                                        class="btn btn-small btn-danger">
                                    Delete
                                </button>

                            </form>

                        </td>

                    </tr>

                    <?php

                        }

                    } else {

                    ?>

                    <tr>
                        <td colspan="4">No services found. Add your first service.</td>
                    </tr>

                    <?php
                    }
                    ?>

                </table>

            </div>


            <!-- Add / Edit Service Form -->
            <form method="POST" class="card"
                  id="service-form"
                  style="max-width:360px; margin-top:24px">

                <h3>
                    <?php
                    if ($edit_id != "") {
                        echo "Edit service";
                    } else {
                        echo "Add service";
                    }
                    ?>
                </h3>


                <label>Name</label>

                <input type="text"
                       name="service_name"
                       value="<?php echo htmlspecialchars($service_name); ?>"
                       placeholder="Enter service name"
                       required>


                <label>Price (BDT)</label>

                <input type="number"
                       name="price"
                       value="<?php echo htmlspecialchars($price); ?>"
                       placeholder="Enter price"
                       min="0"
                       step="0.01"
                       required>


                <label>Duration (minutes)</label>

                <input type="number"
                       name="duration"
                       value="<?php echo htmlspecialchars($duration); ?>"
                       placeholder="Enter duration"
                       min="1"
                       required>


                <input type="hidden"
                       name="edit_id"
                       value="<?php echo $edit_id; ?>">


                <!-- Save Button -->
                <button class="btn" type="submit" name="save">
                    Save
                </button>

                <?php if ($edit_id != "") { ?>

                    <a href="provider-services.php"
                       style="margin-left:10px;">
                        Cancel
                    </a>

                <?php } ?>

                <?php if (isset($message)) { ?>

                    <p style="color:red;">
                        <?php echo $message; ?>
                    </p>

                <?php } ?>

            </form>

        </div>

    </div>

</body>

</html>
