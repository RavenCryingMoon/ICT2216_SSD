<?php
session_start();
header('Content-Type: application/json');

include_once "db.php";

// Get user ID from session if logged in
$userId = $_SESSION['user_id'] ?? null;

// Retrieve cart items
$cartItems = retrieveCartDetails($userId);

// Calculate subtotal
$subtotal = 0;
foreach ($cartItems as $item) {
    $subtotal += $item['total_price'];
}

echo json_encode([
    'success' => true,
    'items' => $cartItems,
    'subtotal' => $subtotal
]);
?>
