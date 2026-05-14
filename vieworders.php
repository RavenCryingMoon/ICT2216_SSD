<?php
//ini_set('display_errors', 1);
//ini_set('display_startup_errors', 1);
//error_reporting(E_ALL);
function viewallorders($userID)
{
    global $orders, $errorMsg, $success;

    if ($userID) {
        // parse database config
        $config = parse_ini_file('/var/www/private/db-config.ini');
        
        if (!$config) {
            http_response_code(500);
            $errorMsg = "An error has occurred. Please try again later.";
            $success = false;
            return;
        }
        
        // make sql database connection
        $conn = new mysqli(
            $config['servername'],
            $config['username'],
            $config['password'],
            $config['dbname']
        );
        
        // check connection
        if ($conn->connect_error) {
            http_response_code(500);
            $errorMsg = "An error has occurred. Please try again later.";
            $success = false;
            return;
        }

        // query to get orders
        $sql = "SELECT 
                    o.order_num, 
                    p.total_amount AS orderamt, 
                    o.orderdate, 
                    o.order_status 
                FROM orders o 
                JOIN payments p ON o.payment_id = p.payment_id 
                WHERE o.user_id = ?
                ORDER BY o.orderdate DESC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $userID);
        $stmt->execute();
        $result = $stmt->get_result();

        // retrieve existing orders
        $orders = [];
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $orders[] = [
                    'ordernum' => $row['order_num'],
                    'orderamt' => $row['orderamt'],
                    'orderdate' => $row['orderdate'],
                    'order_status' => $row['order_status']
                ];
            }
            $success = true;
        } else {
            $errorMsg = "Oops! Orders is empty.";
            $success = false;
        }

        // close connection
        $stmt->close();
        $conn->close();
        $success = true;
        return $orders;
    }
    else {
        $Orders = $_SESSION['orders'] ?? [];
        return $Orders;
    }

}

?>