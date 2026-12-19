<?php
	
	session_start();

	if (!isset($_SESSION["id"]) ||
    $_SESSION["accountType"] != "admin") 
	{
		header("Location: ../../login.php");
		exit();
	}
	include "../../db.php";

	// Default status
	$status = "pending";

	// Check which tab is selected
	if (isset($_GET["status"])) {
    $status = $_GET["status"];
	}

	if ($status != "pending" &&
    $status != "approved" &&
    $status != "blocked") {

    $status = "pending";
	}
	
	
	// Approve or Reject provider
	if (isset($_POST["approve"])) {

		$id = (int) $_POST["provider_id"];

		$sql = "UPDATE users
            SET status = 'approved'
            WHERE id = '$id'";

    mysqli_query($conn, $sql);

    header("Location: admin-providers.php?status=pending");
    exit();
}

	if (isset($_POST["reject"])) {

		$id = (int) $_POST["provider_id"];

		$sql = "UPDATE users
            SET status = 'rejected'
            WHERE id = '$id'";

    mysqli_query($conn, $sql);

    header("Location: admin-providers.php?status=pending");
    exit();
}


	// Get providers from database
	$sql = "SELECT users.id, users.full_name, users.contact,
				   users.status, shops.shop_name, shops.category
			FROM users
			INNER JOIN shops ON users.id = shops.user_id
			WHERE users.account_type = 'provider'
			AND users.status = '$status'";

	$result = mysqli_query($conn, $sql);

?>



<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Provider approvals - QueueLess</title>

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
            <a href="admin-providers.php" class="active">Providers</a>
            <a href="admin-users.php">Users</a>
            <a href="admin-banners.php">Banners</a>
        </div>

        <!-- Main Content -->
        <div class="main">

            <!-- Topbar -->
            <div class="topbar">
                <h1>Provider approvals</h1>

                <span>
                    Admin |
                    <a href="../../login.php">Logout</a>
                </span>
            </div>

            <!-- Approval Tabs -->
        <div class="tabs">

			<a href="admin-providers.php?status=pending">Pending</a>
			<a href="admin-providers.php?status=approved">Approved</a>
			<a href="admin-providers.php?status=blocked">Blocked</a>

		</div>

            <!-- Providers Table -->
            
<div class="table-wrap">

    <table>

        <tr>
            <th>Shop</th>
            <th>Category</th>
            <th>Owner</th>
            <th>Contact</th>
            <th>Action</th>
        </tr>

        <?php

        if (mysqli_num_rows($result) > 0) {

            while ($provider = mysqli_fetch_assoc($result)) {

        ?>

        <tr>

            <td>
                <?php echo htmlspecialchars($provider["shop_name"]); ?>
            </td>

            <td>
                <?php echo htmlspecialchars($provider["category"]); ?>
            </td>

            <td>
                <?php echo htmlspecialchars($provider["full_name"]); ?>
            </td>

            <td>
                <?php echo htmlspecialchars($provider["contact"]); ?>
            </td>

            <td>

                <?php if ($status == "pending") { ?>

                    
	<form method="POST" style="display:inline;">

		<input type="hidden"
			   name="provider_id"
			   value="<?php echo $provider['id']; ?>">

		<button type="submit"
				name="approve"
				class="btn btn-small">
			Approve
		</button>

		<button type="submit"
				name="reject"
				class="btn btn-small btn-outline">
			Reject
		</button>

	</form>


     <?php } ?>

		<?php if ($status == "approved") { ?>

		<button class="btn btn-small btn-danger">Block</button>

		<?php } ?>

		<?php if ($status == "blocked") { ?>

           <button class="btn btn-small">Unblock</button>

         <?php } ?>

          </td>

        </tr>

        <?php

            }

        } else {

        ?>

        <tr>
            <td colspan="5" style="text-align:center;">
                No providers found.
            </td>
        </tr>

        <?php } ?>

    </table>

            </div>

            <!-- Approval Information -->
            <p class="muted">
                <br>
                Approve = shop appears in search.
                Reject = provider must re-apply.
                Block = account disabled.
            </p>

        </div>

    </div>

</body>
</html>
