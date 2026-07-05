<?php
ini_set("display_errors", 0);
ini_set("display_startup_errors", 0);
ini_set("log_errors", 1);
error_reporting(E_ALL);

require_once "session_manager.php"; // start session so the CSRF token meta is emitted for the auth modals
require_once "db.php";
$conn = Database::getInstance()->getConnection();

// Get the selected brand from the query string.
$selectedBrand = isset($_GET["brand"]) ? trim($_GET["brand"]) : null;

// Fetch products using a prepared statement to prevent SQL injection.
if ($selectedBrand !== null && $selectedBrand !== "") {
    $stmt = $conn->prepare("SELECT * FROM product WHERE brand = ?");
    if (!$stmt) {
        error_log("Brands page query prepare failed: " . $conn->error);
        die("An error occurred. Please try again later.");
    }
    $stmt->bind_param("s", $selectedBrand);
    $stmt->execute();
    $resultProduct = $stmt->get_result();
    $stmt->close();
} else {
    $stmt = $conn->prepare("SELECT * FROM product");
    if (!$stmt) {
        error_log("Brands page query prepare failed: " . $conn->error);
        die("An error occurred. Please try again later.");
    }
    $stmt->execute();
    $resultProduct = $stmt->get_result();
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <?php include "inc/head.php"; ?>
    <link rel="stylesheet" href="css/brands.css">
</head>

<body>
    <?php include "inc/nav.php"; ?>
    <main>
        <?php include "inc/banner.php"; ?>
        <?php include "inc/cart.php"; ?>
        <?php include "inc/register.php"; ?>
        <?php include "inc/login.php"; ?>
        <div class="content">
            <section class="brand-header">
                <?php if ($selectedBrand): ?>
                    <div class="brand-title">
                        <h2><?php echo strtoupper(
                            htmlspecialchars($selectedBrand),
                        ); ?></h2>
                    </div>
                <?php else: ?>
                    <div class="brand-title">
                        <h2>All Brands</h2>
                    </div>
                <?php endif; ?>
            </section>

            <section class="product-grid">
                <?php while ($phone = mysqli_fetch_assoc($resultProduct)):
                    $colour = json_decode($phone["colour"]); ?>
                    <div class="product-card">
                        <img src="<?php echo htmlspecialchars(strip_tags($phone["image_url"])); ?>" alt="<?php echo htmlspecialchars(strip_tags($phone["model"])); ?>"
                            class="product-image">
                        <h3><?php echo htmlspecialchars(
                            $phone["model"],
                        ); ?></h3>
                        <p class="price">S$<?php echo number_format(
                            $phone["price"],
                            2,
                        ); ?></p>
                        <a href="phone.php?product_id=<?php echo $phone[
                            "product_id"
                        ]; ?>" class="buy-now-btn">Buy Now</a>
                    </div>
                <?php
                endwhile; ?>
            </section>
        </div>
    </main>
    <?php include "inc/footer.php"; ?>
</body>

</html>
