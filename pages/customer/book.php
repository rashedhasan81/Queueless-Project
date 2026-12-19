

<?php

session_start();

if (!isset($_SESSION["id"])) {
    $_SESSION["redirect_after_login"] = $_SERVER["REQUEST_URI"];
    header("Location: ../../login.php");
    exit();
}

include "../../db.php";

$customer_id = (int) $_SESSION["id"];


// Get Shop ID
$shop_id = isset($_GET["shop_id"]) ? (int) $_GET["shop_id"] : 0;

if ($shop_id <= 0) {
    header("Location: shops.php");
    exit();
}


// Get Shop
$shop_query = "SELECT * FROM shops WHERE id = $shop_id";
$shop_result = mysqli_query($conn, $shop_query);

if (!$shop_result || mysqli_num_rows($shop_result) == 0) {
    die("Shop not found.");
}

$shop = mysqli_fetch_assoc($shop_result);


// Get Active Services
$service_query = "
    SELECT * FROM services
    WHERE shop_id = $shop_id
    AND status = 'active'
    ORDER BY id ASC
";

$service_result = mysqli_query($conn, $service_query);

$services = array();

while ($service = mysqli_fetch_assoc($service_result)) {
    $services[] = $service;
}


// Selected Service and Date
$selected_service = isset($_GET["service_id"])
    ? (int) $_GET["service_id"] : 0;

$selected_date = isset($_GET["date"])
    ? $_GET["date"] : date("Y-m-d");


// Validate Date
$date_valid = false;

$date_object = DateTime::createFromFormat("Y-m-d", $selected_date);

if ($date_object && $date_object->format("Y-m-d") == $selected_date) {
    $date_valid = true;
}


// Get Selected Service
$selected_service_info = null;

foreach ($services as $service) {

    if ($service["id"] == $selected_service) {
        $selected_service_info = $service;
        break;
    }

}


// Default Values
$message = "";
$success = false;
$token = "";
$assigned_worker_name = "";

$available_slots = array();
$time_slots = array();


// Get Active Workers
$worker_query = "
    SELECT id, worker_name
    FROM workers
    WHERE shop_id = $shop_id
    AND status = 'active'
    ORDER BY id ASC
";

$worker_result = mysqli_query($conn, $worker_query);

$workers = array();

while ($worker = mysqli_fetch_assoc($worker_result)) {
    $workers[] = $worker;
}


// Check Shop Off Day
$day_name = "";

if ($date_valid) {
    $day_name = date("l", strtotime($selected_date));
}

$shop_closed = ($day_name == $shop["off_day"]);


// Function: Get Existing Appointments for Each Worker
function get_worker_schedule($conn, $shop_id, $selected_date, $workers)
{
    $schedule = array();

    // Create an empty schedule for each worker
    foreach ($workers as $worker) {
        $schedule[$worker["id"]] = array();
    }

    $booking_query = "
        SELECT
            appointments.worker_id,
            appointments.appointment_time,
            appointments.end_time,
            services.duration
        FROM appointments
        JOIN services
        ON appointments.service_id = services.id
        WHERE appointments.shop_id = $shop_id
        AND appointments.appointment_date = '$selected_date'
        AND appointments.status IN ('pending', 'approved')
    ";

    $booking_result = mysqli_query($conn, $booking_query);

    if ($booking_result) {

        while ($booking = mysqli_fetch_assoc($booking_result)) {

            $start = strtotime(
                $selected_date . " " . $booking["appointment_time"]
            );

            // Use saved end_time if available
            if (!empty($booking["end_time"])) {

                $end = strtotime(
                    $selected_date . " " . $booking["end_time"]
                );

            } else {

                // For older appointments without end_time
                $end = $start + ((int) $booking["duration"] * 60);

            }

            // Old appointments without a worker block every worker
            if ($booking["worker_id"] == NULL) {

                foreach ($workers as $worker) {

                    $schedule[$worker["id"]][] = array(
                        "start" => $start,
                        "end" => $end
                    );

                }

            } else {

                $worker_id = (int) $booking["worker_id"];

                if (isset($schedule[$worker_id])) {

                    $schedule[$worker_id][] = array(
                        "start" => $start,
                        "end" => $end
                    );

                }

            }

        }

    }

    return $schedule;
}


