<?php
require_once "session_manager.php";

include_once "vieworders.php";

// Securely retrieve user ID from session
$userID = $_SESSION['user_id'] ?? null;

// Initialize variables
$orders = [];
$errorMsg = "";
$success = false;

// Retrieve orders if user is logged in
if ($userID) {
    $orders = viewallorders($userID);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <?php include "inc/head.php"; ?>
    <link rel="stylesheet" href="css/main.css">
    <link rel="stylesheet" href="css/orders.css">
</head>

<body>
    <?php include "inc/nav.php"; ?>
    <main class="orders-container">
        <?php include "inc/banner.php"; ?>
        <?php include "inc/register.php"; ?>
        <?php include "inc/login.php"; ?>
        <?php include "inc/cart.php"; ?>
        <h1>Order History</h1>

        <?php if (!empty($errorMsg)): ?>
            <div class="error-message" role="alert">
                <?php echo htmlspecialchars($errorMsg); ?>
            </div>
        <?php endif; ?>

        <div class="orders">
            <?php if (!empty($orders)): ?>
                <?php foreach ($orders as $order): ?>
                    <article class="order">
                        <h2>Order #<?php echo htmlspecialchars($order['ordernum']); ?></h2>
                        <p>Order Date: <?php echo htmlspecialchars($order['orderdate']); ?></p>
                        <p>Order Total: $<?php echo htmlspecialchars(number_format($order['orderamt'], 2)); ?></p>
                        <p>Order Status: <?php echo htmlspecialchars($order['order_status']); ?></p>

                        <!-- Pass the order number as a parameter to ordersdetail.php -->
                        <button
                            onclick="location.href='ordersdetail.php?ordernum=<?php echo urlencode($order['ordernum']); ?>'">View
                            Order</button>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <section>
                    <h2>Start shopping <a href="index.php">here</a> or register/login to view orders.</h2>
                </section>
            <?php endif; ?>
        </div>
    </main>
    <?php include "inc/footer.php"; ?>
</body>

</html>