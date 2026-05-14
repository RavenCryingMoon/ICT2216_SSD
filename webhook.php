<?php

try {

    // session_start();
    require_once "session_manager.php";
    require __DIR__ . "/vendor/autoload.php";
    require __DIR__ . "/db.php"; 
    require __DIR__ . "/db_insert.php";
    require_once "get_cart.php";

    file_put_contents('logs/get_cart_debug.txt', $cartItems);

    // ini_set('display_errors', 1);
    // ini_set('display_startup_errors', 1);
    // error_reporting(E_ALL);

    $db = Database::getInstance()->getConnection();

    $stripe_secret_key = "sk_test_51HBeR6I1yleQ69t14PIzJOQBEqX7L8lB4rMcbMpHuLgiILuoeyfPN7rilIhjYbA4ChQSTrb2xXVuqwk2eYeIBH6A00oDAwcujK";
    \Stripe\Stripe::setApiKey($stripe_secret_key);

    $payload = @file_get_contents('php://input');
    file_put_contents('logs/stripe_raw_payload.txt', $payload); // Log raw payload for debugging

    $event = json_decode($payload, true);
    file_put_contents('logs/stripe_parsed_payload.txt', print_r($event, true)); // Log parsed payload
    if (!$event) {
        throw new Exception("Invalid payload received");
    }

    $userID = $event['data']['object']['metadata']['user_id'] ?? null;

    if (!$userID) {
        error_log("User ID not found in Stripe metadata.");
        die("User ID not found.");
    }

    // Retrieve cart items for the user
    $cartItems = retrieveCartDetails($userID);

    if (empty($cartItems)) {
        error_log("Cart is empty for user ID: " . $userID);
        die("Cart is empty.");
    }

    if ($event['type'] === 'checkout.session.completed') {
        $session = $event['data']['object'];

        // Retrieve user ID from metadata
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
        
        // Retrieve billing address
        $billing_info = $session['customer_details']['address'] ?? null;
        if ($billing_info) {
            $billing_address = [
                'first_name' => $session['customer_details']['name'] ?? null,
                'last_name' => null, // Stripe does not provide a separate last name field
                'country' => $billing_info['country'] ?? null,
                'address' => $billing_info['line1'] ?? null,
                'apartment' => $billing_info['line2'] ?? null,
                'city' => $billing_info['city'] ?? null,
                'state' => $billing_info['state'] ?? null,
                'postal_code' => $billing_info['postal_code'] ?? null,
                'phone' => $session['customer_details']['phone'] ?? null,
            ];
        } else {
            $billing_address = null;
        }

        file_put_contents('logs/shipping_address_debug.txt', print_r($shipping_address, true));
        // Insert shipping address into the database
        $shipping_address_id = insertAddress(
            $db,
            $userID,
            $shipping_address['first_name'],
            $shipping_address['last_name'],
            $shipping_address['country'],
            $shipping_address['address'],
            $shipping_address['apartment'],
            $shipping_address['city'],
            $shipping_address['state'],
            $shipping_address['postal_code'],
            $shipping_address['phone'],
            'shipping' // Type of address
        );
        
        if (!$shipping_address_id) {
            error_log("Failed to insert shipping address.");
        } else {
            error_log("Shipping address inserted with ID: " . $shipping_address_id);
        }
        
        // Insert billing address into the database
        if ($billing_address) {
            $billing_address_id = insertAddress(
                $db,
                $userID,
                $billing_address['first_name'],
                $billing_address['last_name'],
                $billing_address['country'],
                $billing_address['address'],
                $billing_address['apartment'],
                $billing_address['city'],
                $billing_address['state'],
                $billing_address['postal_code'],
                $billing_address['phone'],
                'billing' // Type of address
            );
        
            if (!$billing_address_id) {
                error_log("Failed to insert billing address.");
            }
        }

        // Extract necessary details
        $session_id = $session['id'];
        $customer_email = $session['customer_details']['email'] ?? null;
        $payment_status = $session['payment_status'];
        $amount_total = $session['amount_total'] / 100; // Convert cents to dollars
        $currency = strtoupper($session['currency']);
        $payment_intent = $session['payment_intent'];
        $created_at = date("Y-m-d H:i:s", $session['created']);

        error_log("Session ID Before Insert: " . $session_id);
        file_put_contents('logs/debug_session_id.txt', "Session ID: " . $session_id . "\n", FILE_APPEND);


        $payment_id = insertPayment($db, $userID, $session_id,  $customer_email, $payment_status, $amount_total, $currency, $payment_intent, $created_at);

        if ($payment_id) {
            http_response_code(200); // Success
        } else {
            error_log("Failed to insert payment details.");
            http_response_code(500); // Internal Server Error
        }

        
        $order_id = insertOrder($db, $userID, $payment_id, $shipping_address_id, $order_num);
        if (!$order_id) {
            error_log("Failed to insert order.");
        } else {
            error_log("Order inserted successfully with ID: " . $order_id);
        }

        foreach ($cartItems as $item) {
            $product_id = $item['product_id'];
            $order_quantity = $item['quantity'];
        
            $order_details_id = insertOrderDetails($db, $order_id, $product_id, $order_quantity, $shipping_address_id, $billing_address_id);
        
            if (!$order_details_id) {
                error_log("Failed to insert order details for product ID: " . $product_id);
            } else {
                // // Clear the cart for the user
                // $clear_cart_query = "DELETE FROM cart WHERE user_id = ?";
                // $clear_cart_stmt = $db->prepare($clear_cart_query);
                // $clear_cart_stmt->bind_param("i", $userID);
                // if ($clear_cart_stmt->execute()) {
                //     error_log("Cart cleared for user ID: " . $userID);
                // } else {
                //     error_log("Failed to clear cart for user ID: " . $userID);
                // }
                error_log("Order details inserted successfully with ID: " . $order_details_id);
            }
        }

        // Calculate points earned based on the subtotal (excluding tax and shipping fees)
        $subtotal = $session['metadata']['subtotal'] ?? 0; // Subtotal of product prices
        $discount = $session['metadata']['discount'] ?? 0;
        // Ensure subtotal is numeric
        $subtotal = (float) str_replace(',', '', $subtotal);
        $points_earned = floor(($subtotal - $discount) / 100); // 1 point for every $100 spent
        $points_used = $session['metadata']['points_used'] ?? 0;
        

        // Calculate net points (earned - used)
        $net_points = $points_earned - $points_used;

        file_put_contents('logs/webhook_user_points_log.txt', "subtotal: " . $subtotal . "\npoints earned: " . $points_earned . "\npoints used: " . $points_used . "\nnet points: " . $net_points);


        // Update user's points in the database
        if (updateUserPoints($db, $userID, $net_points)) {
            error_log("User points updated successfully. Points earned: $points_earned, Points used: $points_used");
        } else {
            error_log("Failed to update user points.");
        }

    } else {
        http_response_code(400); // Unrecognized event
        error_log("Unhandled event: " . $event['type']);
    }

} catch (Exception $e) {
    // Log the error
    error_log("Webhook Error: " . $e->getMessage());
    
    // Rollback transaction if started
    if (isset($db) && $db instanceof mysqli && !$db->connect_error) {
        $db->rollback();
    }
    
    // Return error response (webhook doesn't need alerts since it's for backend)
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'An error occurred processing the webhook']);
}

?>
