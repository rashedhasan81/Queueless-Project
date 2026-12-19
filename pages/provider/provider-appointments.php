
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


// Handle appointment actions
if (isset($_POST["action"]) && isset($_POST["appointment_id"])) {

    $appointment_id = (int) $_POST["appointment_id"];
    $action = $_POST["action"];

    if ($action == "approve") {

        $sql = "UPDATE appointments
                SET status = 'approved'
                WHERE id = '$appointment_id'
                AND shop_id = '$shop_id'
                AND status = 'pending'";

    } elseif ($action == "reject") {

        $sql = "UPDATE appointments
                SET status = 'cancelled'
                WHERE id = '$appointment_id'
                AND shop_id = '$shop_id'
                AND status = 'pending'";

    } elseif ($action == "completed") {

        $sql = "UPDATE appointments
                SET status = 'completed'
                WHERE id = '$appointment_id'
                AND shop_id = '$shop_id'
                AND status = 'approved'";

    } elseif ($action == "no_show") {

    $sql = "UPDATE appointments
            SET status = 'no_show'
            WHERE id = '$appointment_id'
            AND shop_id = '$shop_id'
            AND status = 'approved'
            AND (
                appointment_date < CURDATE()
                OR (
                    appointment_date = CURDATE()
                    AND appointment_time <= CURTIME()
                )
            )";

}

    if (isset($sql)) {
        mysqli_query($conn, $sql);
    }

    $current_status = isset($_GET["status"]) ? $_GET["status"] : "pending";

    header("Location: provider-appointments.php?status=" . $current_status);
    exit();
}


// Check selected tab
$status = "pending";

if (isset($_GET["status"])) {
    $status = $_GET["status"];
}

$allowed_status = array(
    "pending",
    "approved",
    "completed",
    "no_show",
    "cancelled",
    "all"
);

if (!in_array($status, $allowed_status)) {
    $status = "pending";
}


// Get appointments from database
$sql = "SELECT appointments.*,
		users.full_name,
		services.service_name,
		workers.worker_name
        FROM appointments

        JOIN users
        ON appointments.customer_id = users.id

        JOIN services
        ON appointments.service_id = services.id
		LEFT JOIN workers
		ON appointments.worker_id = workers.id

        WHERE appointments.shop_id = '$shop_id'";


// Filter appointments by status
if ($status != "all") {

    $sql .= " AND appointments.status = '$status'";

}


// Sort appointments
$sql .= " ORDER BY appointments.appointment_date DESC,
          appointments.appointment_time ASC";

$result = mysqli_query($conn, $sql);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Appointments - QueueLess</title>

    <link rel="stylesheet" href="../../css/style.css">
</head>

<body class="provider-appointments-page">

    <div class="layout">

        <!-- Sidebar -->
        <div class="sidebar">

            <a href="provider-dashboard.php" class="brand">
				<span class="brand-icon">Q</span>
				QueueLess
			</a>

            <a href="provider-dashboard.php">Dashboard</a>
            <a href="provider-appointments.php" class="active">Appointments</a>
            <a href="provider-services.php">Services</a>
            <a href="provider-sales.php">Sales</a>
            <a href="provider-profile.php">Shop profile</a>

        </div>


        <!-- Main Content -->
        <div class="main">

            <!-- Topbar -->
            <div class="topbar">

                <h1>Appointments</h1>

                <span>
                    <span style="color: darkblue;">
                        <?php echo htmlspecialchars($shop_name); ?>
                    </span>
                    |
                    <a href="../../logout.php">Logout</a>
                </span>

            </div>


            <!-- Appointment Tabs -->
            <div class="tabs">

    <a href="provider-appointments.php?status=pending"
       class="<?php if ($status == 'pending') echo 'active'; ?>">
        Pending
    </a>

    <a href="provider-appointments.php?status=approved"
       class="<?php if ($status == 'approved') echo 'active'; ?>">
        Approved
    </a>

    <a href="provider-appointments.php?status=completed"
       class="<?php if ($status == 'completed') echo 'active'; ?>">
        Completed
    </a>

    <a href="provider-appointments.php?status=no_show"
       class="<?php if ($status == 'no_show') echo 'active'; ?>">
        No-show
    </a>

    <a href="provider-appointments.php?status=cancelled"
       class="<?php if ($status == 'cancelled') echo 'active'; ?>">
        Cancelled
    </a>

    <a href="provider-appointments.php?status=all"
       class="<?php if ($status == 'all') echo 'active'; ?>">
        All
    </a>

</div>


            <!-- Appointment Table -->
            <div class="table-wrap">

                <table>

                    <tr>
                        <th>Customer</th>
						<th>Service</th>
						<th>Worker</th>
						<th>Date and time</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>


			<?php

			if (mysqli_num_rows($result) > 0) {

				while ($appointment = mysqli_fetch_assoc($result)) {

			?>

			<tr>

				<td>
					<?php echo htmlspecialchars($appointment["full_name"]); ?>
				</td>

				<td>
					<?php echo htmlspecialchars($appointment["service_name"]); ?>
				</td>
				
				<td>
				<?php
				if ($appointment["worker_name"] != NULL) {
					echo htmlspecialchars($appointment["worker_name"]);
				} else {
					echo "Not assigned";
				}
				?>
			</td>

				<td>
					<?php

					echo date(
						"D d M, h:i A",
						strtotime(
							$appointment["appointment_date"] . " " .
							$appointment["appointment_time"]
						)
					);

					?>
				</td>

				<td>

					<span class="badge <?php echo htmlspecialchars($appointment["status"]); ?>">

						<?php echo ucfirst($appointment["status"]); ?>

			</span>

             </td>

              <td>
		<?php if ($appointment["status"] == "pending") { ?>

           <form method="POST" style="display:inline;">

               <input type="hidden"
                      name="appointment_id"
                      value="<?php echo $appointment["id"]; ?>">

               <button type="submit"
                       name="action"
                       value="approve"
                       class="btn btn-small">
                   Approve
               </button>

               <button type="submit"
                       name="action"
                       value="reject"
                       class="btn btn-small btn-danger">
                   Reject
               </button>

              </form>

          <?php } elseif ($appointment["status"] == "approved") { ?>

              <form method="POST" style="display:inline;">

                  <input type="hidden"
                         name="appointment_id"
                         value="<?php echo $appointment["id"]; ?>">

                  <button type="submit"
                          name="action"
                          value="completed"
                          class="btn btn-small">
                      Completed
                  </button>

                 <button type="submit"
					name="action"
					value="no_show"
					class="btn btn-small btn-danger"
					onclick="return confirm('Are you sure this customer did not arrive?');">
					No-show
				</button>

                    </form>

                <?php } else { ?>

                                -
                <?php } ?>

             </td>

                    </tr>

                    <?php

                        }

                    } else {

                    ?>

                    <tr>
                        <td colspan="6">No appointments found.</td>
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
