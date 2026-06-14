<?php
include "product_db.php";
if (session_status() === PHP_SESSION_NONE) {
  session_start(); // Start the session only if none is active
}

// Fetch distinct brands from the Product table
$brands = [];
if (isset($conn) && $conn instanceof mysqli && !$conn->connect_error) {
  $query = "SELECT DISTINCT brand FROM product";
  $result = mysqli_query($conn, $query);

  if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
      $brands[] = $row;
    }
  }
}
?>

<nav class="navbar">
  <div class="nav-menu">
    <!-- Desktop Navigation -->
    <div class="desktop-nav">
      <a href="index.php" class="desktop-logo" aria-label="PRISM Home">
        <span class="brand-mark">PRISM</span>
      </a>
      <div class="nav-links desktop-links">
        <div class="nav-left">
          <a href="index.php" class="nav-link">Home</a>
          <div class="dropdown">
            <a href="brands.php" class="nav-link dropdown-toggle">Brands
              <svg role="presentation" focusable="false" width="10" height="10" class="icon icon-chevron-bottom"
                viewBox="0 0 10 7">
                <path d="m1 1 4 4 4-4" fill="none" stroke="currentColor" stroke-width="2"></path>
              </svg>
            </a>
            <div class="dropdown-content">
              <?php foreach ($brands as $brand): ?>
                <a href="brands.php?brand=<?php echo urlencode($brand['brand']); ?>">
                  <?php echo htmlspecialchars($brand['brand']); ?>
                </a>
              <?php endforeach; ?>
            </div>
          </div>
          <a href="compare.php" class="nav-link">Compare</a>
          <a href="community.php" class="nav-link">Community</a>
          <a href="forum.php" class="nav-link">Forum</a>
          <a href="survey.php" class="nav-link">Survey</a>
          <a href="about.php" class="nav-link">About</a>
          <a href="support.php" class="nav-link">Support</a>
        </div>
        <div class="nav-right">
          <?php if (isset($_SESSION['user_id'])): ?>
            <?php if ($_SESSION['user_role'] === 'admin'): ?>
              <a href="dev.php" class="nav-link" id="admin-btn">Dev Dashboard</a>
              <a href="#" class="nav-link" id="logout-btn">Logout</a>
            <?php elseif ($_SESSION['user_role'] === 'user'): ?>
              <a href="#" class="nav-link cart-btn" id="cart-btn-desktop">Cart</a>
              <a href="profile.php" class="nav-link" id="profile-btn-mobile">Profile</a>
              <a href="orders.php" class="nav-link" id="orders-btn-mobile">Orders</a>
              <a href="#" class="nav-link" id="logout-btn">Logout</a>
            <?php endif; ?>
          <?php else: ?>
            <a href="register.php" class="nav-link register-btn" id="register-btn-desktop">Register</a>
            <a href="login.php" class="nav-link login-btn" id="login-btn-desktop">Login</a>
          <?php endif; ?>
        </div>

      </div>
    </div>

    <!-- Mobile Navigation -->
    <div class="mobile-nav-container">
      <div class="mobile-header">
        <a href="index.php" class="mobile-logo" aria-label="PRISM Home">
          <span class="brand-mark">PRISM</span>
        </a>
        <div class="menu-toggle" id="mobile-menu">
          <span class="bar"></span>
          <span class="bar"></span>
          <span class="bar"></span>
        </div>
      </div>
      <div class="nav-links mobile-nav" id="mobile-nav-links">
        <a href="index.php" class="nav-link">Home</a>
        <div class="mobile-brands">
          <?php foreach ($brands as $brand): ?>
            <a href="brands.php?brand=<?php echo urlencode($brand['brand']); ?>" class="nav-link">
              <?php echo htmlspecialchars($brand['brand']); ?>
            </a>
          <?php endforeach; ?>
        </div>
        <a href="compare.php" class="nav-link">Compare</a>
        <a href="community.php" class="nav-link">Community</a>
        <a href="forum.php" class="nav-link">Forum</a>
        <a href="survey.php" class="nav-link">Survey</a>
        <a href="about.php" class="nav-link">About</a>
        <a href="support.php" class="nav-link">Support</a>
        <?php if (isset($_SESSION['user_id'])): ?>
          <?php if ($_SESSION['user_role'] === 'admin'): ?>
            <a href="dev.php" class="nav-link" id="admin-btn">Dev Dashboard</a>
            <a href="logout.php" class="nav-link" id="logout-btn">Logout</a>
          <?php elseif ($_SESSION['user_role'] === 'user'): ?>
            <a href="#" class="nav-link cart-btn" id="cart-btn-mobile">Cart</a>
            <a href="profile.php" class="nav-link" id="profile-btn-mobile">Profile</a>
            <a href="orders.php" class="nav-link" id="orders-btn-mobile">Orders</a>
            <a href="logout.php" class="nav-link" id="logout-btn">Logout</a>
          <?php endif; ?>
        <?php else: ?>
          <a href="register.php" class="nav-link register-btn" id="register-btn-mobile">Register</a>
          <a href="login.php" class="nav-link login-btn" id="login-btn-mobile">Login</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>