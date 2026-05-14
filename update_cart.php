<?php
// session_start();
header('Content-Type: application/json');
require_once "session_manager.php";

$data = json_decode(file_get_contents('php://input'), true);
error_log("Update cart request: " . print_r($data, true));
if (
    !$data || 
    !isset($data['product_id']) || 
    !isset($data['action']) ||
    !isset($data['selected_colour']) ||
    !isset($data['selected_capacity'])
) {
    echo json_encode(['success' => false, 'message' => 'Invalid request data']);
    exit;
}

include_once "db.php";

$productId = $data['product_id'];
$action = $data['action'];
$selected_colour = $data['selected_colour'];
$selected_capacity = $data['selected_capacity'];
$userId = $_SESSION['user_id'] ?? null;

error_log("Processing cart action: $action for product ID: $productId with colour: $selected_colour and capacity: $selected_capacity (User: " . ($userId ?? 'Guest') . ")");

if ($userId) {
    $config = parse_ini_file('/var/www/private/db-config.ini');
    
    $conn = new mysqli(
        $config['servername'],
        $config['username'],
        $config['password'],
        $config['dbname']
    );
    
    try {
        // Get cart ID for this user
        $stmt = $conn->prepare("SELECT cart_id FROM cart WHERE user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 0) {
            // Create new cart for this user if it doesn't exist
            $stmt = $conn->prepare("INSERT INTO cart (user_id, status) VALUES (?, 'pending')");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $cart_id = $conn->insert_id;
            error_log("Created new cart with ID: $cart_id for user: $userId");
        } else {
            $row = $result->fetch_assoc();
            $cart_id = $row['cart_id'];
            error_log("Found existing cart with ID: $cart_id for user: $userId");
        }
        
        // Check if the product exists in the products table
        $stmt = $conn->prepare("SELECT product_id, price FROM product WHERE product_id = ?");
        $stmt->bind_param("i", $productId);
        $stmt->execute();
        $productResult = $stmt->get_result();
        
        if ($productResult->num_rows === 0) {
            error_log("Product not found in database: $productId");
            echo json_encode(['success' => false, 'message' => 'Product not found']);
            $stmt->close();
            $conn->close();
            exit;
        }
        
        $productData = $productResult->fetch_assoc();
        $price = $productData['price'];
        error_log("Found product, price: $price");
        
        // Handle increase, decrease, and remove actions with selected options
        if ($action === 'increase') {
            $stmt = $conn->prepare("SELECT product_quantity FROM cart_items WHERE cart_id = ? AND product_id = ? AND selected_colour = ? AND selected_capacity = ?");
            $stmt->bind_param("iiss", $cart_id, $productId, $selected_colour, $selected_capacity);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                error_log("Increasing quantity for product $productId in cart $cart_id with colour $selected_colour and capacity $selected_capacity");
                $stmt = $conn->prepare("UPDATE cart_items SET product_quantity = product_quantity + 1 WHERE cart_id = ? AND product_id = ? AND selected_colour = ? AND selected_capacity = ?");
                $stmt->bind_param("iiss", $cart_id, $productId, $selected_colour, $selected_capacity);
                $stmt->execute();
            } else {
                error_log("Adding new product $productId to cart $cart_id with colour $selected_colour and capacity $selected_capacity");
                $stmt = $conn->prepare("INSERT INTO cart_items (cart_id, product_id, product_quantity, selected_colour, selected_capacity) VALUES (?, ?, 1, ?, ?)");
                $stmt->bind_param("iiss", $cart_id, $productId, $selected_colour, $selected_capacity);
                $stmt->execute();
            }
        } elseif ($action === 'decrease') {
            $stmt = $conn->prepare("SELECT product_quantity FROM cart_items WHERE cart_id = ? AND product_id = ? AND selected_colour = ? AND selected_capacity = ?");
            $stmt->bind_param("iiss", $cart_id, $productId, $selected_colour, $selected_capacity);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $currentQty = $row['product_quantity'];
                
                if ($currentQty > 1) {
                    error_log("Decreasing quantity for product $productId in cart $cart_id with colour $selected_colour and capacity $selected_capacity from $currentQty");
                    $stmt = $conn->prepare("UPDATE cart_items SET product_quantity = product_quantity - 1 WHERE cart_id = ? AND product_id = ? AND selected_colour = ? AND selected_capacity = ?");
                    $stmt->bind_param("iiss", $cart_id, $productId, $selected_colour, $selected_capacity);
                    $stmt->execute();
                } else {
                    error_log("Removing product $productId from cart $cart_id with colour $selected_colour and capacity $selected_capacity (quantity is 1)");
                    $stmt = $conn->prepare("DELETE FROM cart_items WHERE cart_id = ? AND product_id = ? AND selected_colour = ? AND selected_capacity = ?");
                    $stmt->bind_param("iiss", $cart_id, $productId, $selected_colour, $selected_capacity);
                    $stmt->execute();
                }
            } else {
                error_log("Product $productId with colour $selected_colour and capacity $selected_capacity not found in cart $cart_id");
            }
        } elseif ($action === 'remove') {
            error_log("Removing product $productId from cart $cart_id with colour $selected_colour and capacity $selected_capacity");
            $stmt = $conn->prepare("DELETE FROM cart_items WHERE cart_id = ? AND product_id = ? AND selected_colour = ? AND selected_capacity = ?");
            $stmt->bind_param("iiss", $cart_id, $productId, $selected_colour, $selected_capacity);
            $stmt->execute();
        }
        
        $success = true;
        
        $stmt->close();
        $conn->close();
        
        echo json_encode(['success' => $success]);
    } catch (Exception $e) {
        error_log("Exception in update_cart: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error processing request: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => true, 'message' => 'Un-logged in user, cart updated']);
}
?>
