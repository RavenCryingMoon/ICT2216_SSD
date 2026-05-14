<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
function retrieveCartDetails($userId = NULL)
{
    global $cartItems, $errorMsg, $success;

    if ($userId) {
        // parse database config
        $config = parse_ini_file('/var/www/private/db-config.ini');
        
        if (!$config) {
            $errorMsg = "Failed to read database config file.";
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
            $errorMsg = "Connection failed: " . $conn->connect_error;
            $success = false;
            return;
        }

        // query to get cart items
        $query = "
            SELECT ci.product_id, ci.quantity, ci.price, (ci.quantity * ci.price) AS total_price, 
                p.product_name, p.image_url 
            FROM cart_items ci
            JOIN cart c ON ci.cart_id = c.cart_id
            JOIN products p ON ci.product_id = p.product_id
            WHERE c.user_id = ?
        ";

        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();

        // retrieve cart items
        $cartItems = [];
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $cartItems[] = [
                    'product_id' => $row['product_id'],
                    'product_name' => $row['product_name'],
                    'image_url' => $row['image_url'],
                    'quantity' => $row['quantity'],
                    'product_price' => $row['price'],
                    'total_price' => $row['total_price']
                ];
            }
            $success = true;
        } else {
            $errorMsg = "No items found in the cart.";
            $success = false;
        }

        // close connection
        $stmt->close();
        $conn->close();
        $success = true;
        return $cartItems;
    }
    else {
        $cartItems = $_SESSION['cart'] ?? [];
        return $cartItems;
    }

}

?>
