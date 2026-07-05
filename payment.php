<?php
require __DIR__ . "/config.php";
require __DIR__ . "/vendor/autoload.php";
require __DIR__ . "/cartFunctions.php";
require __DIR__ . "/error_helper.php";
require_once "session_manager.php";

$hasError = false;
$errorMessage = "";

try {
    $userID = $_SESSION['user_id'] ?? null;
    if (!$userID) {
        throw new Exception("You must be logged in to proceed with payment.");
    }

    $discount = $_SESSION['discount'] ?? 0;
    $pointsUsed = $_SESSION['points_used'] ?? 0;
    $shipping_address = $_SESSION['shipping_address'] ?? null;
    $cartItems = $_SESSION['cart_items'] ?? [];
    $subtotal = $_SESSION['subtotal'] ?? 0;
    $tax = $_SESSION['tax'] ?? 0;
    $total = $_SESSION['total'] ?? 0;
    $Shipping_fee = $_SESSION['shipping_fee'] ?? 0;
    $duties_fee = $_SESSION['duties_fee'] ?? 0;

    if (empty($cartItems)) {
        die("Your cart is empty.");
    }
    if (!$shipping_address) {
        die("Error: Shipping address is missing.");
    }

    // --- STRIPE OR OFFLINE FALLBACK? ---
    if (isStripeConfigured()) {
        // ========== STRIPE PAYMENT FLOW ==========
        \Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);

        $discountInCents = intval($discount * 100);
        $totalPriceInCents = intval($subtotal * 100);

        $line_items = [];
        foreach ($cartItems as $item) {
            $item_total_price_in_cents = intval($item['price'] * 100);
            $item_discount = ($totalPriceInCents > 0)
                ? intval(($item_total_price_in_cents / $totalPriceInCents) * $discountInCents)
                : 0;
            $adjusted_unit_amount = max(0, $item_total_price_in_cents - $item_discount);

            $line_items[] = [
                "quantity" => $item['quantity'],
                "price_data" => [
                    "currency" => "sgd",
                    "unit_amount" => $adjusted_unit_amount,
                    "product_data" => ["name" => $item['model']],
                ],
            ];
        }

        // Add tax, shipping, duties as line items
        $line_items[] = [
            "quantity" => 1,
            "price_data" => [
                "currency" => "sgd",
                "unit_amount" => intval($tax * 100),
                "product_data" => ["name" => "Total Tax"],
            ],
        ];
        $line_items[] = [
            "quantity" => 1,
            "price_data" => [
                "currency" => "sgd",
                "unit_amount" => intval($Shipping_fee * 100),
                "product_data" => ["name" => "Shipping Fee"],
            ],
        ];
        $line_items[] = [
            "quantity" => 1,
            "price_data" => [
                "currency" => "sgd",
                "unit_amount" => intval($duties_fee * 100),
                "product_data" => ["name" => "Duties Fee"],
            ],
        ];

        if ($discount > 0) {
            $line_items[] = [
                "quantity" => 1,
                "price_data" => [
                    "currency" => "sgd",
                    "unit_amount" => 0,
                    "product_data" => [
                        "name" => "Discount (Applied): -S$" . number_format($discount, 2),
                    ],
                ],
            ];
        }

        // Detect HTTPS, honoring a TLS-terminating proxy / load balancer (e.g.
        // an AWS ALB) which forwards the original scheme in X-Forwarded-Proto.
        // Without this, TLS terminated at the ALB makes PHP see plain http and
        // build an http:// success_url, which Stripe may reject or downgrade.
        $forwardedProto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || strtolower(trim(explode(',', $forwardedProto)[0])) === 'https';
        $scheme = $isHttps ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $basePath = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
        $baseUrl = $scheme . '://' . $host . $basePath;
        $successUrl = $baseUrl . "/order_success.php?session_id={CHECKOUT_SESSION_ID}";
        $cancelUrl = $baseUrl . "/index.php";

        $checkout_session = \Stripe\Checkout\Session::create([
            "mode" => "payment",
            "success_url" => $successUrl,
            "cancel_url" => $cancelUrl,
            "line_items" => $line_items,
            "payment_method_types" => ["card", "paynow"],
            "metadata" => [
                'user_id' => $_SESSION['user_id'],
                'shipping_first_name' => $shipping_address['first_name'],
                'shipping_last_name' => $shipping_address['last_name'],
                'shipping_country' => $shipping_address['country'],
                'shipping_address' => $shipping_address['address'],
                'shipping_apartment' => $shipping_address['apartment'] ?? '',
                'shipping_city' => $shipping_address['city'],
                'shipping_state' => $shipping_address['state'] ?? '',
                'shipping_postal_code' => $shipping_address['postal_code'],
                'shipping_phone' => $shipping_address['phone'] ?? '',
                'points_used' => $pointsUsed,
                'subtotal' => $_SESSION['subtotal'],
                'discount' => $_SESSION['discount'],
            ],
            "billing_address_collection" => "required",
        ]);

        // Display summary and redirect
        echo "<h2>Order Summary</h2>";
        echo "<p>Subtotal: S$" . number_format((float)$subtotal, 2) . "</p>";
        echo "<p>Tax: S$" . number_format((float)$tax, 2) . "</p>";
        if ($discount > 0) {
            echo "<p>Discount: -S$" . number_format((float)$discount, 2) . "</p>";
        }
        echo "<p>Total: S$" . number_format((float)$total, 2) . "</p>";

        header("Location: " . $checkout_session->url);
        exit;

    } else {
        // ========== OFFLINE / MOCK PAYMENT FLOW ==========
        // No Stripe key configured — process the order directly without Stripe.
        // This allows the site to function normally for testing/development.
        
        require __DIR__ . "/db.php";
        require __DIR__ . "/db_insert.php";

        $db = Database::getInstance()->getConnection();

        // 1. Insert a mock/completed payment record
        $session_id = 'offline_' . bin2hex(random_bytes(16));
        $customer_email = $_SESSION['user_email'] ?? 'offline@prism.local';
        $payment_status = 'completed';
        $amount_total = floatval($total);
        $currency = 'SGD';
        $payment_intent = 'offline_' . bin2hex(random_bytes(8));
        $created_at = date("Y-m-d H:i:s");

        $payment_id = insertPayment(
            $db, $userID, $session_id, $customer_email,
            $payment_status, $amount_total, $currency,
            $payment_intent, $created_at
        );
        if (!$payment_id) {
            throw new Exception("Failed to create payment record.");
        }

        // 2. Insert shipping address
        $shipping_address_id = insertAddress(
            $db, $userID,
            $shipping_address['first_name'],
            $shipping_address['last_name'],
            $shipping_address['country'],
            $shipping_address['address'],
            $shipping_address['apartment'] ?? '',
            $shipping_address['city'],
            $shipping_address['state'] ?? '',
            $shipping_address['postal_code'],
            $shipping_address['phone'] ?? '',
            'shipping'
        );
        if (!$shipping_address_id) {
            throw new Exception("Failed to save shipping address.");
        }

        // 3. Insert order
        $order_id = insertOrder($db, $userID, $payment_id, $shipping_address_id);
        if (!$order_id) {
            throw new Exception("Failed to create order.");
        }

        // 4. Insert order details for each cart item
        foreach ($cartItems as $item) {
            $order_details_id = insertOrderDetails(
                $db, $order_id, $item['product_id'],
                $item['quantity'], $shipping_address_id, null
            );
            if (!$order_details_id) {
                error_log("Failed to insert order details for product ID: " . $item['product_id']);
            }
        }

        // 5. Update user points
        $subtotal_val = floatval(str_replace(',', '', $_SESSION['subtotal'] ?? 0));
        $discount_val = floatval($_SESSION['discount'] ?? 0);
        $points_earned = floor(($subtotal_val - $discount_val) / 100);
        $net_points = $points_earned - intval($pointsUsed);
        updateUserPoints($db, $userID, $net_points);

        // 6. Clear cart session and redirect to success
        unset($_SESSION['cart_items']);
        unset($_SESSION['shipping_address']);
        unset($_SESSION['discount']);
        unset($_SESSION['points_used']);
        unset($_SESSION['subtotal']);
        unset($_SESSION['tax']);
        unset($_SESSION['shipping_fee']);
        unset($_SESSION['duties_fee']);
        unset($_SESSION['total']);

        // Redirect to order_success with our offline session_id
        header("Location: order_success.php?session_id=" . urlencode($session_id));
        exit;
    }

} catch (\Stripe\Exception\ApiErrorException $e) {
    $hasError = true;
    $errorMessage = "There was an issue with the payment processor. Please try again later.";
    error_log("Stripe API Error: " . $e->getMessage());
} catch (Exception $e) {
    $hasError = true;
    error_log("Payment Error: " . $e->getMessage());
    $errorMessage = safeErrorMessage($e);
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
            alert("Error: <?php echo addslashes($errorMessage); ?>");
            window.location.href = "checkout.php";
        </script>
    </body>
    </html>
    <?php
}
?>
