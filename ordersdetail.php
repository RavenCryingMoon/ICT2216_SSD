<?php
//session_start(); // Start session to access user ID
require_once "session_manager.php";
include_once "viewordersdetail.php";

// Securely retrieve user ID from session
$userID = $_SESSION['user_id'] ?? null;

// Get the specific order number from the URL
$orderNum = $_GET['ordernum'] ?? null;

// Initialize variables
$ordersdetail = [];
$errorMsg = "";
$success = false;

// Retrieve order details if user is logged in and order number is provided
if ($userID && $orderNum) {
    $ordersdetail = viewordersdetail($userID, $orderNum);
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
    <header>
        <?php include "inc/banner.php"; ?>
        <?php include "inc/nav.php"; ?>
    </header>

    <?php include "inc/cart.php"; ?>
    <?php include "inc/register.php"; ?>
    <?php include "inc/login.php"; ?>
    
    <main class="orders-container">
        <h1>Order Details</h1>

        <div class="orders">
            <?php if (!empty($ordersdetail)): ?>
                <?php 
                // Get the first order item to display order summary information
                $firstItem = reset($ordersdetail); 
                ?>
                <div class="order">
                    <div class="order-header">
                        <h2 class="order-title">Order #<?php echo htmlspecialchars($firstItem['ordernum']); ?></h2>
                        <div class="order-nav">
                            <button onclick='location.href="orders.php"'>Return to Orders</button>
                        </div>
                    </div>
                    
                    <div class="order-info">
                        <p><strong>Customer Email:</strong> <?php echo htmlspecialchars($firstItem['customer_email']); ?></p>
                        <p><strong>Order Total:</strong> $<?php echo htmlspecialchars(number_format($firstItem['orderamt'], 2)); ?></p>
                        <p><strong>Order Date:</strong> <?php echo htmlspecialchars($firstItem['orderdate']); ?></p>
                        <p><strong>Shipping Address:</strong> <?php echo htmlspecialchars($firstItem['shipping_address']); ?></p>
                        <p><strong>Billing Address:</strong> <?php echo htmlspecialchars($firstItem['billing_address']); ?></p>                        
                        <p>
                            <strong>Order Status:</strong> 
                            <span class="order-status <?php echo htmlspecialchars('status-' . strtolower(str_replace(['...', ' '], ['', '-'], $firstItem['order_status']))); ?>">
                                <?php echo htmlspecialchars($firstItem['order_status']); ?>
                            </span>
                        </p>
                    </div>
                </div>
                
                <h3>Ordered Items</h3>
                <?php foreach ($ordersdetail as $order): ?>
                    <div class="order">
                        <div class="order-details">
                            <div class="product-details">
                                <img class="product-image" src="<?php echo htmlspecialchars($order['imageurl']); ?>"
                                    alt="<?php echo htmlspecialchars($order['model']); ?>">
                                
                                <div class="product-info">
                                    <p><strong>Model:</strong> <?php echo htmlspecialchars($order['model']); ?></p>
                                    <p><strong>Brand:</strong> <?php echo htmlspecialchars($order['brand']); ?></p>
                                    <p><strong>Price:</strong> $<?php echo htmlspecialchars(number_format($order['price'], 2)); ?></p>
                                    <p><strong>Quantity:</strong> <?php echo htmlspecialchars($order['ordersquantity']); ?></p>
                                </div>
                            </div>
                            
                            <div class="product-specs">
                                <!-- <p><strong>Color:</strong> <?php //echo htmlspecialchars($order['colour']); ?></p>
                                <p><strong>Capacity:</strong> <?php //echo htmlspecialchars($order['capacity']); ?></p> -->
                                <p><strong>Description:</strong> <?php echo htmlspecialchars($order['description']); ?></p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                
            <?php else: ?>
                <section>
                    <div class="order">
                        <?php if (!empty($errorMsg)): ?>
                            <h2 class="error-message">
                                <?php echo htmlspecialchars($errorMsg); ?>
                            </h2>
                        <?php endif; ?>
                        <h2>Please login/make a purchase to view your order</h2>
                        <button onclick="location.href='orders.php'">Return to Orders</button>
                    </div>
                </section>
            <?php endif; ?>
        </div>
    </main>
    
    <?php include "inc/footer.php"; ?>
</body>
</html>