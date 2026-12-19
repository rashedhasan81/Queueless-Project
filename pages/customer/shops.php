
<?php

session_start();

include "../../db.php";


// Get search and filter values
$search = "";

if (isset($_GET["search"])) {
    $search = mysqli_real_escape_string($conn, $_GET["search"]);
}

$category = "";

if (isset($_GET["category"])) {
    $category = mysqli_real_escape_string($conn, $_GET["category"]);
}


// Sorting options
$sort = "ASC";

if (isset($_GET["sort"]) && $_GET["sort"] == "desc") {
    $sort = "DESC";
}


// Get approved shops
$sql = "SELECT shops.*
        FROM shops
        JOIN users ON shops.user_id = users.id
        WHERE users.status = 'approved'";


// Search by shop name or address
if ($search != "") {
    $sql .= " AND (
                shops.shop_name LIKE '%$search%'
                OR shops.address LIKE '%$search%'
              )";
}


// Filter by category
if ($category != "") {
    $sql .= " AND shops.category = '$category'";
}


// Sort shops by name
$sql .= " ORDER BY shops.shop_name $sort";

$result = mysqli_query($conn, $sql);


// Get available shop categories
$category_sql = "SELECT DISTINCT shops.category
                 FROM shops
                 JOIN users ON shops.user_id = users.id
                 WHERE users.status = 'approved'
                 ORDER BY shops.category ASC";

$category_result = mysqli_query($conn, $category_sql);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Shops - QueueLess</title>

    <link rel="stylesheet" href="../../css/style.css">

</head>

<body class="shops-page">


    <!-- Navbar -->
    
<div class="navbar">

    <a class="brand" href="../../index.php">
        <span class="brand-icon">Q</span>
        QueueLess
    </a>

    <div class="nav-links">

        <a href="../../index.php">Home</a>

        <a href="shops.php" class="active">Shops</a>

        <a href="my-appointments.php">My Appointments</a>

        <a href="profile.php">Profile</a>

        <?php if (isset($_SESSION["id"])) { ?>

            <span class="welcome-user">
                Hello, <?php echo htmlspecialchars($_SESSION["username"]); ?>
            </span>

            <a href="../../logout.php" class="logout-btn">Logout</a>

        <?php } else { ?>

            <a href="../../login.php">Login</a>

            <a href="../../register.php">Register</a>

        <?php } ?>

    </div>

</div>



    <!-- Main Container -->
    <div class="container">


        <!-- Page Heading -->
        <div class="shops-heading">

            <h1>Explore Shops</h1>

            <p>Find your favourite shop and book your appointment easily.</p>

        </div>


        <!-- Search and Filter Section -->
        <div class="search-row">

            <form method="GET" action="shops.php">

                <input
                    type="text"
                    name="search"
                    placeholder="Search shops..."
                    value="<?php echo htmlspecialchars($search); ?>"
                >


                <select name="category">

                    <option value="">All Categories</option>

                    <?php while ($cat = mysqli_fetch_assoc($category_result)) { ?>

                        <option
                            value="<?php echo htmlspecialchars($cat["category"]); ?>"
                            <?php
                            if ($category == $cat["category"]) {
                                echo "selected";
                            }
                            ?>
                        >
                            <?php echo htmlspecialchars($cat["category"]); ?>
                        </option>

                    <?php } ?>

                </select>


                <select name="sort">

                    <option value="asc" <?php if ($sort == "ASC") echo "selected"; ?>>
                        Name: A to Z
                    </option>

                    <option value="desc" <?php if ($sort == "DESC") echo "selected"; ?>>
                        Name: Z to A
                    </option>

                </select>


                <button type="submit" class="btn btn-small">
                    Search
                </button>

            </form>

        </div>


        <!-- Shop Results -->
        <h2 class="shops-section-title">Available Shops</h2>


        <div class="grid">

            <?php if (mysqli_num_rows($result) > 0) { ?>

                <?php while ($shop = mysqli_fetch_assoc($result)) { ?>

                    <div class="card">


                        <!-- Shop Banner -->
                        <?php if (!empty($shop["banner"])) { ?>

                            <img
                                src="../../<?php echo htmlspecialchars($shop["banner"]); ?>"
                                class="shop-banner"
                                alt="Shop Banner"
                            >

                        <?php } else { ?>

                            <div class="no-banner">
                                No Banner Available
                            </div>

                        <?php } ?>


                        <!-- Shop Information -->
                        <h3>
                            <?php echo htmlspecialchars($shop["shop_name"]); ?>
                        </h3>


                        <p class="muted">
                            <?php echo htmlspecialchars($shop["category"]); ?>
                        </p>


                        <p class="shop-address">
                            <?php echo htmlspecialchars($shop["address"]); ?>
                        </p>


                        <!-- View Shop -->
                        <a
                            class="btn btn-small"
                            href="shop-details.php?shop_id=<?php echo $shop["id"]; ?>"
                        >
                            View Shop
                        </a>


                    </div>

                <?php } ?>

            <?php } else { ?>

                <div class="shops-empty">
                    No shops found. Try another search or category.
                </div>

            <?php } ?>

        </div>


    </div>


    <!-- Footer -->
    <div class="footer">

        QueueLess - Skip the Wait. Not Your Turn.

    </div>


</body>

</html>
