<?php
// filepath: d:\SIT\year1\Year_1_tri_2\INF1005_web_system\projvscode2\INF1005-website_proj\order_success.php
require_once "session_manager.php";
require __DIR__ . "/db.php";

// Error flag
$hasError = false;
$errorMessage = "";

try {
    // Check if session_id is provided in the URL
    $session_id = $_GET['session_id'] ?? null;

    if (!$session_id) {
        throw new Exception("Session ID not provided.");
    }

    // Fetch order details from the database
    $db = Database::getInstance()->getConnection();

    $query = "SELECT o.orderid, o.order_status, 
                    a.address, a.city, a.state, a.postal_code, a.country,
                    u.first_name,
                    p.payment_status, p.total_amount AS payment_total
            FROM orders o
            JOIN payments p ON o.payment_id = p.payment_id
            JOIN users u ON o.user_id = u.user_id
            JOIN addresses a ON o.order_address_id = a.address_id
            WHERE p.session_id = ?";

    $stmt = $db->prepare($query);
    $stmt->bind_param("s", $session_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $order = $result->fetch_assoc();

    if (!$order) {
        throw new Exception("Order not found.");
    }

    $stmt->close();

    // Helper function to format the address
    function formatAddress($address, $city, $state, $postal_code, $country) {
        $formatted_address = htmlspecialchars($address);
        if (!empty($city)) {
            $formatted_address .= ", " . htmlspecialchars($city);
        }
        if (!empty($state)) {
            $formatted_address .= ", " . htmlspecialchars($state);
        }
        $formatted_address .= ", " . htmlspecialchars($postal_code);
        $formatted_address .= ", " . htmlspecialchars($country);
        return $formatted_address;
    }
} catch (Exception $e) {
    // Set error flag and message
    $hasError = true;
    $errorMessage = $e->getMessage();
    
    // Log the error for debugging
    error_log("Order Success Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation</title>
    <?php include "inc/head.php"; ?>
    <link rel="stylesheet" href="css/order_success.css">
    <link rel="stylesheet" href="css/main.css">
</head>
<body>
    <header role="banner">
        <?php include "inc/banner.php"; ?>
        <?php include "inc/nav.php"; ?>
    </header>

    <?php if ($hasError): ?>
        <script>
            // Show a simple alert with the error message
            alert("Error: <?php echo addslashes($errorMessage); ?>");
            // Redirect to orders page
            window.location.href = "orders.php";
        </script>
    <?php else: ?>
    <main role="main">
        <div class="container">
            <h1 class="success">🎉 Order Successful!</h1>
            <p>Thank you, <strong><?php echo htmlspecialchars($order['first_name']); ?></strong>!</p>
            <p>Your order <strong>#<?php echo $order['orderid']; ?></strong> has been placed successfully.</p>

            <div class="order-details">
                <h2>Order Summary:</h2>
                <p><strong>Total Price:</strong> $<?php echo number_format($order['payment_total'], 2); ?></p>
                <p><strong>Payment Status:</strong> <?php echo ucfirst($order['payment_status']); ?></p>
                <p><strong>Shipping Address:</strong><br>
                    <?php echo formatAddress($order['address'], $order['city'], $order['state'], $order['postal_code'], $order['country']); ?>
                </p>
                <p><strong>Status:</strong> <?php echo ucfirst($order['order_status']); ?></p>
            </div>

            <nav role="navigation">
                <a href="orders.php" class="button">View Order History</a>
                <a href="index.php" class="button">Continue Shopping</a>
            </nav>
        </div>
    </main>
    <?php endif; ?>
    
    <?php include "inc/footer.php"; ?>
</body>
</html>