
<?php

session_start();

if (!isset($_SESSION["id"])) {

    $_SESSION["redirect_after_login"] = $_SERVER["REQUEST_URI"];

    header("Location: ../../login.php");
    exit();
}

include "../../db.php";


// Get Shop ID
$shop_id = 0;

if (isset($_GET["id"])) {
    $shop_id = (int) $_GET["id"];
} elseif (isset($_GET["shop_id"])) {
    $shop_id = (int) $_GET["shop_id"];
}

if ($shop_id <= 0) {
    header("Location: shops.php");
    exit();
}


// Get Shop Information
$shop_query = "SELECT * FROM shops WHERE id = $shop_id";
$shop_result = mysqli_query($conn, $shop_query);

if (!$shop_result || mysqli_num_rows($shop_result) == 0) {
    die("Shop not found.");
}

$shop = mysqli_fetch_assoc($shop_result);


// Get Shop Services
$service_query = "
    SELECT * FROM services
    WHERE shop_id = $shop_id
    AND status = 'active'
    ORDER BY id DESC
";

$service_result = mysqli_query($conn, $service_query);


// Check Shop Open or Closed
$current_day = date("l");
$current_time = date("H:i:s");

if (
    $current_day == $shop["off_day"] ||
    $current_time < $shop["opening_time"] ||
    $current_time >= $shop["closing_time"]
) {
    $shop_status = "Closed";
} else {
    $shop_status = "Open";
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?php echo htmlspecialchars($shop["shop_name"]); ?> - QueueLess
    </title>

    <link rel="stylesheet" href="../../css/style.css">

</head>

<body class="shop-details-page">


    <!-- Navbar -->
    <div class="navbar">

       <a class="brand" href="../../index.php">
			<span class="brand-icon">Q</span>
			QueueLess
		</a>

        <div>

            <a href="../../index.php">Home</a>
            <a href="shops.php">Shops</a>
            <a href="my-appointments.php">My Appointments</a>
            <a href="profile.php">Profile</a>

            <span>
                Hello, <?php echo htmlspecialchars($_SESSION["username"]); ?>
            </span>

            <a href="../../logout.php">Logout</a>

        </div>

    </div>


    <!-- Main Container -->
    <div class="container">


        <!-- Shop Information -->
        <h2>
            <?php echo htmlspecialchars($shop["shop_name"]); ?>
        </h2>

        <p class="muted">

            <?php echo htmlspecialchars($shop["category"]); ?>

            |

            <span class="badge <?php echo ($shop_status == "Open") ? "approved" : ""; ?>">
                <?php echo $shop_status; ?>
            </span>

            |

            <?php echo date("g:i A", strtotime($shop["opening_time"])); ?>

            -

            <?php echo date("g:i A", strtotime($shop["closing_time"])); ?>

            |

            Off day:
            <?php echo htmlspecialchars($shop["off_day"]); ?>

            <br><br>

            Address:
            <?php echo htmlspecialchars($shop["address"]); ?>

        </p>


        <!-- Shop Banner -->
        <?php if (!empty($shop["banner"])) { ?>

            <img
                src="../../<?php echo htmlspecialchars($shop["banner"]); ?>"
                alt="Shop Banner"
                style="width:100%; max-width:700px; height:200px; object-fit:cover; border-radius:8px;"
            >

        <?php } ?>


        <!-- Services Section -->
        <h2>Services</h2>

        <div class="table-wrap">

            <table>

                <tr>
                    <th>Service</th>
                    <th>Duration</th>
                    <th>Price</th>
                </tr>


                <?php if ($service_result && mysqli_num_rows($service_result) > 0) { ?>

                    <?php while ($service = mysqli_fetch_assoc($service_result)) { ?>

                        <tr>

                            <td>
                                <?php echo htmlspecialchars($service["service_name"]); ?>
                            </td>

                            <td>
                                <?php echo $service["duration"]; ?> min
                            </td>

                            <td>
                                <?php echo number_format($service["price"], 2); ?> BDT
                            </td>

                        </tr>

                    <?php } ?>

                <?php } else { ?>

                    <tr>
                        <td colspan="3">
                            No services available.
                        </td>
                    </tr>

                <?php } ?>


            </table>

        </div>


        <!-- Book Appointment Button -->
        <p>
            <br>

            <a class="btn"
               href="book.php?shop_id=<?php echo $shop["id"]; ?>">

                Book appointment

            </a>

        </p>


    </div>


    <!-- Footer -->
    <div class="footer">

        QueueLess - Skip the wait.

    </div>


</body>

</html>
