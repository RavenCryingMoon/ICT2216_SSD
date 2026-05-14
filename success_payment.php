<?php
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);

require __DIR__ . "/vendor/autoload.php";
require __DIR__ . "/db.php";
require_once "session_manager.php";
// session_start();

$db = Database::getInstance()->getConnection();

$stripe_secret_key = "sk_test_51HBeR6I1yleQ69t14PIzJOQBEqX7L8lB4rMcbMpHuLgiILuoeyfPN7rilIhjYbA4ChQSTrb2xXVuqwk2eYeIBH6A00oDAwcujK";
\Stripe\Stripe::setApiKey($stripe_secret_key);

$session_id = $_GET['session_id'] ?? null;

if (!$session_id) {
    die("Session ID not provided.");
}

if (!isset($_SESSION['user_id'])) {
    die("Error: User is not logged in.");
}

$user_id = $_SESSION['user_id'];  // Get user_id from session
echo "<pre>";
echo "User ID: " . $_SESSION['user_id'];
echo "</pre>";

try {
    // Retrieve Stripe session
    $session = \Stripe\Checkout\Session::retrieve($session_id);

    if ($session->payment_status !== 'paid') {
        die("Payment was not successful.");
    }

    // Retrieve payment intent
    $paymentIntent = \Stripe\PaymentIntent::retrieve($session->payment_intent);
    // Check if shipping information is available
    $shippingInfo = $paymentIntent['shipping'] ?? null;

    $maxRetries = 5; // Number of retries
    $retryDelay = 4; // Delay in seconds between retries
    $payment_id = null;

    for ($i = 0; $i < $maxRetries; $i++) {
        $payment_query = "SELECT payment_id FROM payments WHERE session_id = ?";
        $payment_stmt = $db->prepare($payment_query);
        $payment_stmt->bind_param("s", $session_id);
        $payment_stmt->execute();
        $payment_result = $payment_stmt->get_result();

        if ($payment_result->num_rows > 0) {
            $payment_record = $payment_result->fetch_assoc();
            $payment_id = $payment_record['payment_id'];
            break; // Exit the loop if payment record is found
        }

        // Wait before retrying
        sleep($retryDelay);
    }

    if (!$payment_id) {
        die("Payment record not found. The webhook may not have processed yet.");
    }

    echo "<pre>";
    print_r($session_id);  // Check the shipping information array
    echo "</pre>";

    echo "<pre>";
    print_r($shippingInfo);  // Check the shipping information array
    echo "</pre>";

    echo "<pre>";
    print_r($payment_record);  // Check the shipping information array
    echo "</pre>";


    if ($shippingInfo) {
    
        // Calculate total price (if not already calculated)
        $total_price = 0;
        foreach ($_SESSION['cart'] as $item) {
            $total_price += $item['total_price'];
        }
    
        $order_num = random_int(100000, 999999);
        // Save order in the orders table
        $order_query = "INSERT INTO orders (user_id, payment_id, order_address_id, order_num) 
                        VALUES (?, ?, ?, ?)";
        $order_stmt = $db->prepare($order_query);
        $order_stmt->bind_param("iiii", $user_id, $payment_id, $address_id, $order_num);
    
        if ($order_stmt->execute()) {
            if ($order_stmt->affected_rows > 0) {
                $_SESSION['order_id'] = $order_stmt->insert_id; // Store order ID in session
            }
            // Clear cart and session after order is saved
            unset($_SESSION['cart']);
            header("Location: order_success.php");
            exit();
        } else {
            die("Error saving order: " . $order_stmt->error);
        }
    } else {
        die("Shipping information not available.");
    }


} catch (\Stripe\Exception\ApiErrorException $e) {
    die("Stripe API error: " . $e->getMessage());
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}
?>