// Function: Check Whether a Worker Is Available
function find_available_worker($workers, $schedule, $new_start, $new_end)
{
    foreach ($workers as $worker) {

        $worker_id = $worker["id"];
        $is_available = true;

        foreach ($schedule[$worker_id] as $booking) {

            if (
                $new_start < $booking["end"] &&
                $new_end > $booking["start"]
            ) {

                $is_available = false;
                break;

            }

        }

        if ($is_available) {
            return $worker_id;
        }

    }

    return 0;
}



// Generate Time Slots (Available and Unavailable)
if (
    $selected_service_info &&
    $date_valid &&
    !$shop_closed &&
    $selected_date >= date("Y-m-d") &&
    count($workers) > 0
) {

    $service_duration = (int) $selected_service_info["duration"];

    $opening = strtotime($selected_date . " " . $shop["opening_time"]);
    $closing = strtotime($selected_date . " " . $shop["closing_time"]);

    // Get appointments separately for each worker
    $schedule = get_worker_schedule(
        $conn,
        $shop_id,
        $selected_date,
        $workers
    );

    // Generate candidate slots using service duration
    for (
        $time = $opening;
        $time < $closing;
        $time += ($service_duration * 60)
    ) {

        $slot_end = $time + ($service_duration * 60);

        $is_available = true;
        $slot_status = "Available";

        // Service must finish before closing
        if ($slot_end > $closing) {
            $is_available = false;
            $slot_status = "Unavailable";
        }

        // Do not allow past times
        if ($selected_date == date("Y-m-d") && $time <= time()) {
            $is_available = false;
            $slot_status = "Unavailable";
        }

        // Check whether at least one worker is available
        if ($is_available) {

            $available_worker = find_available_worker(
                $workers,
                $schedule,
                $time,
                $slot_end
            );

            if ($available_worker == 0) {
                $is_available = false;
                $slot_status = "Booked";
            }
        }

        // Store every slot, including unavailable slots
        $slot_time = date("H:i:s", $time);

        $time_slots[] = array(
            "time" => $slot_time,
            "available" => $is_available,
            "status" => $slot_status
        );

        // Only available slots can be submitted
        if ($is_available) {
            $available_slots[] = $slot_time;
        }

    }

}



