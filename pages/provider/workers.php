
<?php

session_start();

include "../../db.php";


// Check provider login
if (!isset($_SESSION["id"]) || !isset($_SESSION["accountType"]) || $_SESSION["accountType"] != "provider") {
    header("Location: ../../login.php");
    exit();
}

$provider_id = (int) $_SESSION["id"];


// Get provider's shop
$sql = "SELECT id, shop_name FROM shops WHERE user_id = '$provider_id'";
$result = mysqli_query($conn, $sql);

$shop = mysqli_fetch_assoc($result);


// Check whether provider has a shop
if (!$shop) {
    die("Shop information not found.");
}

$shop_id = (int) $shop["id"];
$shop_name = $shop["shop_name"];


// Message
$message = "";
$message_type = "";



// ADD WORKER

if (isset($_POST["add_worker"])) {

    $worker_name = mysqli_real_escape_string($conn, trim($_POST["worker_name"]));
    $contact = mysqli_real_escape_string($conn, trim($_POST["contact"]));

    if ($worker_name == "") {

        $message = "Worker name is required.";
        $message_type = "error";

    } else {

        $sql = "INSERT INTO workers (shop_id, worker_name, contact, status)
                VALUES ('$shop_id', '$worker_name', '$contact', 'active')";

        if (mysqli_query($conn, $sql)) {

            $message = "Worker added successfully.";
            $message_type = "success";

        } else {

            $message = "Could not add worker.";
            $message_type = "error";
        }
    }
}



// UPDATE WORKER


if (isset($_POST["update_worker"])) {

    $worker_id = (int) $_POST["worker_id"];

    $worker_name = mysqli_real_escape_string($conn, trim($_POST["worker_name"]));
    $contact = mysqli_real_escape_string($conn, trim($_POST["contact"]));

    if ($worker_name == "") {

        $message = "Worker name is required.";
        $message_type = "error";

    } else {

        $sql = "UPDATE workers
                SET worker_name = '$worker_name',
                    contact = '$contact'
                WHERE id = '$worker_id'
                AND shop_id = '$shop_id'";

        if (mysqli_query($conn, $sql)) {

            $message = "Worker information updated successfully.";
            $message_type = "success";

        } else {

            $message = "Could not update worker.";
            $message_type = "error";
        }
    }
}


// ACTIVATE / DEACTIVATE WORKER


if (isset($_POST["change_status"])) {

    $worker_id = (int) $_POST["worker_id"];

    // Get current worker status
    $sql = "SELECT status FROM workers
            WHERE id = '$worker_id'
            AND shop_id = '$shop_id'";

    $result = mysqli_query($conn, $sql);
    $worker = mysqli_fetch_assoc($result);

    if ($worker) {

        if ($worker["status"] == "active") {
            $new_status = "inactive";
        } else {
            $new_status = "active";
        }

        $sql = "UPDATE workers
                SET status = '$new_status'
                WHERE id = '$worker_id'
                AND shop_id = '$shop_id'";

        if (mysqli_query($conn, $sql)) {

            $message = "Worker status changed successfully.";
            $message_type = "success";

        } else {

            $message = "Could not change worker status.";
            $message_type = "error";
        }
    }
}



// GET WORKER INFORMATION FOR EDITING


$edit_worker = NULL;

if (isset($_GET["edit"])) {

    $edit_id = (int) $_GET["edit"];

    $sql = "SELECT * FROM workers
            WHERE id = '$edit_id'
            AND shop_id = '$shop_id'";

    $result = mysqli_query($conn, $sql);

    $edit_worker = mysqli_fetch_assoc($result);
}



// GET ALL WORKERS


$sql = "SELECT * FROM workers
        WHERE shop_id = '$shop_id'
        ORDER BY id DESC";

$workers_result = mysqli_query($conn, $sql);


// Count active workers
$sql = "SELECT COUNT(*) AS total
        FROM workers
        WHERE shop_id = '$shop_id'
        AND status = 'active'";

$result = mysqli_query($conn, $sql);
$data = mysqli_fetch_assoc($result);

$active_workers = $data["total"];


// Count inactive workers
$sql = "SELECT COUNT(*) AS total
        FROM workers
        WHERE shop_id = '$shop_id'
        AND status = 'inactive'";

$result = mysqli_query($conn, $sql);
$data = mysqli_fetch_assoc($result);

$inactive_workers = $data["total"];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Workers - QueueLess</title>

    <link rel="stylesheet" href="../../css/style.css">

</head>

