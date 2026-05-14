<?php
//ini_set('display_errors', 1);
//ini_set('display_startup_errors', 1);
//error_reporting(E_ALL);
function viewordersdetail($userID, $orderNum)
{
    global $errorMsg, $success;
    $orders = []; // Initialize as an empty array

    // Input validation
    if (!$userID || !is_numeric($userID)) {
        $errorMsg = "Invalid user ID.";
        $success = false;
        return $orders;
    }

    try {
        if ($userID){
            // Securely parse database config
            $configPath = '/var/www/private/db-config.ini';
            if (!file_exists($configPath) || !is_readable($configPath)) {
                throw new Exception("An error has occured. Please try again later.");
            }
            $config = parse_ini_file($configPath);
        
            if (!$config) {
                throw new Exception("An error has occured. Please try again later.");
            }
        
            // Create secure database connection
            $conn = new mysqli(
                $config['servername'],
                $config['username'],
                $config['password'],
                $config['dbname']
            );
        
            // Enhanced connection error handling
            if ($conn->connect_errno) {
                throw new Exception("An error has occured. Please try again later.");
            }

            // Prepared statement to prevent SQL injection
            $sql = "SELECT
                        o.order_num,
                        pt.total_amount AS orderamt,
                        o.orderdate,
                        o.order_status,
                        p.model,
                        p.brand,
                        p.price,
                        p.image_url AS imageurl,
                        p.specs AS description,
                        od.order_quantity,
                        pt.customer_email,
                        CONCAT(
                            IF(sa.address IS NOT NULL AND sa.address != '', CONCAT(sa.address, ', '), ''),
                            IF(sa.apartment IS NOT NULL AND sa.apartment != '', CONCAT(sa.apartment, ', '), ''),
                            IF(sa.city IS NOT NULL AND sa.city != '', CONCAT(sa.city, ', '), ''),
                            IF(sa.state IS NOT NULL AND sa.state != '', CONCAT(sa.state, ', '), ''),
                            IF(sa.postal_code IS NOT NULL AND sa.postal_code != '', CONCAT(sa.postal_code, ', '), ''),
                            IF(sa.country IS NOT NULL AND sa.country != '', sa.country, '')
                        ) AS shipping_address,
                        CONCAT(
                            IF(ba.address IS NOT NULL AND ba.address != '', CONCAT(ba.address, ', '), ''),
                            IF(ba.apartment IS NOT NULL AND ba.apartment != '', CONCAT(ba.apartment, ', '), ''),
                            IF(ba.city IS NOT NULL AND ba.city != '', CONCAT(ba.city, ', '), ''),
                            IF(ba.state IS NOT NULL AND ba.state != '', CONCAT(ba.state, ', '), ''),
                            IF(ba.postal_code IS NOT NULL AND ba.postal_code != '', CONCAT(ba.postal_code, ', '), ''),
                            IF(ba.country IS NOT NULL AND ba.country != '', ba.country, '')
                        ) AS billing_address
                    FROM orders o
                    JOIN order_details od ON o.orderid = od.order_id
                    JOIN product p ON od.product_id = p.product_id
                    JOIN payments pt ON o.payment_id = pt.payment_id
                    JOIN addresses sa ON od.shipping_address_id = sa.address_id
                    JOIN addresses ba ON od.billing_address_id = ba.address_id
                    WHERE o.user_id = ?";
            
            // Add order number filter if provided
            $params = [$userID];
            if ($orderNum) {
                $sql .= " AND o.order_num = ?";
                $params[] = $orderNum;
            }
            
            // Prepare statement
            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                throw new Exception("An error has occured. Please try again later.");
            }

            // Dynamically bind parameters based on whether order number is provided
            $paramTypes = "i" . ($orderNum ? "i" : "");
            $stmt->bind_param($paramTypes, ...$params);
            
            // Execute query
            if (!$stmt->execute()) {
                throw new Exception("An error has occured. Please try again later.");
            }

            // Get results
            $result = $stmt->get_result();
            
            // Fetch orders
            while ($row = $result->fetch_assoc()) {
                // Parse JSON columns safely
                $description = is_string($row['description']) ? 
                    json_decode($row['description'], true) : $row['description'];
                //$colour = is_string($row['colour']) ? 
                    //json_decode($row['colour'], true) : $row['colour'];
                //$capacity = is_string($row['capacity']) ? 
                    //json_decode($row['capacity'], true) : $row['capacity'];

                $orders[] = [
                    'ordernum' => $row['order_num'],
                    'orderamt' => $row['orderamt'],
                    'orderdate' => $row['orderdate'],
                    'order_status' => $row['order_status'],
                    'model' => $row['model'],
                    'brand' => $row['brand'],
                    'price' => $row['price'],
                    'imageurl' => $row['imageurl'],
                    'description' => is_array($description) ? 
                        implode(', ', $description) : $description,
                    // 'colour' => is_array($colour) ? 
                    //     implode(', ', $colour) : $colour,
                    // 'capacity' => is_array($capacity) ? 
                    //     implode(', ', $capacity) : $capacity,
                    'ordersquantity' => $row['order_quantity'],
                    'customer_email' => $row['customer_email'],
                    'shipping_address' => $row['shipping_address'],
                    'billing_address' => $row['billing_address'],
                ];
            }

            // Close statement and connection
            $stmt->close();
            $conn->close();

            // Set success status
            $success = !empty($orders);
            $errorMsg = $success ? "" : "Invalid order number or order doesn't exist.";

            return $orders;
        }   
    } 
    catch (Exception $e) {
        
        // Return a generic error message to the user
        //$errorMsg = "An error occurred while retrieving order details." ;
        $errorMsg = $e->getMessage();
        $success = false;
        return $orders;
    }
}
?>