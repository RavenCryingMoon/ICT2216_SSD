<?php
include_once "vieworders.php";
//$userID = $_SESSION['user_id'] ?? null;

$userID = 2; //Hardcoded for testing

if($userID) {
    $orders = viewallorders($userID);
} else {
    $orders = [];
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
    <?php include "inc/cart.php"; ?>
    <?php include "inc/banner.php"; ?>
    <?php include "inc/nav.php"; ?>
    <?php include "inc/register.php"; ?>
    <?php include "inc/login.php"; ?>

    <div class="orders-container">
        <h1>Order History</h1>
        <div class="orders">
            <?php if (!empty($orders)): ?>
                <?php foreach ($orders as $order): ?>
                    <div class="order">
                        <h2>Order #<?php echo htmlspecialchars($order['ordernum']); ?></h2>
                        <p>Order Date: <?php echo htmlspecialchars($order['orderdate']); ?></p>
                        <p>Order Total: $<?php echo htmlspecialchars(number_format($order['orderamt'], 2)); ?></p>
                        <p>Order Status: <?php echo htmlspecialchars($order['orderstatus']); ?></p>
                        <button>View Order</button>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No orders found.</p>
            <?php endif; ?>
        </div>
    </div>

    <?php include "inc/footer.php"; ?>
</body>

</html>