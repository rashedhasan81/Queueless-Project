<?php

session_start();

if (!isset($_SESSION["id"]) ||
    $_SESSION["accountType"] != "admin") {

    header("Location: ../../login.php");
    exit();

}


		include "../../db.php";

		// Total customers
		$sql1 = "SELECT COUNT(*) AS total FROM users
				 WHERE account_type = 'customer'";
		$result1 = mysqli_query($conn, $sql1);
		$row1 = mysqli_fetch_assoc($result1);
		$total_users = $row1["total"];

		// Total providers
		$sql2 = "SELECT COUNT(*) AS total FROM users
				 WHERE account_type = 'provider'";
		$result2 = mysqli_query($conn, $sql2);
		$row2 = mysqli_fetch_assoc($result2);
		$total_providers = $row2["total"];

		// Pending provider approvals
		$sql3 = "SELECT COUNT(*) AS total FROM users
				 WHERE account_type = 'provider'
				 AND status = 'pending'";
		$result3 = mysqli_query($conn, $sql3);
		$row3 = mysqli_fetch_assoc($result3);
		$pending_providers = $row3["total"];


?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard - QueueLess</title>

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

            <a href="admin-dashboard.php" class="active">Dashboard</a>
            <a href="admin-providers.php">Providers</a>
            <a href="admin-users.php">Users</a>
            <a href="admin-banners.php">Banners</a>

        </div>


        <!-- Main Content -->
        <div class="main">

            <!-- Topbar -->
            <div class="topbar">

                <h1>Dashboard</h1>

                <span>
                   <p>Hello, <?php echo htmlspecialchars($_SESSION["username"]); ?></p>
                    <a href="../../login.php">Logout</a>
                </span>

            </div>

            
		<!-- Dashboard Statistics -->
		<div class="stats">

			<div class="stat">
				Users
				<b><?php echo $total_users; ?></b>
			</div>

			<div class="stat">
				Providers
				<b><?php echo $total_providers; ?></b>
			</div>

			<div class="stat">
				Appointments
				<b>0</b>
			</div>

			<div class="stat">
				Pending approvals
				<b><?php echo $pending_providers; ?></b>
			</div>

		</div>


        </div>

    </div>

</body>

</html>
