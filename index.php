
	<?php
	session_start();
	include "db.php";

	// Search value
	$search = "";
	$category = "";

	if (isset($_GET["search"])) {
		$search = mysqli_real_escape_string($conn, $_GET["search"]);
	}

	if (isset($_GET["category"])) {
		$category = mysqli_real_escape_string($conn, $_GET["category"]);
	}

	// Get all shop categories
	$category_sql = "SELECT DISTINCT category FROM shops ORDER BY category";
	$category_result = mysqli_query($conn, $category_sql);

	// Get shops from database
	$sql = "SELECT * FROM shops WHERE 1=1";

	if ($search != "") {
		$sql .= " AND (shop_name LIKE '%$search%' OR category LIKE '%$search%')";
	}

	if ($category != "") {
		$sql .= " AND category = '$category'";
	}

	$sql .= " ORDER BY id DESC";

	$result = mysqli_query($conn, $sql);
	// Get Active Banners
	$banner_sql = "SELECT * FROM banners
               WHERE status = 'active'
               ORDER BY id DESC";

	$banner_result = mysqli_query($conn, $banner_sql);
	?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Home - QueueLess</title>

    <link rel="stylesheet" href="css/style.css">
</head>

<body class="home-page">

    <!-- Navigation Bar -->
    <nav class="navbar">

        <a class="brand" href="index.php">
            <span class="brand-icon">Q</span>
            QueueLess
        </a>

        <div class="nav-links">

            <a href="index.php" class="active">Home</a>

            <a href="pages/customer/shops.php">Shops</a>

            <a href="pages/customer/my-appointments.php">
                My Appointments
            </a>

            <a href="pages/customer/profile.php">Profile</a>

            <?php if (isset($_SESSION["id"])) { ?>

                <span class="welcome-user">
                    Hello, <?php echo htmlspecialchars($_SESSION["username"]); ?>
                </span>

                <a href="logout.php" class="logout-btn">Logout</a>

            <?php } else { ?>

                <a href="login.php">Login</a>
                <a href="register.php">Register</a>

            <?php } ?>

        </div>

    </nav>


    <!-- Main Content -->
    <div class="container">

        <!-- Hero Search Section -->
        <section class="hero-section">

            <div class="hero-content">

                <h1>
                    Find your service. Book your appointment. Skip the wait.
                </h1>

                <p>
                    Your time matters. Find trusted services and book your slot.
                </p>

                <form class="home-search" method="GET" action="index.php">

                    <span class="search-icon">⌕</span>

                    <input
                        type="text"
                        name="search"
                        placeholder="Search barber, doctor, dentist, shop name..."
                        value="<?php echo htmlspecialchars($search); ?>"
                    >

                    <button type="submit">Search</button>

                </form>

            </div>

        </section>


        <!-- Admin Banners -->
        <?php if ($banner_result && mysqli_num_rows($banner_result) > 0) { ?>

            <div class="home-banners">

                <?php while ($banner = mysqli_fetch_assoc($banner_result)) { ?>

                    <div class="home-banner">

                        <img
                            src="<?php echo htmlspecialchars($banner["image"]); ?>"
                            alt="<?php echo htmlspecialchars($banner["title"]); ?>"
                        >

                    </div>

                <?php } ?>

            </div>

        <?php } ?>


        <!-- Categories -->
        <div class="chips home-chips">

            <a
                class="chip <?php echo ($category == "") ? "selected" : ""; ?>"
                href="index.php">
                All
            </a>

            <?php while ($cat = mysqli_fetch_assoc($category_result)) { ?>

                <a
                    class="chip <?php echo ($category == $cat["category"]) ? "selected" : ""; ?>"
                    href="index.php?category=<?php echo urlencode($cat["category"]); ?>">

                    <?php echo htmlspecialchars($cat["category"]); ?>

                </a>

            <?php } ?>

        </div>


        <!-- Available Shops -->
        <div class="shops-heading">

            <h2>Available Shops</h2>

            <p>Explore services and book your appointment.</p>

        </div>


        <div class="grid">

            <?php if ($result && mysqli_num_rows($result) > 0) { ?>

                <?php while ($shop = mysqli_fetch_assoc($result)) { ?>

                    <div class="card shop-card">

                        <!-- Shop Banner -->
                        <?php if (!empty($shop["banner"])) { ?>

                            <div class="shop-image-box">

                                <img
                                    src="<?php echo htmlspecialchars($shop["banner"]); ?>"
                                    alt="Shop Banner"
                                    class="shop-banner"
                                >

                            </div>

                        <?php } else { ?>

                            <div class="no-banner">
                                No banner uploaded
                            </div>

                        <?php } ?>


                        <!-- Shop Name and Category -->
                        <div class="shop-title-row">

                            <h3>
                                <?php echo htmlspecialchars($shop["shop_name"]); ?>
                            </h3>

                            <span class="shop-category">
                                <?php echo htmlspecialchars($shop["category"]); ?>
                            </span>

                        </div>


                        <!-- Shop Information -->
                        <div class="shop-information">

                            <p>
                                <span>◷</span>
                                Opening:
                                <?php echo date("h:i A", strtotime($shop["opening_time"])); ?>
                            </p>

                            <p>
                                <span>◷</span>
                                Closing:
                                <?php echo date("h:i A", strtotime($shop["closing_time"])); ?>
                            </p>

                            <p>
                                <span>▦</span>
                                Off Day:
                                <?php echo htmlspecialchars($shop["off_day"]); ?>
                            </p>

                        </div>


                        <!-- Book Button -->
                        <a
                            href="pages/customer/shop-details.php?id=<?php echo $shop["id"]; ?>"
                            class="btn shop-book-btn"
                        >
                            Book
                        </a>

                    </div>

                <?php } ?>

            <?php } else { ?>

                <p class="no-shops">
                    No shops available at the moment.
                </p>

            <?php } ?>

        </div>

    </div>


    <!-- Footer -->
    <footer class="footer home-footer">
        QueueLess - Skip the wait.
    </footer>

</body>
</html>

