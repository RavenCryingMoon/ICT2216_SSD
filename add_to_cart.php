<?php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

require_once 'session_manager.php';
header('Content-Type: application/json');
require_once 'csrf_helper.php';
requireCsrf();

if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'You must be logged in to add items to the cart.', //shown if user is not logged in and product is added to cart
        'require_login' => true 
    ]);
    exit;
}
include_once 'product_db.php';

$input = json_decode(file_get_contents('php://input'), true);

// debug
if (
    !isset($input['product_id']) || !is_numeric($input['product_id']) ||
    !isset($input['selected_colour']) || empty(trim($input['selected_colour'])) ||
    !isset($input['selected_capacity']) || empty(trim($input['selected_capacity'])) ||
    !isset($input['quantity']) || !is_numeric($input['quantity']) || $input['quantity'] <= 0
) {
    echo json_encode(['success' => false, 'message' => 'Invalid product data received.']);
    exit;
}

$user_id = $_SESSION['user_id']; // Get logged-in user's ID
$product_id = intval($input['product_id']);
$selected_colour = trim($input['selected_colour']);
$selected_capacity = trim($input['selected_capacity']);
$quantity_to_add = intval($input['quantity']);

try {
    //  Find or create users cart
    $cart_id = null;
    $stmt_find_cart = $conn->prepare("SELECT cart_id FROM cart WHERE user_id = ?");
    $stmt_find_cart->bind_param("i", $user_id);
    $stmt_find_cart->execute();
    $result_find_cart = $stmt_find_cart->get_result();

    if ($row = $result_find_cart->fetch_assoc()) {
        $cart_id = $row['cart_id'];
    } else {
    // No cart found, create one
    $stmt_create_cart = $conn->prepare("INSERT INTO cart (user_id, status, created_at, updated_at) VALUES (?, 'created', NOW(), NOW())");
    $stmt_create_cart->bind_param("i", $user_id);
    $stmt_create_cart->execute();
    $cart_id = $conn->insert_id; 
    $stmt_create_cart->close();

    }
    $stmt_find_cart->close();

    if (!$cart_id) {
        throw new Exception("Failed to find or create a cart for the user.");
    }

    //Check if item already exists in the cart
    $existing_item_id = null;
    $current_quantity = 0;

    $stmt_check_item = $conn->prepare("SELECT cart_item_id, product_quantity FROM cart_items WHERE cart_id = ? AND product_id = ? AND selected_colour = ? AND selected_capacity = ?");
    $stmt_check_item->bind_param("iiss", $cart_id, $product_id, $selected_colour, $selected_capacity);
    $stmt_check_item->execute();
    $result_check_item = $stmt_check_item->get_result();

    if ($row = $result_check_item->fetch_assoc()) {
        $existing_item_id = $row['cart_item_id'];
        $current_quantity = $row['product_quantity'];
    }
    $stmt_check_item->close();

    //Insert new item or Update quantity
    if ($existing_item_id) {
        // Item exists, update quantity
        $new_quantity = $current_quantity + $quantity_to_add;
        $stmt_update = $conn->prepare("UPDATE cart_items SET product_quantity = ? WHERE cart_item_id = ?");
        $stmt_update->bind_param("ii", $new_quantity, $existing_item_id);
        $stmt_update->execute();
        $stmt_update->close();
        $message = "Item quantity updated in cart.";

    } else {
        // Item does not exist, insert new row
        $stmt_insert = $conn->prepare("INSERT INTO cart_items (cart_id, product_id, product_quantity, selected_colour, selected_capacity) VALUES (?, ?, ?, ?, ?)");
        $stmt_insert->bind_param("iiiss", $cart_id, $product_id, $quantity_to_add, $selected_colour, $selected_capacity);
        $stmt_insert->execute();
        $stmt_insert->close();
        $message = "Item added to cart.";
    }

    echo json_encode([
        'success' => true,
        'message' => $message
    ]);

} catch (Exception $e) {
    error_log("add_to_cart: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'An error occurred. Please try again later.'
    ]);
} finally {
    // Connection is managed by Database singleton - do not close here
}
?>