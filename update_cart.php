<?php
header('Content-Type: application/json');
require_once "session_manager.php";
require_once "csrf_helper.php";
require_once __DIR__ . "/db.php";

requireCsrf();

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

$productId = $data['product_id'];
$action = $data['action'];
$selected_colour = $data['selected_colour'];
$selected_capacity = $data['selected_capacity'];
$userId = $_SESSION['user_id'] ?? null;

error_log("Processing cart action: $action for product ID: $productId (User: " . ($userId ?? 'Guest') . ")");

if ($userId) {
    try {
        $db = Database::getInstance();
        $conn = $db->getConnection();

        // Get cart ID for this user
        $stmt = $conn->prepare("SELECT cart_id FROM cart WHERE user_id = ?");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            $stmt = $conn->prepare("INSERT INTO cart (user_id, status) VALUES (?, 'pending')");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $cart_id = $conn->insert_id;
        } else {
            $row = $result->fetch_assoc();
            $cart_id = $row['cart_id'];
        }

        // Check if product exists
        $stmt = $conn->prepare("SELECT product_id, price FROM product WHERE product_id = ?");
        $stmt->bind_param("i", $productId);
        $stmt->execute();
        $productResult = $stmt->get_result();

        if ($productResult->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'Product not found']);
            $stmt->close();
            exit;
        }

        // Handle actions
        if ($action === 'increase') {
            $stmt = $conn->prepare("SELECT product_quantity FROM cart_items WHERE cart_id = ? AND product_id = ? AND selected_colour = ? AND selected_capacity = ?");
            $stmt->bind_param("iiss", $cart_id, $productId, $selected_colour, $selected_capacity);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $stmt = $conn->prepare("UPDATE cart_items SET product_quantity = product_quantity + 1 WHERE cart_id = ? AND product_id = ? AND selected_colour = ? AND selected_capacity = ?");
                $stmt->bind_param("iiss", $cart_id, $productId, $selected_colour, $selected_capacity);
                $stmt->execute();
            } else {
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
                    $stmt = $conn->prepare("UPDATE cart_items SET product_quantity = product_quantity - 1 WHERE cart_id = ? AND product_id = ? AND selected_colour = ? AND selected_capacity = ?");
                    $stmt->bind_param("iiss", $cart_id, $productId, $selected_colour, $selected_capacity);
                    $stmt->execute();
                } else {
                    $stmt = $conn->prepare("DELETE FROM cart_items WHERE cart_id = ? AND product_id = ? AND selected_colour = ? AND selected_capacity = ?");
                    $stmt->bind_param("iiss", $cart_id, $productId, $selected_colour, $selected_capacity);
                    $stmt->execute();
                }
            }
        } elseif ($action === 'remove') {
            $stmt = $conn->prepare("DELETE FROM cart_items WHERE cart_id = ? AND product_id = ? AND selected_colour = ? AND selected_capacity = ?");
            $stmt->bind_param("iiss", $cart_id, $productId, $selected_colour, $selected_capacity);
            $stmt->execute();
        }

        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        error_log("Exception in update_cart: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error processing request: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => true, 'message' => 'Guest cart updated']);
}
?>
