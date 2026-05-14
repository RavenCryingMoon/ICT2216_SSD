<?php
require __DIR__ . "/vendor/autoload.php";
require __DIR__ . "/db.php";

// Start the session to retrieve user and shipping info
// session_start();
require_once "session_manager.php";

$stripe_secret_key = "sk_test_51HBeR6I1yleQ69t14PIzJOQBEqX7L8lB4rMcbMpHuLgiILuoeyfPN7rilIhjYbA4ChQSTrb2xXVuqwk2eYeIBH6A00oDAwcujK";
\Stripe\Stripe::setApiKey($stripe_secret_key);

// Fetch the session ID from the query parameter passed by Stripe
$session_id = $_GET['session_id'] ?? null;

if ($session_id) {
    try {
        // Retrieve the session from Stripe
        $session = \Stripe\Checkout\Session::retrieve($session_id);

        // Check if the payment status is successful
        if ($session->payment_status == 'paid') {
            // Retrieve the shipping info from the session
            $shippingInfo = $_SESSION['shipping_info'] ?? null;

            if ($shippingInfo) {
                // Calculate total price
                $total_price = 0;
                foreach ($_SESSION['cart'] as $item) {
                    $total_price += $item['total_price'];
                }

                // Save the order in the database
                $query = "INSERT INTO orders (user_id, first_name, last_name, country, address, city, state, postal_code, phone, total_price) 
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

                $stmt = $db->prepare($query);
                $stmt->bind_param("issssssssi", $_SESSION['user_id'], $shippingInfo['first_name'], $shippingInfo['last_name'], $shippingInfo['country'],
                                  $shippingInfo['address'], $shippingInfo['city'], $shippingInfo['state'], $shippingInfo['postal_code'], 
                                  $shippingInfo['phone'], $total_price);
                $stmt->execute();

                // Clear the session data (optional, after saving order)
                unset($_SESSION['shipping_info']);
                unset($_SESSION['cart']);  // Optionally clear the cart if order is placed

                // Redirect to an order success page
                header("Location: order_success.php");
                exit();
            } else {
                // Handle case where shipping info is not available
                die("Shipping information not available.");
            }
        } else {
            // Handle failed payment
            die("Payment was not successful.");
        }
    } catch (\Stripe\Exception\ApiErrorException $e) {
        // Handle Stripe API error
        die("Error fetching Stripe session: " . $e->getMessage());
    }
} else {
    die("Session ID not provided.");
}
?>
