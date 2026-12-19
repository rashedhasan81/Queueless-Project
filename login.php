
<?php

session_start();
include "db.php";

$message = "";
$contact = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $contact = trim($_POST["contact"]);
    $password = $_POST["password"];

    $stmt = $conn->prepare(
        "SELECT id, full_name, password, account_type, status
         FROM users
         WHERE contact = ?
         LIMIT 1"
    );

    $stmt->bind_param("s", $contact);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows == 1) {

        $user = $result->fetch_assoc();

        // Check password
        if (password_verify($password, $user["password"])) {

            // Check provider approval
            if ($user["account_type"] == "provider" &&
                $user["status"] != "approved") {

                $message = "Your account is waiting for admin approval.";

            } else {

                session_regenerate_id(true);

                $_SESSION["id"] = $user["id"];
                $_SESSION["username"] = $user["full_name"];
                $_SESSION["accountType"] = $user["account_type"];

                // Customer Login
                if ($user["account_type"] == "customer") {

                    if (isset($_SESSION["redirect_after_login"])) {

                        $redirect = $_SESSION["redirect_after_login"];
                        unset($_SESSION["redirect_after_login"]);

                        header("Location: " . $redirect);
                        exit();

                    } else {

                        header("Location: index.php");
                        exit();

                    }
                }

                // Provider Login
                elseif ($user["account_type"] == "provider") {

                    header("Location: pages/provider/provider-dashboard.php");
                    exit();

                }

                // Admin Login
                elseif ($user["account_type"] == "admin") {

                    header("Location: pages/admin/admin-dashboard.php");
                    exit();

                }
            }

        } else {

            $message = "Incorrect password!";

        }

    } else {

        $message = "Account not found! Please register first.";

    }

    $stmt->close();
}

?>





<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login - QueueLess</title>

    <link rel="stylesheet" href="css/style.css">
</head>

<body class="login-page">

    <!-- Navbar -->
    <div class="navbar">

        <a class="brand" href="index.php">QueueLess</a>

        <div>
            <a href="index.php">Home</a>
            <a href="pages/customer/shops.php">Shops</a>
            <a href="pages/customer/my-appointments.php">My Appointments</a>
            <a href="pages/customer/profile.php">Profile</a>
            <a href="login.php">Login</a>
            <a href="register.php">Register</a>
        </div>

    </div>


    <!-- Login Section -->
    <div class="container login-container">

        <form class="form-box login-card"
              action="login.php" method="POST">

            <div class="login-heading">

                <div class="login-symbol">Q</div>

                <h1>Login</h1>

                <p>Welcome back! Please login to continue.</p>

            </div>



            <label>Email or phone</label>

            <input type="text"
					name="contact"
					placeholder="Enter your email or phone"
					value="<?php echo htmlspecialchars($contact ?? ''); ?>"
					required>


            <label>Password</label>

		<div class="password-box">

		<input type="password"
           id="password"
           name="password"
           placeholder="Enter your password"
           required>

		<span onclick="togglePassword()" id="toggleText">
        Show
    </span>

		</div>
				   
			<?php if ($message != "") { ?>
			<p style="color:red; text-align:center; margin-top:5px;">
			<?php echo htmlspecialchars($message); ?>
			</p>

			<?php } ?>


            <!-- Login Button -->
            <button type="submit" class="btn">
                Login
            </button>


            <p class="register-link">

                No account?

                <a href="register.php">Register</a>

            </p>

        </form>

    </div>


    <!-- Footer -->
    <div class="footer">
        QueueLess - Skip the wait.
    </div>


	<script>

	function togglePassword() {

    var password = document.getElementById("password");
    var toggleText = document.getElementById("toggleText");

    if (password.type === "password") {

        password.type = "text";
        toggleText.innerHTML = "Hide";

    } else {

        password.type = "password";
        toggleText.innerHTML = "Show";

    }

}

</script>

</body>
</html>

