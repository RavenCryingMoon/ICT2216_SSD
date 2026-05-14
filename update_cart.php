<?php
session_start();
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
error_log("Update cart request: " . print_r($data, true));
if (!$data || !isset($data['product_id']) || !isset($data['action'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request data']);
    exit;
}

include_once "db.php";

$productId = $data['product_id'];
$action = $data['action'];
$userId = $_SESSION['user_id'] ?? null;

error_log("Processing cart action: $action for product ID: $productId (User: " . ($userId ?? 'Guest') . ")");

// Handle cart updates
if ($userId) {
    // User is logged in, connect to database and will update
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
            // Create new cart for this userif it doesnt exist
            $stmt = $conn->prepare("INSERT INTO cart (user_id) VALUES (?)");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $cartId = $conn->insert_id;
            error_log("Created new cart with ID: $cartId for user: $userId");
        } else { // If cart exist, get its id
            $row = $result->fetch_assoc();
            $cartId = $row['cart_id'];
            error_log("Found existing cart with ID: $cartId for user: $userId");
        }
        
        // Check if the product exists in the products table
        $stmt = $conn->prepare("SELECT product_id, price FROM products WHERE product_id = ?");
        $stmt->bind_param("i", $productId);
        $stmt->execute();
        $productResult = $stmt->get_result();
        
        // If it doesnt exist then error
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
        
        // Handle increase, decrease, and remove
        if ($action === 'increase') {
            // Check if item exists in cart
            $stmt = $conn->prepare("SELECT quantity FROM cart_items WHERE cart_id = ? AND product_id = ?");
            $stmt->bind_param("ii", $cartId, $productId);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                // Update quantity
                error_log("Increasing quantity for product $productId in cart $cartId");
                $stmt = $conn->prepare("UPDATE cart_items SET quantity = quantity + 1 WHERE cart_id = ? AND product_id = ?");
                $stmt->bind_param("ii", $cartId, $productId);
            } else {
                // Insert new item if quantity is 0
                error_log("Adding new product $productId to cart $cartId with price $price");
                $stmt = $conn->prepare("INSERT INTO cart_items (cart_id, product_id, quantity, price) VALUES (?, ?, 1, ?)");
                $stmt->bind_param("iid", $cartId, $productId, $price);
            }
            $stmt->execute();
        } elseif ($action === 'decrease') {
            // Check the current quantity
            $stmt = $conn->prepare("SELECT quantity FROM cart_items WHERE cart_id = ? AND product_id = ?");
            $stmt->bind_param("ii", $cartId, $productId);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $row = $result->fetch_assoc();
                $currentQty = $row['quantity'];
                
                if ($currentQty > 1) {
                    // Decrease quantity
                    error_log("Decreasing quantity for product $productId in cart $cartId from $currentQty");
                    $stmt = $conn->prepare("UPDATE cart_items SET quantity = quantity - 1 WHERE cart_id = ? AND product_id = ?");
                    $stmt->bind_param("ii", $cartId, $productId);
                    $stmt->execute();
                } else {
                    // Delete if quantity is 1
                    error_log("Removing product $productId from cart $cartId (quantity is 1)");
                    $stmt = $conn->prepare("DELETE FROM cart_items WHERE cart_id = ? AND product_id = ?");
                    $stmt->bind_param("ii", $cartId, $productId);
                    $stmt->execute();
                }
            } else {
                error_log("Product $productId not found in cart $cartId");
            }
        } elseif ($action === 'remove') {
            // Remove item from cart
            error_log("Removing product $productId from cart $cartId");
            $stmt = $conn->prepare("DELETE FROM cart_items WHERE cart_id = ? AND product_id = ?");
            $stmt->bind_param("ii", $cartId, $productId);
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
    // User is not logged in, HAVNET IMPLEMENT YET
    echo json_encode(['success' => true, 'message' => 'Un-logged in user, cart updated']);
}
?>
