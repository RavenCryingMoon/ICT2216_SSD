<?php

function insertPayment($db, $user_id, $session_id, $customer_email, $payment_status, $amount_total, $currency, $payment_intent, $created_at) {
    try {
        // Prepare SQL
        $stmt = $db->prepare("INSERT INTO payments (user_id, session_id, customer_email, payment_status, total_amount, currency, payment_intent, created_at) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        if (!$stmt) {
            $error_message = "Prepare failed: " . $db->error;
            file_put_contents('logs/insert_payment_log.txt', $error_message . "\n", FILE_APPEND);
            throw new Exception($error_message);
        }

        // Bind parameters
        $stmt->bind_param("isssdsss", $user_id, $session_id, $customer_email, $payment_status, $amount_total, $currency, $payment_intent, $created_at);

        // Execute query
        if (!$stmt->execute()) {
            $error_message = "Execute failed: " . $stmt->error;
            file_put_contents('logs/insert_payment_log.txt', $error_message . "\n", FILE_APPEND);
            throw new Exception($error_message);
        }

        // Log success
        file_put_contents('logs/insert_payment_log.txt', "Payment inserted successfully. Payment ID: " . $db->insert_id . "\n", FILE_APPEND);

        return $db->insert_id;

    } catch (Exception $e) {
        $error_message = "Payment Insert Error: " . $e->getMessage();
        file_put_contents('logs/insert_payment_log.txt', $error_message . "\n", FILE_APPEND);
        error_log($error_message);
        return false;
    }
}

function insertAddress($db, $user_id, $first_name, $last_name, $country, $address, $apartment, $city, $state, $postal_code, $phone, $type) {
    try {
        // Prepare SQL
        $stmt = $db->prepare("INSERT INTO addresses (user_id, first_name, last_name, country, address, apartment, city, state, postal_code, phone_number, type) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        if (!$stmt) {
            $error_message = "Prepare failed: " . $db->error;
            file_put_contents('logs/insert_address_log.txt', $error_message . "\n", FILE_APPEND);
            throw new Exception($error_message);
        }

        // Bind parameters
        $stmt->bind_param("issssssssss", $user_id, $first_name, $last_name, $country, $address, $apartment, $city, $state, $postal_code, $phone, $type);

        // Execute query
        if (!$stmt->execute()) {
            $error_message = "Execute failed: " . $stmt->error;
            file_put_contents('logs/insert_address_log.txt', $error_message . "\n", FILE_APPEND);
            throw new Exception($error_message);
        }

        // Log success
        file_put_contents('logs/insert_address_log.txt', "Address inserted successfully. Address ID: " . $db->insert_id . "\n", FILE_APPEND);

        return $db->insert_id;

    } catch (Exception $e) {
        $error_message = "Address Insert Error: " . $e->getMessage();
        file_put_contents('logs/insert_address_log.txt', $error_message . "\n", FILE_APPEND);
        error_log($error_message);
        return false;
    }
}

function insertOrder($db, $user_id, $payment_id, $order_address_id) {
    try {
        // Prepare SQL
        $stmt = $db->prepare("INSERT INTO orders (user_id, payment_id, order_address_id, order_num) VALUES (?, ?, ?, ?)");
        if (!$stmt) {
            $error_message = "Prepare failed: " . $db->error;
            file_put_contents('logs/insert_order_log.txt', $error_message . "\n", FILE_APPEND);
            throw new Exception($error_message);
        }

        // Generate a random order number
        $order_num = random_int(100000, 999999);

        // Bind parameters
        $stmt->bind_param("iiii", $user_id, $payment_id, $order_address_id, $order_num);

        // Execute query
        if (!$stmt->execute()) {
            $error_message = "Execute failed: " . $stmt->error;
            file_put_contents('logs/insert_order_log.txt', $error_message . "\n", FILE_APPEND);
            throw new Exception($error_message);
        }

        // Log success
        file_put_contents('logs/insert_order_log.txt', "Order inserted successfully. Order ID: " . $db->insert_id . "\n", FILE_APPEND);

        return $db->insert_id;

    } catch (Exception $e) {
        $error_message = "Order Insert Error: " . $e->getMessage();
        file_put_contents('logs/insert_order_log.txt', $error_message . "\n", FILE_APPEND);
        error_log($error_message);
        return false;
    }
}

function insertOrderDetails($db, $order_id, $product_id, $order_quantity, $shipping_address_id, $billing_address_id) {
    try {
        // Prepare SQL
        $stmt = $db->prepare("INSERT INTO order_details (order_id, product_id, order_quantity, shipping_address_id, billing_address_id) VALUES (?, ?, ?, ?, ?)");
        if (!$stmt) {
            $error_message = "Prepare failed: " . $db->error;
            file_put_contents('logs/insert_order_details_log.txt', $error_message . "\n", FILE_APPEND);
            throw new Exception($error_message);
        }

        // Bind parameters
        $stmt->bind_param("iiiii", $order_id, $product_id, $order_quantity, $shipping_address_id, $billing_address_id);

        // Execute query
        if (!$stmt->execute()) {
            $error_message = "Execute failed: " . $stmt->error;
            file_put_contents('logs/insert_order_details_log.txt', $error_message . "\n", FILE_APPEND);
            throw new Exception($error_message);
        }

        // Log success
        file_put_contents('logs/insert_order_details_log.txt', "Order details inserted successfully. Order Details ID: " . $db->insert_id . "\n", FILE_APPEND);

        return $db->insert_id;

    } catch (Exception $e) {
        $error_message = "Order Details Insert Error: " . $e->getMessage();
        file_put_contents('logs/insert_order_details_log.txt', $error_message . "\n", FILE_APPEND);
        error_log($error_message);
        return false;
    }
}

function updateUserPoints($db, $user_id, $net_points) {
    try {
        // Prepare SQL to update points
        $stmt = $db->prepare("UPDATE users SET points = points + ? WHERE user_id = ?");
        if (!$stmt) {
            $error_message = "Prepare failed: " . $db->error;
            file_put_contents('logs/update_user_points_log.txt', $error_message . "\n", FILE_APPEND);
            throw new Exception($error_message);
        }

        // Bind parameters
        $stmt->bind_param("ii", $net_points, $user_id);

        // Execute query
        if (!$stmt->execute()) {
            $error_message = "Execute failed: " . $stmt->error;
            file_put_contents('logs/update_user_points_log.txt', $error_message . "\n", FILE_APPEND);
            throw new Exception($error_message);
        }

        // Log success
        file_put_contents('logs/update_user_points_log.txt', "User points updated successfully. User ID: $user_id, Net Points: $net_points\n", FILE_APPEND);

        return true;

    } catch (Exception $e) {
        $error_message = "Update User Points Error: " . $e->getMessage();
        file_put_contents('logs/update_user_points_log.txt', $error_message . "\n", FILE_APPEND);
        error_log($error_message);
        return false;
    }
}

?>