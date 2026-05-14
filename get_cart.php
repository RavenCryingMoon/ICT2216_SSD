<?php
// session_start();
require_once "session_manager.php";
include_once "cartFunctions.php";

// Get user ID from session if logged in
$userId = $userId ?? ($_SESSION['user_id'] ?? null);

// Retrieve cart items
$cartItems = retrieveCartDetails($userId);

// Calculate subtotal
$subtotal = 0;
foreach ($cartItems as $item) {
    $subtotal += $item['total_price'];
}

// If this file is accessed directly, output JSON
if (basename($_SERVER['PHP_SELF']) === 'get_cart.php') {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'items' => $cartItems,
        'subtotal' => $subtotal
    ]);
    exit();
}