// Handle Booking Confirmation
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $post_service = isset($_POST["service_id"])
        ? (int) $_POST["service_id"] : 0;

    $post_date = $_POST["appointment_date"] ?? "";
    $post_time = $_POST["appointment_time"] ?? "";


    if (
        !$selected_service_info ||
        $post_service != $selected_service ||
        $post_date != $selected_date
    ) {

        $message = "Invalid booking information.";

    } elseif (!$date_valid || $post_date < date("Y-m-d")) {

        $message = "Please select a valid date.";

    } elseif ($shop_closed) {

        $message = "The shop is closed on this day.";

    } elseif (count($workers) == 0) {

        $message = "This shop has no active workers available.";

    } elseif (!in_array($post_time, $available_slots)) {

        $message = "This time is no longer available. Please select another time.";

    } else {

        $total_amount = (float) $selected_service_info["price"];

        $date_safe = mysqli_real_escape_string($conn, $post_date);
        $time_safe = mysqli_real_escape_string($conn, $post_time);

        $service_duration = (int) $selected_service_info["duration"];

        $new_start = strtotime($post_date . " " . $post_time);
        $new_end = $new_start + ($service_duration * 60);

        $end_time = date("H:i:s", $new_end);

        // Start transaction to reduce double booking
        mysqli_begin_transaction($conn);

        // Lock active worker rows while assigning a worker
        $lock_query = "
            SELECT id, worker_name
            FROM workers
            WHERE shop_id = $shop_id
            AND status = 'active'
            ORDER BY id ASC
            FOR UPDATE
        ";

        $lock_result = mysqli_query($conn, $lock_query);

        $current_workers = array();

        if ($lock_result) {

            while ($worker = mysqli_fetch_assoc($lock_result)) {
                $current_workers[] = $worker;
            }

        }


        // Get the latest appointments after locking workers
        $current_schedule = get_worker_schedule(
            $conn,
            $shop_id,
            $post_date,
            $current_workers
        );


        // Find an available worker again
        $worker_id = find_available_worker(
            $current_workers,
            $current_schedule,
            $new_start,
            $new_end
        );


        if ($worker_id == 0) {

            mysqli_rollback($conn);

            $message = "Sorry! All workers are busy at this time. Please select another time.";

        } else {

            // Get assigned worker name
            foreach ($current_workers as $worker) {

                if ($worker["id"] == $worker_id) {
                    $assigned_worker_name = $worker["worker_name"];
                    break;
                }

            }


            // Insert appointment with worker and end time
            $insert_query = "
                INSERT INTO appointments
                (
                    customer_id,
                    shop_id,
                    service_id,
                    worker_id,
                    appointment_date,
                    appointment_time,
                    end_time,
                    total_amount,
                    status
                )
                VALUES
                (
                    $customer_id,
                    $shop_id,
                    $post_service,
                    $worker_id,
                    '$date_safe',
                    '$time_safe',
                    '$end_time',
                    $total_amount,
                    'pending'
                )
            ";

            if (mysqli_query($conn, $insert_query)) {

                $token = mysqli_insert_id($conn);

                mysqli_commit($conn);

                $success = true;

            } else {

                mysqli_rollback($conn);

                $message = "Booking failed: " . mysqli_error($conn);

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

    <title>Book Appointment - QueueLess</title>

    <link rel="stylesheet" href="../../css/style.css">

    

</head>

<body class="booking-page">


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

            <?php echo date("g:i A", strtotime($shop["opening_time"])); ?>

            -

            <?php echo date("g:i A", strtotime($shop["closing_time"])); ?>

            |

            Off day:
            <?php echo htmlspecialchars($shop["off_day"]); ?>

        </p>


        <?php if ($message != "") { ?>

            <div class="booking-message">
                <?php echo htmlspecialchars($message); ?>
            </div>

        <?php } ?>


        <?php if ($success) { ?>


            <!-- Booking Successful -->
            <div class="booking-success">

                <h2>Booking Successful!</h2>

                <p>Your appointment has been saved.</p>

                <p>
                    Your token:
                    <b>#<?php echo $token; ?></b>
                </p>

                <p>
                    Service:
                    <?php echo htmlspecialchars($selected_service_info["service_name"]); ?>
                </p>
				
				<p>
					Assigned worker:
					<b><?php echo htmlspecialchars($assigned_worker_name); ?></b>
				</p>

                <p>
                    Date:
                    <?php echo date("d M Y", strtotime($selected_date)); ?>
                </p>

                <p>
                    Time:
                    <?php echo date("g:i A", strtotime($_POST["appointment_time"])); ?>
                </p>

                <p>
                    Total:
                    <?php echo number_format($selected_service_info["price"], 2); ?> BDT
                </p>

                <p>Status: Pending</p>

                <a class="btn" href="my-appointments.php">
                    My Appointments
                </a>

            </div>


        <?php } else { ?>


            <!-- Select Service and Date -->
            <form method="GET" action="book.php">

                <input type="hidden" name="shop_id"
                       value="<?php echo $shop_id; ?>">

                <div class="two-col">

                    <div>

                        <!-- Choose Service -->
                        <h3>1. Choose service</h3>

                        <select
                            name="service_id"
                            required
                            onchange="this.form.submit()"
                        >

                            <option value="">Select a service</option>

                            <?php foreach ($services as $service) { ?>

                                <option
                                    value="<?php echo $service["id"]; ?>"
                                    <?php if ($selected_service == $service["id"]) echo "selected"; ?>
                                >

                                    <?php echo htmlspecialchars($service["service_name"]); ?>

                                    -
                                    <?php echo $service["duration"]; ?> min

                                    -
                                    <?php echo number_format($service["price"], 2); ?> BDT

                                </option>

                            <?php } ?>

                        </select>


                        <!-- Choose Date -->
                        <h3>2. Choose date</h3>

                        <input
                            type="date"
                            name="date"
                            value="<?php echo htmlspecialchars($selected_date); ?>"
                            min="<?php echo date("Y-m-d"); ?>"
                            required
                            onchange="this.form.submit()"
                        >


                        <!-- Choose Time -->
                        <h3>3. Choose time</h3>


                        <?php if (!$selected_service_info) { ?>

                            <p class="muted">
                                Please select a service first.
                            </p>

                        <?php } elseif (!$date_valid) { ?>

                            <p class="muted">
                                Please select a valid date.
                            </p>

                        <?php } elseif ($shop_closed) { ?>

                            <p class="muted">
                                The shop is closed on this day.
                            </p>

                        <?php } elseif ($selected_date < date("Y-m-d")) { ?>

                            <p class="muted">
                                You cannot select a past date.
                            </p>

                        <?php } elseif (count($workers) == 0) { ?>

							<p class="muted">
								No active workers are available at this shop.
							</p>

						
	<?php } elseif (count($time_slots) == 0) { ?>

		<p class="muted">
        No time slots available for this date.
    </p>

		<?php } else { ?>

    <!-- Available and Unavailable Time Slots -->
    <div class="booking-slots">

        <?php foreach ($time_slots as $slot) { ?>

            <div>

                <input
                    type="radio"
                    name="appointment_time"
                    id="time_<?php echo str_replace(":", "_", $slot["time"]); ?>"
                    value="<?php echo $slot["time"]; ?>"
                    form="bookingForm"
                    <?php if (!$slot["available"]) echo "disabled"; ?>
                    <?php if ($slot["available"]) echo "required"; ?>
                >

                <label
                    for="time_<?php echo str_replace(":", "_", $slot["time"]); ?>"
                    class="<?php echo $slot["available"] ? "" : "unavailable"; ?>"
                >

                    <?php echo date("g:i A", strtotime($slot["time"])); ?>

                    <span class="slot-status">
                        <?php echo htmlspecialchars($slot["status"]); ?>
                    </span>

                </label>

            </div>

        <?php } ?>

    </div>

    <p class="muted">
        Select one of the available time slots.
    </p>

<?php } ?>


                    </div>


                    <!-- Booking Summary -->
                    <div class="card">

                        <h3>Booking summary</h3>

                        <p>
                            Service:

                            <?php

                            if ($selected_service_info) {

                                echo htmlspecialchars($selected_service_info["service_name"]);

                            } else {

                                echo "Not selected";

                            }

                            ?>
                        </p>


                        <p>
                            Duration:

                            <?php

                            if ($selected_service_info) {

                                echo $selected_service_info["duration"] . " minutes";

                            } else {

                                echo "-";

                            }

                            ?>
                        </p>


                        <p>
                            Date:
                            <?php echo date("d M Y", strtotime($selected_date)); ?>
                        </p>


                        <p>
                            Total:

                            <?php

                            if ($selected_service_info) {

                                echo number_format($selected_service_info["price"], 2) . " BDT";

                            } else {

                                echo "-";

                            }

                            ?>
                        </p>


                        <p>
                            Token: Generated after booking
                        </p>


                        <button
                            type="submit"
                            form="bookingForm"
                            class="btn"
                            <?php if (!$selected_service_info || count($available_slots) == 0) echo "disabled"; ?>
                        >

                            Confirm booking

                        </button>


                        <p class="muted">
                            Status after confirmation: Pending
                        </p>

                    </div>

                </div>

            </form>


            <!-- Actual Booking Form -->
            <form
                method="POST"
                id="bookingForm"
                action="book.php?shop_id=<?php echo $shop_id; ?>&service_id=<?php echo $selected_service; ?>&date=<?php echo urlencode($selected_date); ?>"
            >

                <input type="hidden"
                       name="service_id"
                       value="<?php echo $selected_service; ?>">

                <input type="hidden"
                       name="appointment_date"
                       value="<?php echo htmlspecialchars($selected_date); ?>">

            </form>


        <?php } ?>


    </div>


    <!-- Footer -->
    <div class="footer">

        QueueLess - Skip the wait.

    </div>


</body>

</html>
