<?php
include "product_db.php";

// Fetch distinct brands from the Product table
$query = "SELECT DISTINCT brand FROM Product";
$result = mysqli_query($conn, $query);

if (!$result) {
    die("Query failed: " . mysqli_error($conn));
}
?>

<nav class="navbar">
    <div class="nav-menu">
        <a href="index.php">
            <img id="logo-brand" src="images/Linkify_brand_white.png" alt="Linkify_brand_white"> 
        </a>
        <a href="index.php" class="nav-link">Home</a>

        <div class="dropdown">
            <span class="nav-link dropdown-toggle">
                Brands
                <svg role="presentation" focusable="false" width="10" height="10" class="icon icon-chevron-bottom"
                    viewBox="0 0 10 7">
                    <path d="m1 1 4 4 4-4" fill="none" stroke="currentColor" stroke-width="2"></path>
                </svg>
            </span>
            <div class="dropdown-content">
                <?php while ($brand = mysqli_fetch_assoc($result)) : ?>
                    <a href="brands.php?brand=<?php echo urlencode($brand['brand']); ?>"><?php echo htmlspecialchars($brand['brand']); ?></a>
                <?php endwhile; ?>
            </div>
        </div>

        <a href="about.php" class="nav-link">About</a>
        <a href="compare.php" class="nav-link">Compare</a>

        <div class="nav-right">
            <a href="#">Light&Dark</a>
            <a href="#" class="nav-link" id="cart-btn">Cart</a>
            <a href="#" class="nav-link" id="register-btn">Register</a>
            <a href="#" class="nav-link" id="login-btn">Login</a>
            <a href="dev-login.php" class="nav-link" id="login-btn">Dev Login</a>
        </div>
    </div>
</nav>
