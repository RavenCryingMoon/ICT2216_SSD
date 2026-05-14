<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include "product_db.php";

// Get product ID from query string
$product_id = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;

// Check database connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get product details
$query = "SELECT * FROM product WHERE product_id = $product_id";
$result = mysqli_query($conn, $query);

if (!$result) {
    die("Query failed: " . mysqli_error($conn));
}

$product = mysqli_fetch_assoc($result);

if (!$product) {
    echo "<h1>Product not found</h1>";
    exit;
}

$colour = json_decode($product['colour'], true);
$capacity = json_decode($product['capacity'], true);
$spec = json_decode($product['specs']);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <?php include "inc/head.php"; ?>
    <link rel="stylesheet" href="css/phone.css">
    <script defer src="js/phone.js"></script>
</head>

<body>
    <?php include "inc/nav.php"; ?>
    <main>
        <?php include "inc/banner.php"; ?>
        <?php include "inc/cart.php"; ?>
        <?php include "inc/register.php"; ?>
        <?php include "inc/login.php"; ?>

        <div class="content">
            <div class="phone-container" data-product-id="<?php echo $product['product_id']; ?>">
                <div class="phone-image-section">
                    <img src="<?php echo $product['image_url']; ?>" alt="<?php echo $product['model']; ?>"
                        class="main-phone-image">
                </div>
                <div class="phone-details-section">
                    <h1><?php echo $product['brand'] . ' ' . $product['model']; ?></h1>

                    <div class="phone-price">
                        <span class="price">S$<?php echo number_format($product['price'], 2); ?></span>
                    </div>
                    <div class="color-selection">
                        <label>Color</label>
                        <div class="color-options">
                            <?php foreach ($colour['available'] as $color): ?>
                                <button><?php echo $color; ?></button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="capacity-selection">
                        <label>Capacity</label>
                        <div class="capacity-options">
                            <?php foreach ($capacity['options'] as $cap): ?>
                                <button><?php echo $cap; ?></button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="phone-actions">
                        <button class="add-to-cart-btn">Add to Cart</button>
                        <button class="buy-now-btn">Buy Now</button>
                    </div>

                    <!-- Specification Section -->
                    <div class="phone-specification">
                        <h2>Specification</h2>
                        <ul>
                            <?php foreach ($spec as $key => $value): ?>
                                <li><?php echo htmlspecialchars($key) . ": " . htmlspecialchars($value); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <?php include "inc/footer.php"; ?>
</body>

</html>