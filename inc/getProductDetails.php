<?php
// This script retrieves product details based on the product_id passed as a GET parameter
// It returns the product details in JSON format or an error message if the product is not found or if there is a validation error.

// Enable error reporting for debugging
require_once '../product_db.php';
require_once '../error_helper.php';
header('Content-Type: application/json');

try {
    if (!isset($_GET['product_id']) || !is_numeric($_GET['product_id'])) {
        throw new Exception("Invalid product ID");
    }

    $productId = intval($_GET['product_id']);
    $stmt = $conn->prepare("SELECT * FROM product WHERE product_id = ?");
    $stmt->bind_param("i", $productId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        throw new Exception("Product not found");
    }

    $product = $result->fetch_assoc();
    $product['specs'] = json_decode($product['specs'], true);
    $product['colour'] = json_decode($product['colour'], true);
    $product['capacity'] = json_decode($product['capacity'], true);

    echo json_encode($product);
} catch (Exception $e) {
    error_log("getProductDetails: " . $e->getMessage());
    http_response_code(400);
    echo json_encode(['error' => safeErrorMessage($e)]);
}
?>