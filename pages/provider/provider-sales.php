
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
$sql = "SELECT id, shop_name
        FROM shops
        WHERE user_id = '$provider_id'";

$result = mysqli_query($conn, $sql);
$shop = mysqli_fetch_assoc($result);

if (!$shop) {
    die("Shop not found.");
}

$shop_id = $shop["id"];
$shop_name = $shop["shop_name"];

// Check selected tab
$period = "weekly";

if (isset($_GET["period"])) {
    $period = $_GET["period"];
}

if ($period != "weekly" && $period != "monthly") {
    $period = "weekly";
}

// Set date range
if ($period == "weekly") {

    $period_start = date("Y-m-d", strtotime("monday this week"));
    $period_end = date("Y-m-d", strtotime("monday next week"));

} else {

    $period_start = date("Y-m-01");
    $period_end = date("Y-m-01", strtotime("first day of next month"));

}

// Get completed appointment sales from database
$sql = "SELECT appointment_date,
               COUNT(*) AS completed_count,
               SUM(total_amount) AS daily_sales
        FROM appointments
        WHERE shop_id = '$shop_id'
        AND status = 'completed'
        AND appointment_date >= '$period_start'
        AND appointment_date < '$period_end'
        GROUP BY appointment_date
        ORDER BY appointment_date ASC";

$result = mysqli_query($conn, $sql);

// Store sales by date
$sales_by_date = array();

while ($row = mysqli_fetch_assoc($result)) {

    $sales_by_date[$row["appointment_date"]] = array(
        "count" => $row["completed_count"],
        "sales" => $row["daily_sales"]
    );

}

// Prepare chart and table data
$chart_data = array();

$total_appointments = 0;
$total_sales = 0;

if ($period == "weekly") {

    // Monday to Sunday
    for ($i = 0; $i < 7; $i++) {

        $date = date("Y-m-d", strtotime($period_start . " +$i days"));

        $count = 0;
        $sales = 0;

        if (isset($sales_by_date[$date])) {
            $count = $sales_by_date[$date]["count"];
            $sales = $sales_by_date[$date]["sales"];
        }

        $chart_data[] = array(
            "label" => date("D", strtotime($date)),
            "date" => $date,
            "count" => $count,
            "sales" => $sales
        );

        $total_appointments += $count;
        $total_sales += $sales;

    }

} else {

    // All days of the current month
    $days_in_month = date("t");

    for ($i = 1; $i <= $days_in_month; $i++) {

        $date = date("Y-m-", strtotime($period_start)) . sprintf("%02d", $i);

        $count = 0;
        $sales = 0;

        if (isset($sales_by_date[$date])) {
            $count = $sales_by_date[$date]["count"];
            $sales = $sales_by_date[$date]["sales"];
        }

        $chart_data[] = array(
            "label" => $i,
            "date" => $date,
            "count" => $count,
            "sales" => $sales
        );

        $total_appointments += $count;
        $total_sales += $sales;

    }

}

// Find highest sales for chart
$max_sales = 0;

foreach ($chart_data as $day) {

    if ($day["sales"] > $max_sales) {
        $max_sales = $day["sales"];
    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Sales - QueueLess</title>

    <link rel="stylesheet" href="../../css/style.css">
</head>

<body class="provider-page sales-page">

    <div class="layout">

        <!-- Sidebar -->
        <div class="sidebar">

            <span class="brand">QueueLess</span>

            <a href="provider-dashboard.php">Dashboard</a>
            <a href="provider-appointments.php">Appointments</a>
            <a href="provider-services.php">Services</a>
            <a href="workers.php">Workers</a>
            <a href="provider-sales.php" class="active">Sales</a>
            <a href="provider-profile.php">Shop profile</a>

        </div>

        <!-- Main Content -->
        <div class="main">

            <!-- Topbar -->
            <div class="topbar">

                <h1>Sales</h1>

                <span>
                    <?php echo htmlspecialchars($shop_name); ?>
                    |
                    <a href="../../login.php">Logout</a>
                </span>

            </div>

            <!-- Sales Tabs -->
            <div class="tabs">

                <a href="provider-sales.php?period=weekly"
                   class="<?php if ($period == 'weekly') echo 'active'; ?>">
                    Weekly
                </a>

                <a href="provider-sales.php?period=monthly"
                   class="<?php if ($period == 'monthly') echo 'active'; ?>">
                    Monthly
                </a>

            </div>

            <!-- Sales Summary -->
            <div class="stats">

                <div class="stat">
                    Completed appointments
                    <b><?php echo $total_appointments; ?></b>
                </div>

                <div class="stat">
                    Total sales
                    <b><?php echo number_format($total_sales, 2); ?> BDT</b>
                </div>

            </div>

            <!-- Sales Chart -->
            <h2>
                <?php
                if ($period == "weekly") {
                    echo "Weekly sales (BDT)";
                } else {
                    echo "Monthly sales (BDT)";
                }
                ?>
            </h2>

            <div class="bars">

                <?php foreach ($chart_data as $day) {

                    $height = 0;

                    if ($max_sales > 0) {
                        $height = ($day["sales"] / $max_sales) * 100;
                    }

                ?>

                    <div style="height: <?php echo $height; ?>%;">

                        <?php echo htmlspecialchars((string)$day["label"]); ?>

                        <br>

                        <?php echo number_format($day["sales"], 0); ?>

                    </div>

                <?php } ?>

            </div>

            <br>

            <!-- Sales Details Table -->
            <div class="table-wrap">

                <table>

                    <tr>
                        <th><?php echo ($period == "weekly") ? "Day" : "Date"; ?></th>
                        <th>Completed appointments</th>
                        <th>Sales</th>
                    </tr>

                    <?php foreach ($chart_data as $day) { ?>

                        <tr>

                            <td>
                                <?php
                                if ($period == "weekly") {
                                    echo htmlspecialchars($day["label"]);
                                } else {
                                    echo date("d M", strtotime($day["date"]));
                                }
                                ?>
                            </td>

                            <td>
                                <?php echo $day["count"]; ?>
                            </td>

                            <td>
                                <?php echo number_format($day["sales"], 2); ?> BDT
                            </td>

                        </tr>

                    <?php } ?>

                    <tr>
                        <th>Total</th>
                        <th><?php echo $total_appointments; ?></th>
                        <th><?php echo number_format($total_sales, 2); ?> BDT</th>
                    </tr>

                </table>

            </div>

        </div>

    </div>

</body>

</html>
