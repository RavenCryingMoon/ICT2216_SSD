<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include "product_db.php";

// Check database connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get the selected brand from the query string
$selectedBrand = isset($_GET['brand']) ? mysqli_real_escape_string($conn, $_GET['brand']) : null;

// Fetch distinct brands for the navbar
$query = "SELECT DISTINCT brand FROM Product";
$result = mysqli_query($conn, $query);

if (!$result) {
    die("Query failed: " . mysqli_error($conn));
}

// Fetch products for the selected brand
$queryProduct = "SELECT * FROM Product";
if ($selectedBrand) {
    $queryProduct .= " WHERE brand = '$selectedBrand'";
}
$resultProduct = mysqli_query($conn, $queryProduct);

if (!$resultProduct) {
    die("Query failed: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include "inc/head.php"; ?>
    <link rel="stylesheet" href="css/brands.css">
</head>
<body>
    <?php include "inc/cart.php"; ?>
    <?php include "inc/banner.php"; ?>
    <?php include "inc/nav.php"; ?>
    <?php include "inc/register.php"; ?>
    <?php include "inc/login.php"; ?>

    <div class="content">
        <section class="brand-header">
            <?php if ($selectedBrand): ?>
                <div class="brand-title">
                    <h2><?php echo strtoupper(htmlspecialchars($selectedBrand)); ?></h2>
                </div>
            <?php else: ?>
                <div class="brand-title">
                    <h2>All Brands</h2>
                </div>
            <?php endif; ?>
        </section>

        <section class="product-grid">
            <?php while ($phone = mysqli_fetch_assoc($resultProduct)):
                $colour = json_decode($phone['colour']);
            ?>
                <div class="product-card">
                    <img src="<?php echo $phone['image_url']; ?>" alt="<?php echo $phone['model']; ?>" class="product-image">
                    <h3><?php echo htmlspecialchars($phone['model']); ?></h3>
                    <div class="color-swatches">
                        <?php foreach ($colour as $color): ?>
                            <span class="swatch" style="background-color: <?php echo htmlspecialchars($color); ?>;"></span>
                        <?php endforeach; ?>
                    </div>
                    <p class="price">S$<?php echo number_format($phone['price'], 2); ?></p>
                    <a href="phone.php?product_id=<?php echo $phone['product_id']; ?>" class="buy-now-btn">Buy Now</a>
                </div>
            <?php endwhile; ?>
        </section>
    </div>

    <?php include "inc/footer.php"; ?>
</body>
</html>
