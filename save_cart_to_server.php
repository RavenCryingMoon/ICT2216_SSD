<?php
// session_start();
require_once "session_manager.php";
include_once "db.php";

$productID = $_POST['product_id'];
$quantity = $_POST['quantity'];

if (!isset($_SESSION['user_id'])) {
    // guest user's cart will be stored in session
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    // check if item is already in cart
    $found = false;
    foreach ($_SESSION['cart'] as &$item) {
        if ($item['product_id'] == $productID) {
            $item['quantity'] += $quantity;
            $found = true;
            break;
        }
    }

    // add if item alr in cart
    if (!$found) {
        $_SESSION['cart'][] = [
            'product_id' => $productID,
            'quantity' => $quantity
        ];
    }
} 
else {
    // store in database for logged in user
    $userID = $_SESSION['user_id'];

    $config = parse_ini_file('/var/www/private/db-config.ini');
    $conn = new mysqli(
        $config['servername'],
        $config['username'],
        $config['password'],
        $config['dbname']
    );

    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }

    // insert into database
    $stmt = $conn->prepare("INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?, ?, ?) 
        ON DUPLICATE KEY UPDATE quantity = quantity + ?");
    $stmt->bind_param("iiii", $userID, $productID, $quantity, $quantity);
    $stmt->execute();
    $stmt->close();
    $conn->close();
}

echo json_encode(["success" => true]);
?>
