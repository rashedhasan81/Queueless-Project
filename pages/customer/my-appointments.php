<?php

session_start();

include "../../db.php";


// Check Customer Login
if (!isset($_SESSION["id"])) {

    header("Location: ../../login.php");
    exit();

}

$customer_id = (int) $_SESSION["id"];

$message = "";


// Cancel Appointment
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["cancel"])) {

    $appointment_id = (int) $_POST["appointment_id"];

    $cancel_query = "
        UPDATE appointments
        SET status = 'cancelled'
        WHERE id = $appointment_id
        AND customer_id = $customer_id
        AND status IN ('pending', 'approved')
        AND (
            appointment_date > CURDATE()
            OR (
                appointment_date = CURDATE()
                AND appointment_time > CURTIME()
            )
        )
    ";

    if (mysqli_query($conn, $cancel_query)) {

        if (mysqli_affected_rows($conn) > 0) {

            $message = "Appointment cancelled successfully.";

        } else {

            $message = "This appointment cannot be cancelled.";

        }

    } else {

        $message = "Something went wrong. Please try again.";

    }

}


// Get Upcoming Appointments
$upcoming_query = "
    SELECT
        appointments.*,
        COALESCE(NULLIF(appointments.token_number, 0), appointments.id) AS display_token,
        shops.shop_name,
        services.service_name,
        workers.worker_name

    FROM appointments

    JOIN shops
    ON appointments.shop_id = shops.id

    JOIN services
    ON appointments.service_id = services.id

    LEFT JOIN workers
    ON appointments.worker_id = workers.id

    WHERE appointments.customer_id = $customer_id

    AND appointments.status IN ('pending', 'approved')

    AND (
        appointments.appointment_date > CURDATE()
        OR (
            appointments.appointment_date = CURDATE()
            AND appointments.appointment_time >= CURTIME()
        )
    )

    ORDER BY appointments.appointment_date ASC,
             appointments.appointment_time ASC
";

$upcoming_result = mysqli_query($conn, $upcoming_query);


// Get Past Appointments
$past_query = "
    SELECT
        appointments.*,
        COALESCE(NULLIF(appointments.token_number, 0), appointments.id) AS display_token,
        shops.shop_name,
        services.service_name,
        workers.worker_name

    FROM appointments

    JOIN shops
    ON appointments.shop_id = shops.id

    JOIN services
    ON appointments.service_id = services.id

    LEFT JOIN workers
    ON appointments.worker_id = workers.id

    WHERE appointments.customer_id = $customer_id

    AND NOT (
        appointments.status IN ('pending', 'approved')
        AND (
            appointments.appointment_date > CURDATE()
            OR (
                appointments.appointment_date = CURDATE()
                AND appointments.appointment_time >= CURTIME()
            )
        )
    )

    ORDER BY appointments.appointment_date DESC,
             appointments.appointment_time DESC
";

$past_result = mysqli_query($conn, $past_query);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Appointments - QueueLess</title>
	
	<link rel="stylesheet" href="../../css/style.css">

    <style>

        .navbar a.active {
            border-bottom: 3px solid orange;
            padding-bottom: 8px;
        }

        .navbar a:hover {
            color: orange;
        }

        .appointment-message {
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 6px;
            background: #d1fae5;
            color: #065f46;
        }

    </style>

</head>

<body class="appointments-page">


    <!-- Navbar -->
    <div class="navbar">

        <a class="brand" href="../../index.php">
			<span class="brand-icon">Q</span>
			QueueLess
		</a>

        <div>

            <a href="../../index.php">Home</a>

            <a href="shops.php">Shops</a>

            <a href="my-appointments.php" class="active">
                My Appointments
            </a>

            <a href="profile.php">Profile</a>

            <?php if (isset($_SESSION["id"])) { ?>

                <span>
                    Hello, <?php echo htmlspecialchars($_SESSION["username"]); ?>
                </span>

                <a href="../../logout.php">Logout</a>

            <?php } else { ?>

                <a href="../../login.php">Login</a>

                <a href="../../register.php">Register</a>

            <?php } ?>

        </div>

    </div>


    <!-- Main Container -->
    <div class="container">


        <h1>My Appointments</h1>


        <!-- Message -->
        <?php if ($message != "") { ?>

            <div class="appointment-message">
                <?php echo htmlspecialchars($message); ?>
            </div>

        <?php } ?>


        <!-- Appointment Tabs -->
        <div class="tabs">

            <a class="active" href="#">Upcoming</a>

            <a href="#past">Past</a>

        </div>


        <!-- Upcoming Appointments -->
        <h2>Upcoming Appointments</h2>

        <div class="table-wrap">

            <table>

                <tr>
                    <th>Token</th>
                    <th>Shop</th>
                    <th>Service</th>
                    <th>Worker</th>
                    <th>Date and Time</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>


                <?php if ($upcoming_result && mysqli_num_rows($upcoming_result) > 0) { ?>

                    <?php while ($appointment = mysqli_fetch_assoc($upcoming_result)) { ?>

                        <tr>

                            <td>
                                #<?php echo $appointment["display_token"]; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($appointment["shop_name"]); ?>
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

                                <form method="POST"
                                      onsubmit="return confirm('Are you sure you want to cancel this appointment?');">

                                    <input type="hidden"
                                           name="appointment_id"
                                           value="<?php echo $appointment["id"]; ?>">

                                    <button type="submit"
                                            name="cancel"
                                            class="btn btn-danger btn-small">

                                        Cancel

                                    </button>

                                </form>

                            </td>

                        </tr>

                    <?php } ?>

                <?php } else { ?>

                    <tr>

                        <td colspan="7">
                            You have no upcoming appointments.
                        </td>

                    </tr>

                <?php } ?>

            </table>

        </div>



        <!-- Past Appointments -->
        <h2 id="past">Past Appointments</h2>

        <div class="table-wrap">

            <table>

                <tr>
                    <th>Token</th>
                    <th>Shop</th>
                    <th>Service</th>
                    <th>Worker</th>
                    <th>Date and Time</th>
                    <th>Status</th>
                </tr>


                <?php if ($past_result && mysqli_num_rows($past_result) > 0) { ?>

                    <?php while ($appointment = mysqli_fetch_assoc($past_result)) { ?>

                        <tr>

                            <td>
                                #<?php echo $appointment["display_token"]; ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($appointment["shop_name"]); ?>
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

                        </tr>

                    <?php } ?>

                <?php } else { ?>

                    <tr>

                        <td colspan="6">
                            You have no past appointments.
                        </td>

                    </tr>

                <?php } ?>

            </table>

        </div>


    </div>


    <!-- Footer -->
    <div class="footer">

        QueueLess - Skip the wait.

    </div>

</body>

</html>