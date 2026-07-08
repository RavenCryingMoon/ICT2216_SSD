<?php
/**
 * Order Success Page
 * Supports both Stripe and offline (mock) payment session IDs.
 * For Stripe: session_id starts with "cs_"
 * For Offline: session_id starts with "offline_"
 */
require_once "session_manager.php";
require __DIR__ . "/config.php";
require __DIR__ . "/db.php";
require __DIR__ . "/error_helper.php";

$hasError = false;
$errorMessage = "";

try {
    if (!isLoggedIn()) {
        throw new Exception("You must be logged in to view this order.");
    }
    $currentUserId = getCurrentUserId();

    $session_id = $_GET['session_id'] ?? null;
    if (!$session_id) {
        throw new Exception("Session ID not provided.");
    }

    $db = Database::getInstance()->getConnection();

    // Query works for both Stripe and offline session_ids.
    // Scoped to the logged-in user so a guessed/leaked session_id can't be
    // used to view another user's order.
    $query = "SELECT o.orderid, o.order_num, o.order_status,
                    a.address, a.city, a.state, a.postal_code, a.country,
                    u.first_name,
                    p.payment_status, p.total_amount AS payment_total
            FROM orders o
            JOIN payments p ON o.payment_id = p.payment_id
            JOIN users u ON o.user_id = u.user_id
            JOIN addresses a ON o.order_address_id = a.address_id
            WHERE p.session_id = ? AND o.user_id = ?";

    $stmt = $db->prepare($query);
    $stmt->bind_param("si", $session_id, $currentUserId);
    $stmt->execute();
    $result = $stmt->get_result();
    $order = $result->fetch_assoc();

    if (!$order) {
        throw new Exception("Order not found.");
    }

    $stmt->close();

    function formatAddress($address, $city, $state, $postal_code, $country) {
        $parts = [];
        if (!empty($address)) $parts[] = htmlspecialchars($address);
        if (!empty($city)) $parts[] = htmlspecialchars($city);
        if (!empty($state)) $parts[] = htmlspecialchars($state);
        if (!empty($postal_code)) $parts[] = htmlspecialchars($postal_code);
        if (!empty($country)) $parts[] = htmlspecialchars($country);
        return implode(", ", $parts);
    }
} catch (Exception $e) {
    $hasError = true;
    error_log("Order Success Error: " . $e->getMessage());
    $errorMessage = safeErrorMessage($e);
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
            alert("Error: <?php echo addslashes($errorMessage); ?>");
            window.location.href = "orders.php";
        </script>
    <?php else: ?>
    <main role="main">
        <div class="container">
            <h1 class="success">&#127881; Order Successful!</h1>
            <p>Thank you, <strong><?php echo htmlspecialchars($order['first_name']); ?></strong>!</p>
            <p>Your order <strong>#<?php echo htmlspecialchars($order['order_num']); ?></strong> has been placed successfully.</p>

            <div class="order-details">
                <h2>Order Summary:</h2>
                <p><strong>Total Price:</strong> $<?php echo number_format($order['payment_total'], 2); ?></p>
                <p><strong>Payment Status:</strong> <?php echo htmlspecialchars(ucfirst($order['payment_status'])); ?></p>
                <p><strong>Shipping Address:</strong><br>
                    <?php echo formatAddress($order['address'], $order['city'], $order['state'], $order['postal_code'], $order['country']); ?>
                </p>
                <p><strong>Status:</strong> <?php echo htmlspecialchars(ucfirst($order['order_status'])); ?></p>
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