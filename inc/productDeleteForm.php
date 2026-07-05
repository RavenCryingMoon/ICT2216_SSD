<?php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

require_once '../session_manager.php';
require_once '../csrf_helper.php';
require_once '../error_helper.php';
require_once '../devFunctions.php';
header('Content-Type: application/json');

checkAdminAccess();

try {
    // Check if the request is a POST request
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception("Invalid request method");
    }

    requireCsrf();

    // Check if the action is 'delete_product'
    if (!isset($_POST['action']) || $_POST['action'] !== 'delete_product') {
        throw new Exception("Invalid action");
    }

    // Validate the product ID
    if (!isset($_POST['product_id']) || !is_numeric($_POST['product_id'])) {
        throw new Exception("Invalid product ID");
    }
    $productId = intval($_POST['product_id']);

    // Call the deleteProduct function from devFunctions.php
    deleteProduct($productId);

    // Return success response
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    error_log("productDeleteForm: " . $e->getMessage());
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => safeErrorMessage($e)]);
}
?>