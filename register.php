
	<?php
	include "db.php";

	$message = "";
	$full_name = "";
	$contact = "";
	$account_type = "customer";
	$shop_name = "";
	$category = "";
	$address = "";

	if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Get form values
    $full_name = trim($_POST["full_name"]);
    $contact = trim($_POST["contact"]);
    $password = $_POST["password"];
    $account_type = $_POST["accountType"];

    $shop_name = trim($_POST["shopName"] ?? "");
    $category = $_POST["category"] ?? "";
    $address = trim($_POST["address"] ?? "");

    // 1. Check empty fields
    if ($full_name == "" || $contact == "" || $password == "") {

        $message = "Please fill in all personal information.";

    }

    // 2. Check name length
    elseif (strlen($full_name) < 3) {

        $message = "Name must contain at least 3 characters.";

    }

    // 3. Check email or phone
    elseif (!filter_var($contact, FILTER_VALIDATE_EMAIL) &&
            !preg_match("/^[0-9]{10,15}$/", $contact)) {

        $message = "Enter a valid email or phone number.";

    }

    // 4. Check password
    elseif (strlen($password) < 6) {

        $message = "Password must be at least 6 characters.";

    }

    // 5. Check account type
    elseif (!in_array($account_type, ["customer", "provider"])) {

        $message = "Invalid account type.";

    }

    // 6. Check provider information
    elseif ($account_type == "provider" &&
        ($shop_name == "" ||
         !in_array($category, ["Barber", "Doctor", "Dentist"]) ||
         $address == "")) {

    $message = "Please fill in all shop information.";

}

    else {

        // Check duplicate email or phone
        $check = mysqli_query($conn,
            "SELECT * FROM users WHERE contact='$contact'");

        if (mysqli_num_rows($check) > 0) {

            $message = "Email or phone is already registered.";

        }

        else {

            // Hash password
            $password = password_hash($password, PASSWORD_DEFAULT);

            // Set account status
           if ($account_type == "provider") 
		   {
				$status = "pending";
			} 
			else {
				$status = "active";
			}

            // Insert user
            $sql = "INSERT INTO users
            (full_name, contact, password, account_type, status)
            VALUES
            ('$full_name', '$contact', '$password', '$account_type', '$status')";

            if (mysqli_query($conn, $sql)) {

                // Get user ID
                $user_id = mysqli_insert_id($conn);

                // Insert shop information
                if ($account_type == "provider") {

                    $shop = "INSERT INTO shops
                    (user_id, shop_name, category, address)
                    VALUES
                    ('$user_id', '$shop_name', '$category', '$address')";

                    if (mysqli_query($conn, $shop)) {

                        $message = "Registration successful! Wait for admin approval.";
						header("Locatin: login.php");
						exit();

                    } else {

                        $message = "Shop registration failed.";

                    }

                }

                else {

                    $message = "Customer account created successfully!";
					header("Location: login.php");

                }

            }

            else {

                $message = "Registration failed. Please try again.";

            }

        }

    }

}
?>


<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Register - QueueLess</title>

    <link rel="stylesheet" href="css/style.css">

</head>

<body class="register-page">

    <!-- Navigation Bar -->
    <div class="navbar">

        <a class="brand" href="index.php">
            <span class="brand-icon">Q</span>
            QueueLess
        </a>

        <div>
            <a href="index.php">Home</a>
            <a href="pages/customer/shops.php">Shops</a>
            <a href="pages/customer/my-appointments.php">My Appointments</a>
            <a href="pages/customer/profile.php">Profile</a>
            <a href="login.php">Login</a>
            <a href="register.php">Register</a>
        </div>

    </div>


    <!-- Registration Form -->
    <div class="container register-container">

        <form class="form-box register-box" action="register.php" method="POST">

            <h1>Create Account</h1>
			<?php if ($message != "") { ?>
			<p><?php echo htmlspecialchars($message); ?></p> <?php } ?>

            <p class="register-subtitle">
                Join QueueLess and enjoy hassle-free booking.
            </p>


            <!-- Account Type -->
            <label class="section-label">Choose Account Type</label>

            <div class="account-options">

                <label class="account-card selected" id="customerCard">

                    <input type="radio" name="accountType"
                       value="customer"
				<?php if ($account_type == "customer") echo "checked"; ?>>

                    <span class="account-icon">👤</span>

                    <span class="account-info">
                        <strong>Customer</strong>
                        <small>Book appointments</small>
                    </span>

                    <span class="radio-circle"></span>

                </label>


                <label class="account-card" id="providerCard">

                    <input type="radio" name="accountType"
                        value="provider"
				<?php if ($account_type == "provider") echo "checked"; ?>>

                    <span class="account-icon">🏪</span>

                    <span class="account-info">
                        <strong>Service Provider</strong>
                        <small>Manage your shop</small>
                    </span>

                    <span class="radio-circle"></span>

                </label>

            </div>


            <!-- Common Information -->
            
