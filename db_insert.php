<?php

function insertPayment($db, $user_id, $session_id, $customer_email, $payment_status, $amount_total, $currency, $payment_intent, $created_at) {
    try {
        // Prepare SQL
        $stmt = $db->prepare("INSERT INTO payments (user_id, session_id, customer_email, payment_status, total_amount, currency, payment_intent, created_at) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        if (!$stmt) {
            error_log("insertPayment: prepare failed: " . $db->error);
            throw new Exception("A database error occurred.");
        }

        // Bind parameters
        $stmt->bind_param("isssdsss", $user_id, $session_id, $customer_email, $payment_status, $amount_total, $currency, $payment_intent, $created_at);

        // Execute query
        if (!$stmt->execute()) {
            error_log("insertPayment: execute failed: " . $stmt->error);
            throw new Exception("A database error occurred.");
        }

        return $db->insert_id;

    } catch (Exception $e) {
        error_log("Payment Insert Error: " . $e->getMessage());
        return false;
    }
}

function insertAddress($db, $user_id, $first_name, $last_name, $country, $address, $apartment, $city, $state, $postal_code, $phone, $type) {
    try {
        // Prepare SQL
        $stmt = $db->prepare("INSERT INTO addresses (user_id, first_name, last_name, country, address, apartment, city, state, postal_code, phone_number, type) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        if (!$stmt) {
            error_log("insertAddress: prepare failed: " . $db->error);
            throw new Exception("A database error occurred.");
        }

        // Bind parameters
        $stmt->bind_param("issssssssss", $user_id, $first_name, $last_name, $country, $address, $apartment, $city, $state, $postal_code, $phone, $type);

        // Execute query
        if (!$stmt->execute()) {
            error_log("insertAddress: execute failed: " . $stmt->error);
            throw new Exception("A database error occurred.");
        }

        return $db->insert_id;

    } catch (Exception $e) {
        error_log("Address Insert Error: " . $e->getMessage());
        return false;
    }
}

function insertOrder($db, $user_id, $payment_id, $order_address_id) {
    try {
        // Prepare SQL
        $stmt = $db->prepare("INSERT INTO orders (user_id, payment_id, order_address_id, order_num) VALUES (?, ?, ?, ?)");
        if (!$stmt) {
            error_log("insertOrder: prepare failed: " . $db->error);
            throw new Exception("A database error occurred.");
        }

        // Generate a random order number
        $order_num = random_int(100000, 999999);

        // Bind parameters
        $stmt->bind_param("iiii", $user_id, $payment_id, $order_address_id, $order_num);

        // Execute query
        if (!$stmt->execute()) {
            error_log("insertOrder: execute failed: " . $stmt->error);
            throw new Exception("A database error occurred.");
        }

        return $db->insert_id;

    } catch (Exception $e) {
        error_log("Order Insert Error: " . $e->getMessage());
        return false;
    }
}

function insertOrderDetails($db, $order_id, $product_id, $order_quantity, $shipping_address_id, $billing_address_id) {
    try {
        // Prepare SQL
        $stmt = $db->prepare("INSERT INTO order_details (order_id, product_id, order_quantity, shipping_address_id, billing_address_id) VALUES (?, ?, ?, ?, ?)");
        if (!$stmt) {
            error_log("insertOrderDetails: prepare failed: " . $db->error);
            throw new Exception("A database error occurred.");
        }

        // Bind parameters
        $stmt->bind_param("iiiii", $order_id, $product_id, $order_quantity, $shipping_address_id, $billing_address_id);

        // Execute query
        if (!$stmt->execute()) {
            error_log("insertOrderDetails: execute failed: " . $stmt->error);
            throw new Exception("A database error occurred.");
        }

        return $db->insert_id;

    } catch (Exception $e) {
        error_log("Order Details Insert Error: " . $e->getMessage());
        return false;
    }
}

function updateUserPoints($db, $user_id, $net_points) {
    try {
        // Prepare SQL to update points
        $stmt = $db->prepare("UPDATE users SET points = points + ? WHERE user_id = ?");
        if (!$stmt) {
            error_log("updateUserPoints: prepare failed: " . $db->error);
            throw new Exception("A database error occurred.");
        }

        // Bind parameters
        $stmt->bind_param("ii", $net_points, $user_id);

        // Execute query
        if (!$stmt->execute()) {
            error_log("updateUserPoints: execute failed: " . $stmt->error);
            throw new Exception("A database error occurred.");
        }

        return true;

    } catch (Exception $e) {
        error_log("Update User Points Error: " . $e->getMessage());
        return false;
    }
}

?>