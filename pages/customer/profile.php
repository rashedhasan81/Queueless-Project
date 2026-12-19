
<?php
session_start();
include "../../db.php";

if (!isset($_SESSION["id"])) {
    header("Location: ../../login.php");
    exit();
}

$id = $_SESSION["id"];

// Get user information
$sql = "SELECT * FROM users WHERE id='$id'";
$result = mysqli_query($conn, $sql);
$user = mysqli_fetch_assoc($result);
$message = "";
// Save profile
if (isset($_POST["save"])) {

    $name = $_POST["name"];
    $phone = $_POST["phone"];
    $password = $_POST["password"];

    if ($password == "") {

        $sql = "UPDATE users SET full_name='$name',
                contact='$phone' WHERE id='$id'";

    } else {

        $sql = "UPDATE users SET full_name='$name',
                contact='$phone', password='$password'
                WHERE id='$id'";
    }

    if (mysqli_query($conn, $sql)) {

        $_SESSION["username"] = $name;

        $message = "Profile updated successfully!";

        $sql = "SELECT * FROM users WHERE id='$id'";
        $result = mysqli_query($conn, $sql);
        $user = mysqli_fetch_assoc($result);
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - QueueLess</title>
    <link rel="stylesheet" href="../../css/style.css">
	
	<style>
	.navbar a.active {
		border-bottom: 3px solid orange;
		padding-bottom: 8px;
	}

	.navbar a:hover {
		color: orange;
	}
	</style>

</head>

<body class="profile-page">

    <div class="navbar">
        <a class="brand" href="../../index.php">
			<span class="brand-icon">Q</span>
			QueueLess
		</a>

        <div>
            <a href="../../index.php">Home</a>
            <a href="shops.php">Shops</a>
            <a href="my-appointments.php">My Appointments</a>
            <a href="profile.php" class="active">Profile</a>

            Hello, <?php echo $_SESSION["username"]; ?>

            <a href="../../logout.php">Logout</a>
        </div>
    </div>

    <div class="container">

        <form class="form-box" method="POST">

            <h2>My Profile</h2>
			<span style="color:red;">
			<p><?php echo $message; ?></p>
			</span>

            <label>Full name</label>
            <input type="text" name="name"
                value="<?php echo $user['full_name']; ?>" required>

            <label>Phone</label>
            <input type="text" name="phone"
                value="<?php echo $user['contact']; ?>" required>

            <h3>Change Password</h3>

            <label>New password</label>
            <input type="password" name="password">

            <button class="btn" type="submit" name="save">
                Save Changes
            </button>

        </form>

    </div>

    <div class="footer">
        QueueLess - Skip the wait.
    </div>

</body>
</html>