<div class="form-section">

    <h3>Personal Information</h3>

    <label>Full Name</label>
    <input type="text"
       name="full_name"
       placeholder="Enter your full name"
       minlength="3"
       maxlength="50"
       value="<?php echo htmlspecialchars($full_name); ?>"
       required>

    <label>Email or Phone</label>
    <input type="text"
       name="contact"
       placeholder="Enter your email or phone"
       maxlength="100"
       value="<?php echo htmlspecialchars($contact); ?>"
       required>

    <label>Password</label>
    <input type="password"
           name="password"
           placeholder="Create a password"
           minlength="6"
           required>

</div>



            <!-- Provider Information -->
            
<div class="provider-section" id="providerFields" hidden>

    <h3>Shop Information</h3>

    <label>Shop Name</label>
    <input type="text"
       name="shopName"
       placeholder="Enter your shop name"
       minlength="2"
       maxlength="100"
       value="<?php echo htmlspecialchars($shop_name); ?>"
       disabled>

    <label>Category</label>
    <select name="category" disabled>

    <option value="">Select Category</option>

    <option value="Barber"
        <?php if ($category == "Barber") echo "selected"; ?>>
        Barber
    </option>

    <option value="Doctor"
        <?php if ($category == "Doctor") echo "selected"; ?>>
        Doctor
    </option>

    <option value="Dentist"
        <?php if ($category == "Dentist") echo "selected"; ?>>
        Dentist
    </option>

	</select>

    <label>Shop Address</label>
    <input type="text"
       name="address"
       placeholder="Enter shop address"
       minlength="5"
       maxlength="200"
       value="<?php echo htmlspecialchars($address); ?>"
       disabled>

    <p class="provider-note">
        <strong>Note:</strong>
        Service providers must wait for admin approval.
    </p>

</div>



            <!-- Submit -->
            <button type="submit" class="register-submit">
                Create Account
            </button>


            <p class="login-text">
                Already have an account?
                <a href="login.php">Login</a>
            </p>

        </form>

    </div>


    <!-- Footer -->
    <div class="footer">
        QueueLess - Skip the wait.
    </div>


    <!-- Account Type Selection -->
    <script>

        const customerCard = document.getElementById("customerCard");
        const providerCard = document.getElementById("providerCard");

        const providerFields = document.getElementById("providerFields");

        const accountTypes = document.querySelectorAll(
            'input[name="accountType"]'
        );

        const providerInputs = providerFields.querySelectorAll(
            "input, select"
        );
		
		
		// Restore selected account card

		if (document.querySelector('input[name="accountType"]:checked').value === "provider") 
		{

		providerCard.classList.add("selected");
		customerCard.classList.remove("selected");

		} 
		else {

		customerCard.classList.add("selected");
		providerCard.classList.remove("selected");

}


        accountTypes.forEach(function (radio) {

            radio.addEventListener("change", function () {

                customerCard.classList.remove("selected");
                providerCard.classList.remove("selected");

                if (this.value === "provider") {

                    providerCard.classList.add("selected");

                    providerFields.hidden = false;

                    providerInputs.forEach(function (input) {
                        input.disabled = false;
                        input.required = true;
                    });

                }

                else {

                    customerCard.classList.add("selected");

                    providerFields.hidden = true;

                    providerInputs.forEach(function (input) {
                        input.disabled = true;
                        input.required = false;
                    });

                }

            });

        });
		
		// Restore provider fields after form submission

	if (document.querySelector('input[name="accountType"]:checked').value === "provider") {

    providerFields.hidden = false;

    providerInputs.forEach(function(input) {
        input.disabled = false;
        input.required = true;
    });

}

    </script>
	
	
	
</body>
</html>
