
<?php

session_start();
include "../../db.php";


// Block user
if (isset($_POST["block"])) {

    $id = (int) $_POST["user_id"];

    $sql = "UPDATE users
            SET status = 'blocked'
            WHERE id = '$id'";

    mysqli_query($conn, $sql);

    header("Location: admin-users.php");
    exit();
}

// Unblock user
if (isset($_POST["unblock"])) {

    $id = (int) $_POST["user_id"];
    $role = $_POST["user_role"];

    if ($role == "provider") {
        $new_status = "approved";
    } else {
        $new_status = "active";
    }

    $sql = "UPDATE users
            SET status = '$new_status'
            WHERE id = '$id'";

    mysqli_query($conn, $sql);

    header("Location: admin-users.php");
    exit();
}


// Get search value
$search = "";

if (isset($_GET["search"])) {
    $search = trim($_GET["search"]);
}

$search_value = mysqli_real_escape_string($conn, $search);

// Get users from database
$sql = "SELECT id, full_name, contact, account_type, status
        FROM users
        WHERE account_type != 'admin'
        AND (
            full_name LIKE '%$search_value%'
            OR contact LIKE '%$search_value%'
            OR account_type LIKE '%$search_value%'
        )
        ORDER BY id DESC";

$result = mysqli_query($conn, $sql);

?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users - QueueLess</title>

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
            <a href="admin-users.php" class="active">Users</a>
            <a href="admin-banners.php">Banners</a>
        </div>

        <!-- Main Content -->
        <div class="main">

            <!-- Topbar -->
            <div class="topbar">
                <h1>Users</h1>

                <span>
                    Admin |
                    <a href="../../login.php">Logout</a>
                </span>
            </div>

            <!-- Search Users -->
    <form method="GET" action="admin-users.php">
		<input type="text"
           name="search"
           placeholder="Search users..."
           value="<?php echo htmlspecialchars($search); ?>">
	</form>

            <!-- Users Table -->
            
<div class="table-wrap">

    <table>

        <tr>
            <th>Name</th>
            <th>Email / Phone</th>
            <th>Role</th>
            <th>Status</th>
            <th>Action</th>
        </tr>

        <?php if (mysqli_num_rows($result) > 0) { ?>

            <?php while ($user = mysqli_fetch_assoc($result)) { ?>

                <tr>

                    <td>
                        <?php echo htmlspecialchars($user["full_name"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($user["contact"]); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($user["account_type"]); ?>
                    </td>

        <td>

			<?php if ($user["status"] == "blocked") { ?>

				<span class="badge blocked">Blocked</span>

			<?php } elseif ($user["status"] == "pending") { ?>

				<span class="badge pending">Pending</span>

			<?php } elseif ($user["status"] == "rejected") { ?>

				<span class="badge blocked">Rejected</span>

			<?php } else { ?>

				<span class="badge approved">Active</span>

			<?php } ?>

		</td>

                   
<td>

    <form method="POST">

        <input type="hidden"
               name="user_id"
               value="<?php echo $user['id']; ?>">

        <input type="hidden"
               name="user_role"
               value="<?php echo $user['account_type']; ?>">

        <?php if ($user["status"] == "blocked") { ?>

            <button type="submit"
                    name="unblock"
                    class="btn btn-small">
                Unblock
            </button>

        <?php } else { ?>

            <button type="submit"
                    name="block"
                    class="btn btn-small btn-danger">
                Block
            </button>

        <?php } ?>

    </form>

</td>


                </tr>

            <?php } ?>

        <?php } else { ?>

            <tr>
                <td colspan="5" style="text-align:center;">
                    No users found.
                </td>
            </tr>

        <?php } ?>

    </table>

</div>


            </div>

        </div>

    </div>

</body>
</html>
