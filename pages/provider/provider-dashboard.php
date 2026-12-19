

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
$sql = "SELECT id, shop_name FROM shops WHERE user_id = '$provider_id'";
$result = mysqli_query($conn, $sql);

$shop = mysqli_fetch_assoc($result);

$shop_id = $shop["id"];
$shop_name = $shop["shop_name"];


// Get today's date
$today = date("Y-m-d");


// Get today's appointment count
$sql = "SELECT COUNT(*) AS total
        FROM appointments
        WHERE shop_id = '$shop_id'
        AND appointment_date = '$today'
        AND status != 'cancelled'";

$result = mysqli_query($conn, $sql);
$data = mysqli_fetch_assoc($result);

$today_appointments = $data["total"];


// Get pending appointment count
$sql = "SELECT COUNT(*) AS total
        FROM appointments
        WHERE shop_id = '$shop_id'
        AND status = 'pending'";

$result = mysqli_query($conn, $sql);
$data = mysqli_fetch_assoc($result);

$pending_appointments = $data["total"];


// Get current week dates (Monday to Sunday)
$week_start = date("Y-m-d", strtotime("monday this week"));
$next_week = date("Y-m-d", strtotime("monday next week"));


// Get weekly sales from completed appointments
$sql = "SELECT SUM(total_amount) AS total
        FROM appointments
        WHERE shop_id = '$shop_id'
        AND status = 'completed'
        AND appointment_date >= '$week_start'
        AND appointment_date < '$next_week'";

$result = mysqli_query($conn, $sql);
$data = mysqli_fetch_assoc($result);

$weekly_sales = $data["total"];

if ($weekly_sales == NULL) {
    $weekly_sales = 0;
}


// Get current month dates
$month_start = date("Y-m-01");
$next_month = date("Y-m-01", strtotime("first day of next month"));


// Get monthly sales from completed appointments
$sql = "SELECT SUM(total_amount) AS total
        FROM appointments
        WHERE shop_id = '$shop_id'
        AND status = 'completed'
        AND appointment_date >= '$month_start'
        AND appointment_date < '$next_month'";

$result = mysqli_query($conn, $sql);
$data = mysqli_fetch_assoc($result);

$monthly_sales = $data["total"];

if ($monthly_sales == NULL) {
    $monthly_sales = 0;
}


// Get upcoming queue (today and future appointments)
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

        WHERE appointments.shop_id = '$shop_id'
        AND appointments.appointment_date >= '$today'
        AND appointments.status IN ('pending', 'approved')

        ORDER BY appointments.appointment_date ASC,
                 appointments.appointment_time ASC";

$queue_result = mysqli_query($conn, $sql);


// Get weekly sales for chart
$sql = "SELECT appointment_date AS sale_date,
               SUM(total_amount) AS daily_sales
        FROM appointments
        WHERE shop_id = '$shop_id'
        AND status = 'completed'
        AND appointment_date >= '$week_start'
        AND appointment_date < '$next_week'
        GROUP BY appointment_date";

$result = mysqli_query($conn, $sql);


// Store daily sales
$days = array(
    "Mon" => 0,
    "Tue" => 0,
    "Wed" => 0,
    "Thu" => 0,
    "Fri" => 0,
    "Sat" => 0,
    "Sun" => 0
);


// Weekday names
$day_names = array(
    1 => "Mon",
    2 => "Tue",
    3 => "Wed",
    4 => "Thu",
    5 => "Fri",
    6 => "Sat",
    7 => "Sun"
);


// Store sales for each day
while ($row = mysqli_fetch_assoc($result)) {

    $day_number = date("N", strtotime($row["sale_date"]));

    $day = $day_names[$day_number];

    $days[$day] = $row["daily_sales"];
}


// Find highest daily sale for chart
$max_sales = max($days);

?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard - Today - QueueLess</title>

    <link rel="stylesheet" href="../../css/style.css">
</head>

<body class="provider-dashboard-page">

    <div class="layout">

        <!-- Sidebar -->
        <div class="sidebar">

            <a href="provider-dashboard.php" class="brand">
				<span class="brand-icon">Q</span>
				QueueLess
			</a>

            <a href="provider-dashboard.php" class="active">Dashboard</a>
            <a href="provider-appointments.php">Appointments</a>
            <a href="provider-services.php">Services</a>
			<a href="workers.php">Workers</a>
            <a href="provider-sales.php">Sales</a>
            <a href="provider-profile.php">Shop profile</a>
			

        </div>


        <!-- Main Content -->
        <div class="main">

            <!-- Topbar -->
            <div class="topbar">

                <h1>Dashboard - Today</h1>

                <span>
                    <span style="color: darkblue;">
                        <?php echo htmlspecialchars($shop_name); ?>
                    </span>
                    |
                    <a href="../../logout.php">Logout</a>
                </span>

            </div>


            <!-- Dashboard Statistics -->
            <div class="stats">

                <div class="stat">
                    Today
                    <b><?php echo $today_appointments; ?> appts</b>
                </div>

                <div class="stat">
                    Pending
                    <b><?php echo $pending_appointments; ?> requests</b>
                </div>

                <div class="stat">
                    This week
                    <b><?php echo number_format($weekly_sales, 2); ?> BDT</b>
                </div>

                <div class="stat">
                    This month
                    <b><?php echo number_format($monthly_sales, 2); ?> BDT</b>
                </div>

            </div>


            <!-- Today's Queue -->
            <h2>Today's queue</h2>

            <div class="table-wrap">

                <table>

                    <tr>
                        <th>#</th>
						<th>Date</th>
                        <th>Customer</th>
                        <th>Service</th>
						<th>Worker</th>
                        <th>Time</th>
                        <th>Status</th>
                    </tr>

                    <?php

                    $i = 1;

                    if (mysqli_num_rows($queue_result) > 0) {

                        while ($appointment = mysqli_fetch_assoc($queue_result)) {

                    ?>

                    <tr>

                        <td><?php echo $i++; ?></td>
						<td>
							<?php echo date("d M Y", strtotime($appointment["appointment_date"])); ?>
						</td>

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
                            <?php echo date("h:i A", strtotime($appointment["appointment_time"])); ?>
                        </td>

                        <td>
                            <span class="badge <?php echo htmlspecialchars($appointment["status"]); ?>">
                                <?php echo ucfirst($appointment["status"]); ?>
                            </span>
                        </td>

                    </tr>

                    <?php

                        }

                    } else {

                    ?>

                    <tr>
                        <td colspan="7">No upcoming appointments.</td>
                    </tr>

                    <?php
                    }
                    ?>

                </table>

            </div>


            <!-- Weekly Sales Chart -->

<div class="chart-panel">

    <h2>Weekly sales (BDT)</h2>

    <div class="bars">

        <?php
        foreach ($days as $day => $sales) {

            $height = 0;

            if ($max_sales > 0) {
                $height = ($sales / $max_sales) * 100;
            }
        ?>

            <div class="bar-item">

                <div class="bar-value">
                    <?php echo number_format($sales, 0); ?> BDT
                </div>

                <div class="bar-area">
                    <div class="bar-fill"
                         style="height: <?php echo $height; ?>%;">
                    </div>
                </div>

                <div class="bar-day">
                    <?php echo $day; ?>
                </div>

            </div>

        <?php
        }
        ?>

    </div>

</div>

    </div>

</body>

</html>
