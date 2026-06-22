<?php
require_once "session_manager.php";
require_once "csrf_helper.php";
require_once __DIR__ . "/db.php";

header('Content-Type: application/json');
requireCsrf();

$productID = $_POST['product_id'];
$quantity = $_POST['quantity'];

if (!isset($_SESSION['user_id'])) {
    // Guest user's cart stored in session
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    $found = false;
    foreach ($_SESSION['cart'] as &$item) {
        if ($item['product_id'] == $productID) {
            $item['quantity'] += $quantity;
            $found = true;
            break;
        }
    }

    if (!$found) {
        $_SESSION['cart'][] = [
            'product_id' => $productID,
            'quantity' => $quantity
        ];
    }
} else {
    // Store in database for logged in user
    $userID = $_SESSION['user_id'];
    $db = Database::getInstance();
    $conn = $db->getConnection();

    $stmt = $conn->prepare("INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?, ?, ?) 
        ON DUPLICATE KEY UPDATE quantity = quantity + ?");
    $stmt->bind_param("iiii", $userID, $productID, $quantity, $quantity);
    $stmt->execute();
    $stmt->close();
}

echo json_encode(["success" => true]);
?>
