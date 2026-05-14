<?php

// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);
// error_reporting(E_ALL);

$hasError = false;
$errorMessage = "";

try {
    require __DIR__ . "/vendor/autoload.php";
    require __DIR__ . "/cartFunctions.php";
    require_once "session_manager.php";

    // Your Stripe secret key
    $stripe_secret_key = "sk_test_51HBeR6I1yleQ69t14PIzJOQBEqX7L8lB4rMcbMpHuLgiILuoeyfPN7rilIhjYbA4ChQSTrb2xXVuqwk2eYeIBH6A00oDAwcujK";
    \Stripe\Stripe::setApiKey($stripe_secret_key);

    $userID = $_SESSION['user_id'] ?? null;

    if (!$userID) {
        throw new Exception("You must be logged in to proceed with payment.");
    }

    // Retrieve the discount from the session
    $discount = $_SESSION['discount'] ?? 0;

    // Retrieve points used from the session
    $pointsUsed = $_SESSION['points_used'] ?? 0; // Default to 0 if not set

    $shipping_address = $_SESSION['shipping_address'] ?? null;
    $cartItems = $_SESSION['cart_items'] ?? [];
    $subtotal = $_SESSION['subtotal'] ?? 0;
    $tax = $_SESSION['tax'] ?? 0;
    $total = $_SESSION['total'] ?? 0;
    $Shipping_fee = $_SESSION['shipping_fee'];
    $duties_fee = $_SESSION['duties_fee'];

    if (empty($cartItems)) {
        die("Your cart is empty.");
    }

    if (!$shipping_address) {
        die("Error: Shipping address is missing.");
    }

    // Calculate the total discount to subtract from the subtotal
    $discountInCents = intval($discount * 100); // Convert discount to cents

    // Adjust the subtotal by subtracting the discount
    $adjustedSubtotal = intval($subtotal * 100) - $discountInCents;

    // Ensure the adjusted subtotal is not negative
    if ($adjustedSubtotal < 0) {
        $adjustedSubtotal = 0;
    }

    // Create line items for Stripe Checkout (excluding tax initially)
    // Calculate the total price of all items in cents
    $totalPriceInCents = intval($subtotal * 100);

    // Distribute the discount proportionally across all items
    $line_items = [];
    foreach ($cartItems as $item) {
        $item_total_price = $item['price']; // Product price excluding tax
        $item_total_price_in_cents = intval($item_total_price * 100);

        // Calculate the proportional discount for this item
        $item_discount = intval(($item_total_price_in_cents / $totalPriceInCents) * $discountInCents);

        // Adjust the item's unit amount by subtracting the proportional discount
        $adjusted_unit_amount = $item_total_price_in_cents - $item_discount;

        // Ensure the adjusted unit amount is not negative
        if ($adjusted_unit_amount < 0) {
            $adjusted_unit_amount = 0;
        }

        $line_items[] = [
            "quantity" => $item['quantity'],
            "price_data" => [
                "currency" => "sgd",
                "unit_amount" => $adjusted_unit_amount, // Adjusted unit amount
                "product_data" => [
                    "name" => $item['model'], // Product name
                ],
            ],
        ];
    }

    // Add tax as a separate line item
    $line_items[] = [
        "quantity" => 1,
        "price_data" => [
            "currency" => "sgd",
            "unit_amount" => intval($tax * 100), // Convert to integer cents
            "product_data" => [
                "name" => "Total Tax",
            ],
        ],
    ];

    // Add Shipping fee as a separate line item
    $line_items[] = [
        "quantity" => 1,
        "price_data" => [
            "currency" => "sgd",
            "unit_amount" => intval($Shipping_fee*100) , // Shipping fee in cents
            "product_data" => [
                "name" => "Shipping Fee",
            ],
        ],
    ];

    // Add duties fee as a separate line item
    $line_items[] = [
        "quantity" => 1,
        "price_data" => [
            "currency" => "sgd",
            "unit_amount" => intval($duties_fee*100) , // duties fee in cents
            "product_data" => [
                "name" => "Duties Fee",
            ],
        ],
    ];

    // Add Discount as a separate line item (display only, does not affect total)
    if ($discount > 0) {
        $line_items[] = [
            "quantity" => 1,
            "price_data" => [
                "currency" => "sgd",
                "unit_amount" => 0, // Display-only line item
                "product_data" => [
                    "name" => "Discount (Applied): -S$" . number_format($discount, 2), // Label it as a discount
                ],
            ],
        ];
    }

    // Create a Stripe Checkout session
    $checkout_session = \Stripe\Checkout\Session::create([
        "mode" => "payment",
        "success_url" => "https://linkify.zapto.org/order_success.php?session_id={CHECKOUT_SESSION_ID}",
        "cancel_url" => "https://linkify.zapto.org/index.php",
        "line_items" => $line_items,
        "payment_method_types" => ["card", "paynow"],
        "metadata" => [
            'user_id' => $_SESSION['user_id'],
            'shipping_first_name' => $shipping_address['first_name'],
            'shipping_last_name' => $shipping_address['last_name'],
            'shipping_country' => $shipping_address['country'],
            'shipping_address' => $shipping_address['address'],
            'shipping_apartment' => $shipping_address['apartment'],
            'shipping_city' => $shipping_address['city'],
            'shipping_state' => $shipping_address['state'],
            'shipping_postal_code' => $shipping_address['postal_code'],
            'shipping_phone' => $shipping_address['phone'],
            'points_used' => $pointsUsed,
            'subtotal' => $_SESSION['subtotal'],
            'discount' => $_SESSION['discount'],
        ],
        // "shipping_address_collection" => [
        //     "allowed_countries" => ["SG", "US", "CA", "GB"], // Add your supported countries
        // ],
        "billing_address_collection" => "required", // Enable billing address collection
        
    ]);

} catch (\Stripe\Exception\ApiErrorException $e) {
    // Handle Stripe API errors
    $hasError = true;
    $errorMessage = "There was an issue with the payment processor. Please try again later.";
    error_log("Stripe API Error: " . $e->getMessage());
} catch (Exception $e) {
    // Handle other errors
    $hasError = true;
    $errorMessage = $e->getMessage();
    error_log("Payment Error: " . $e->getMessage());
}

// If there's an error, display it
if ($hasError) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <?php include "inc/head.php"; ?>
        <title>Payment Error</title>
    </head>
    <body>
        <script>
            // Show a simple alert with the error message
            alert("Error: <?php echo addslashes($errorMessage); ?>");
            // Redirect to checkout page
            window.location.href = "checkout.php";
        </script>
    </body>
    </html>
    <?php
}

// Display order summary with subtotal, tax, and total
echo "<h2>Order Summary</h2>";
echo "<p>Subtotal: S$" . number_format((float)$subtotal, 2) . "</p>";
echo "<p>Tax: S$" . number_format((float)$tax, 2) . "</p>";
if ($discount > 0) {
    echo "<p>Discount: -S$" . number_format((float)$discount, 2) . "</p>";
}
echo "<p>Total: S$" . number_format((float)$total, 2) . "</p>";

// Redirect to Stripe Checkout page
header("Location: " . $checkout_session->url);
exit;

?>
