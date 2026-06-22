<?php
include_once 'db.php';  // Include the Database connection class

function retrieveCartDetails($userId = NULL)
{
    global $cartItems, $errorMsg, $success;

    $db = Database::getInstance();
    $conn = $db->getConnection();

    if ($userId) {
        // Query to get cart items
        $query = "
            SELECT ci.product_id, ci.product_quantity, 
                p.model, p.image_url, p.price, ci.selected_colour, ci.selected_capacity
            FROM cart_items ci
            JOIN cart c ON ci.cart_id = c.cart_id
            JOIN product p ON ci.product_id = p.product_id
            WHERE c.user_id = ?
        ";

        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();

        // Retrieve cart items
        $cartItems = [];
        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                // Calculate total price
                $total_price = $row['price'] * $row['product_quantity'];
                $cartItems[] = [
                    'product_id'   => $row['product_id'],
                    'model'        => $row['model'],
                    'image_url'    => $row['image_url'],
                    'quantity'     => $row['product_quantity'],
                    'price'        => $row['price'],
                    'total_price'  => $total_price,
                    'selected_colour'    => $row['selected_colour'],   
                    'selected_capacity' => $row['selected_capacity']  
                ];
            }
            $success = true;
        } else {
            $errorMsg = "No items found in the cart.";
            $success = false;
        }

        // Close connection
        $stmt->close();
        $success = true;
        return $cartItems;
    } else {
        $cartItems = $_SESSION['cart_items'] ?? [];
        return $cartItems;
    }
}

function getProductById($id) {
    $db = Database::getInstance();
    $conn = $db->getConnection();

    // Parameterised query — never interpolate input directly into SQL.
    $stmt = $conn->prepare("SELECT * FROM product WHERE product_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();

    return $result->fetch_assoc();  // Return product details as an associative array
}
?>