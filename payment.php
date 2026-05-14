<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require __DIR__ . "/vendor/autoload.php";
require __DIR__ . "/db.php";

$stripe_secret_key = "sk_test_51HBeR6I1yleQ69t14PIzJOQBEqX7L8lB4rMcbMpHuLgiILuoeyfPN7rilIhjYbA4ChQSTrb2xXVuqwk2eYeIBH6A00oDAwcujK";

\Stripe\Stripe::setApiKey($stripe_secret_key);

// Get cart items from cart.php (assuming you store them in session or pass them)
session_start();

$userID = $_SESSION['user_id'] ?? null;
if($userID) {
    $cart_items = retrieveCartDetails($userID);
}
else {
    $cart_items = $_SESSION['cart'] ?? [];
}

if (empty($cart_items)) {
    die("Your cart is empty.");
}

// Debugging output
echo "<pre>";
print_r($cart_items);
echo "</pre>";

$line_items = [];
foreach ($cart_items as $item) {
    $line_items[] = [
        "quantity" => $item['quantity'],
        "price_data" => [
            "currency" => "sgd",
            "unit_amount" => intval($item['product_price'] * 100), // Convert to integer
            "product_data" => [
                "name" => $item['product_name'],
            ],
        ],
    ];
}

$checkout_session = \Stripe\Checkout\Session::create([
    "mode" => "payment",
    "success_url" => "http://35.212.179.73/success_payment.php",
    "cancel_url" => "http://35.212.179.73/index.php",
    "line_items" => $line_items,
    "payment_method_types" => ["card", "paynow"]
]);

// Redirect to Stripe Checkout
header("Location: " . $checkout_session->url);
exit;

?>