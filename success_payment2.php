<?php
/**
 * Alternative success payment handler (legacy).
 * Uses Stripe to verify session, then redirects to order_success.
 */
require __DIR__ . "/config.php";
require __DIR__ . "/vendor/autoload.php";
require __DIR__ . "/db.php";
require_once "session_manager.php";

if (!isStripeConfigured()) {
    header("Location: orders.php");
    exit;
}

\Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);

$session_id = $_GET['session_id'] ?? null;
if ($session_id) {
    try {
        $session = \Stripe\Checkout\Session::retrieve($session_id);
        if ($session->payment_status == 'paid') {
            $shippingInfo = $_SESSION['shipping_info'] ?? null;

            if ($shippingInfo) {
                $total_price = 0;
                foreach ($_SESSION['cart'] as $item) {
                    $total_price += $item['total_price'];
                }

                $db = Database::getInstance()->getConnection();
                $query = "INSERT INTO orders (user_id, first_name, last_name, country, address, city, state, postal_code, phone, total_price) 
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $db->prepare($query);
                $stmt->bind_param(
                    "issssssssi",
                    $_SESSION['user_id'],
                    $shippingInfo['first_name'],
                    $shippingInfo['last_name'],
                    $shippingInfo['country'],
                    $shippingInfo['address'],
                    $shippingInfo['city'],
                    $shippingInfo['state'],
                    $shippingInfo['postal_code'],
                    $shippingInfo['phone'],
                    $total_price
                );
                $stmt->execute();

                unset($_SESSION['shipping_info']);
                unset($_SESSION['cart']);

                header("Location: order_success.php");
                exit;
            } else {
                die("Shipping information not available.");
            }
        } else {
            die("Payment was not successful.");
        }
    } catch (\Stripe\Exception\ApiErrorException $e) {
        error_log("success_payment2: Stripe API error: " . $e->getMessage());
        die("An error occurred while confirming your payment. Please try again later.");
    }
} else {
    die("Session ID not provided.");
}
?>
