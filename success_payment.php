<?php
/**
 * Success payment handler for Stripe flow ONLY.
 * This file is called by Stripe redirect after checkout.session.completed.
 * It retrieves the session from Stripe and verifies payment.
 * 
 * For offline/mock payments, see order_success.php which handles both flows.
 */
require __DIR__ . "/config.php";
require __DIR__ . "/vendor/autoload.php";
require __DIR__ . "/db.php";
require_once "session_manager.php";

// If Stripe is not configured, redirect to orders page
if (!isStripeConfigured()) {
    header("Location: orders.php");
    exit;
}

$db = Database::getInstance()->getConnection();

\Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);

$session_id = $_GET['session_id'] ?? null;
if (!$session_id) {
    die("Session ID not provided.");
}

if (!isset($_SESSION['user_id'])) {
    die("Error: User is not logged in.");
}

$user_id = $_SESSION['user_id'];

try {
    $session = \Stripe\Checkout\Session::retrieve($session_id);
    if ($session->payment_status !== 'paid') {
        die("Payment was not successful.");
    }

    // Wait for webhook to process, with retries
    $maxRetries = 5;
    $retryDelay = 4;
    $payment_id = null;

    for ($i = 0; $i < $maxRetries; $i++) {
        $payment_stmt = $db->prepare("SELECT payment_id FROM payments WHERE session_id = ?");
        $payment_stmt->bind_param("s", $session_id);
        $payment_stmt->execute();
        $payment_result = $payment_stmt->get_result();

        if ($payment_result->num_rows > 0) {
            $payment_record = $payment_result->fetch_assoc();
            $payment_id = $payment_record['payment_id'];
            break;
        }
        sleep($retryDelay);
    }

    if (!$payment_id) {
        die("Payment record not found. The webhook may not have processed yet.");
    }

    // Redirect to order_success to display the confirmation
    header("Location: order_success.php?session_id=" . urlencode($session_id));
    exit;

} catch (\Stripe\Exception\ApiErrorException $e) {
    error_log("success_payment: Stripe API error: " . $e->getMessage());
    die("An error occurred while confirming your payment. Please try again later.");
} catch (Exception $e) {
    error_log("success_payment: " . $e->getMessage());
    die("An error occurred. Please try again later.");
}
?>
