<?php
/**
 * Stripe Webhook Handler
 * Only processes webhooks if Stripe is configured.
 * If Stripe is not configured, webhook calls are silently ignored.
 */
require_once "session_manager.php";
require __DIR__ . "/config.php";

// If Stripe is not configured, this webhook endpoint is not active
if (!isStripeConfigured()) {
    http_response_code(200);
    echo json_encode(['status' => 'skipped', 'message' => 'Webhook not active.']);
    exit;
}

try {
    require __DIR__ . "/vendor/autoload.php";
    require __DIR__ . "/db.php"; 
    require __DIR__ . "/db_insert.php";
    require_once "get_cart.php";

    $db = Database::getInstance()->getConnection();

    \Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);

    $payload = @file_get_contents('php://input');

    // Verify the call genuinely came from Stripe. Without this, anyone who knows
    // the URL could POST a fake 'checkout.session.completed' and create paid
    // orders for free. Fail closed: if Stripe is configured but the signing
    // secret isn't, refuse to process rather than trusting an unverified payload.
    if (STRIPE_WEBHOOK_SECRET === '') {
        error_log("Webhook rejected: STRIPE_WEBHOOK_SECRET is not set. Set it in /var/www/html/.env before accepting live webhooks.");
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => 'Unable to process webhook.']);
        exit;
    }

    $sigHeader = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';
    try {
        \Stripe\Webhook::constructEvent($payload, $sigHeader, STRIPE_WEBHOOK_SECRET);
    } catch (\UnexpectedValueException $e) {
        error_log("Webhook: invalid payload");
        http_response_code(400);
        exit;
    } catch (\Stripe\Exception\SignatureVerificationException $e) {
        error_log("Webhook: signature verification failed");
        http_response_code(400);
        exit;
    }

    $event = json_decode($payload, true);

    if (!$event) {
        throw new Exception("Invalid payload received");
    }

    $userID = $event['data']['object']['metadata']['user_id'] ?? null;
    if (!$userID) {
        error_log("User ID not found in Stripe metadata.");
        die("User ID not found.");
    }

    $cartItems = retrieveCartDetails($userID);
    if (empty($cartItems)) {
        error_log("Cart is empty for user ID: " . $userID);
        die("Cart is empty.");
    }

    if ($event['type'] === 'checkout.session.completed') {
        $session = $event['data']['object'];
        $userID = $session['metadata']['user_id'] ?? null;

        $shipping_address = [
            'first_name' => $session['metadata']['shipping_first_name'] ?? null,
            'last_name' => $session['metadata']['shipping_last_name'] ?? null,
            'country' => $session['metadata']['shipping_country'] ?? null,
            'address' => $session['metadata']['shipping_address'] ?? null,
            'apartment' => $session['metadata']['shipping_apartment'] ?? null,
            'city' => $session['metadata']['shipping_city'] ?? null,
            'state' => $session['metadata']['shipping_state'] ?? null,
            'postal_code' => $session['metadata']['shipping_postal_code'] ?? null,
            'phone' => $session['metadata']['shipping_phone'] ?? null,
        ];

        $billing_info = $session['customer_details']['address'] ?? null;
        $billing_address = null;
        if ($billing_info) {
            $billing_address = [
                'first_name' => $session['customer_details']['name'] ?? null,
                'last_name' => null,
                'country' => $billing_info['country'] ?? null,
                'address' => $billing_info['line1'] ?? null,
                'apartment' => $billing_info['line2'] ?? null,
                'city' => $billing_info['city'] ?? null,
                'state' => $billing_info['state'] ?? null,
                'postal_code' => $billing_info['postal_code'] ?? null,
                'phone' => $session['customer_details']['phone'] ?? null,
            ];
        }

        $shipping_address_id = insertAddress(
            $db, $userID,
            $shipping_address['first_name'], $shipping_address['last_name'],
            $shipping_address['country'], $shipping_address['address'],
            $shipping_address['apartment'], $shipping_address['city'],
            $shipping_address['state'], $shipping_address['postal_code'],
            $shipping_address['phone'], 'shipping'
        );
        if (!$shipping_address_id) {
            error_log("Failed to insert shipping address.");
        }

        $billing_address_id = null;
        if ($billing_address) {
            $billing_address_id = insertAddress(
                $db, $userID,
                $billing_address['first_name'], $billing_address['last_name'],
                $billing_address['country'], $billing_address['address'],
                $billing_address['apartment'], $billing_address['city'],
                $billing_address['state'], $billing_address['postal_code'],
                $billing_address['phone'], 'billing'
            );
            if (!$billing_address_id) {
                error_log("Failed to insert billing address.");
            }
        }

        $session_id = $session['id'];
        $customer_email = $session['customer_details']['email'] ?? null;
        $payment_status = $session['payment_status'];
        $amount_total = $session['amount_total'] / 100;
        $currency = strtoupper($session['currency']);
        $payment_intent = $session['payment_intent'];
        $created_at = date("Y-m-d H:i:s", $session['created']);

        $payment_id = insertPayment(
            $db, $userID, $session_id, $customer_email,
            $payment_status, $amount_total, $currency,
            $payment_intent, $created_at
        );

        if ($payment_id) {
            http_response_code(200);
        } else {
            error_log("Failed to insert payment details.");
            http_response_code(500);
        }

        // Generate order number and insert order
        $order_num = random_int(100000, 999999);
        
        $stmt_order = $db->prepare(
            "INSERT INTO orders (user_id, payment_id, order_address_id, order_num) VALUES (?, ?, ?, ?)"
        );
        $stmt_order->bind_param("iiii", $userID, $payment_id, $shipping_address_id, $order_num);
        if ($stmt_order->execute()) {
            $order_id = $stmt_order->insert_id;
            error_log("Order inserted successfully with ID: " . $order_id);
            
            foreach ($cartItems as $item) {
                $product_id = $item['product_id'];
                $order_quantity = $item['quantity'];
                $order_details_id = insertOrderDetails(
                    $db, $order_id, $product_id, $order_quantity,
                    $shipping_address_id, $billing_address_id
                );
                if (!$order_details_id) {
                    error_log("Failed to insert order details for product ID: " . $product_id);
                }
            }

            // Calculate and update points
            $subtotal = (float) str_replace(',', '', $session['metadata']['subtotal'] ?? 0);
            $discount = (float) ($session['metadata']['discount'] ?? 0);
            $points_earned = floor(($subtotal - $discount) / 100);
            $points_used = (int) ($session['metadata']['points_used'] ?? 0);
            $net_points = $points_earned - $points_used;
            updateUserPoints($db, $userID, $net_points);
        } else {
            error_log("Failed to insert order: " . $stmt_order->error);
        }
        $stmt_order->close();

    } else {
        http_response_code(400);
        error_log("Unhandled event: " . $event['type']);
    }

} catch (Exception $e) {
    error_log("Webhook Error: " . $e->getMessage());
    if (isset($db) && $db instanceof mysqli && !$db->connect_error) {
        $db->rollback();
    }
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'An error occurred processing the webhook']);
}
?>