<body class="provider-page workers-page">

    <div class="layout">

        <!-- Sidebar -->
        <div class="sidebar">

            <a href="provider-dashboard.php" class="brand">
				<span class="brand-icon">Q</span>
				QueueLess
			</a>

            <a href="provider-dashboard.php">Dashboard</a>

            <a href="provider-appointments.php">Appointments</a>

            <a href="provider-services.php">Services</a>

            <a href="workers.php" class="active">Workers</a>

            <a href="provider-sales.php">Sales</a>

            <a href="provider-profile.php">Shop profile</a>

        </div>


        <!-- Main Content -->
        <div class="main">

            <!-- Topbar -->
            <div class="topbar">

                <h1>Manage Workers</h1>

                <span>

                    <span style="color: darkblue;">
                        <?php echo htmlspecialchars($shop_name); ?>
                    </span>

                    |

                    <a href="../../login.php">Logout</a>

                </span>

            </div>


            <!-- Message -->
            <?php if ($message != "") { ?>

                <div style="
                    padding: 12px;
                    margin-bottom: 16px;
                    border-radius: 6px;
                    background: <?php echo ($message_type == 'success') ? '#DCFCE7' : '#FEE2E2'; ?>;
                    color: <?php echo ($message_type == 'success') ? '#166534' : '#991B1B'; ?>;
                ">

                    <?php echo htmlspecialchars($message); ?>

                </div>

            <?php } ?>


            <!-- Worker Statistics -->
            <div class="stats">

                <div class="stat">

                    Active Workers

                    <b><?php echo $active_workers; ?></b>

                </div>


                <div class="stat">

                    Inactive Workers

                    <b><?php echo $inactive_workers; ?></b>

                </div>

            </div>


            <!-- Add / Edit Worker Form -->
            <h2>
                <?php echo ($edit_worker) ? "Edit Worker" : "Add New Worker"; ?>
            </h2>


            <div class="card" style="max-width: 500px;">

                <form method="POST" action="workers.php">

                    <?php if ($edit_worker) { ?>

                        <input type="hidden"
                               name="worker_id"
                               value="<?php echo $edit_worker["id"]; ?>">

                    <?php } ?>


                    <label>Worker Name</label>

                    <input
                        type="text"
                        name="worker_name"
                        placeholder="Enter worker name"
                        value="<?php echo ($edit_worker) ? htmlspecialchars($edit_worker["worker_name"]) : ""; ?>"
                        required
                    >


                    <label>Contact Number</label>

                    <input
                        type="text"
                        name="contact"
                        placeholder="Enter contact number"
                        value="<?php echo ($edit_worker) ? htmlspecialchars($edit_worker["contact"] ?? "") : ""; ?>"
                    >


                    <?php if ($edit_worker) { ?>

                        <button type="submit" name="update_worker" class="btn">
                            Update Worker
                        </button>

                        <a href="workers.php" class="btn btn-outline">
                            Cancel
                        </a>

                    <?php } else { ?>

                        <button type="submit" name="add_worker" class="btn">
                            Add Worker
                        </button>

                    <?php } ?>

                </form>

            </div>


            <!-- Worker List -->
            <h2>Worker List</h2>


            <div class="table-wrap">

                <table>

                    <tr>

                        <th>#</th>

                        <th>Worker Name</th>

                        <th>Contact</th>

                        <th>Status</th>

                        <th>Actions</th>

                    </tr>


                    <?php

                    $i = 1;

                    if (mysqli_num_rows($workers_result) > 0) {

                        while ($worker = mysqli_fetch_assoc($workers_result)) {

                    ?>

                    <tr>

                        <td>
                            <?php echo $i++; ?>
                        </td>


                        <td>
                            <?php echo htmlspecialchars($worker["worker_name"]); ?>
                        </td>


                        <td>
                            <?php
                            if ($worker["contact"] != "") {
                                echo htmlspecialchars($worker["contact"]);
                            } else {
                                echo "Not provided";
                            }
                            ?>
                        </td>


                        <td>

                            <?php if ($worker["status"] == "active") { ?>

                                <span class="badge approved">
                                    Active
                                </span>

                            <?php } else { ?>

                                <span class="badge blocked">
                                    Inactive
                                </span>

                            <?php } ?>

                        </td>


                        <td>

                            <!-- Edit Button -->
                            <a
                                href="workers.php?edit=<?php echo $worker["id"]; ?>"
                                class="btn btn-small"
                            >
                                Edit
                            </a>


                            <!-- Activate / Deactivate Button -->
                            <form method="POST"
                                  action="workers.php"
                                  style="display: inline;">

                                <input
                                    type="hidden"
                                    name="worker_id"
                                    value="<?php echo $worker["id"]; ?>"
                                >


                                <?php if ($worker["status"] == "active") { ?>

                                    <button
                                        type="submit"
                                        name="change_status"
                                        class="btn btn-small btn-danger"
                                        onclick="return confirm('Are you sure you want to deactivate this worker?');"
                                    >
                                        Deactivate
                                    </button>

                                <?php } else { ?>

                                    <button
                                        type="submit"
                                        name="change_status"
                                        class="btn btn-small btn-outline"
                                    >
                                        Activate
                                    </button>

                                <?php } ?>

                            </form>

                        </td>

                    </tr>


                    <?php

                        }

                    } else {

                    ?>

                    <tr>

                        <td colspan="5">
                            No workers added yet.
                        </td>

                    </tr>

                    <?php
                    }
                    ?>

                </table>

            </div>

        </div>

    </div>

</body>

</html>
