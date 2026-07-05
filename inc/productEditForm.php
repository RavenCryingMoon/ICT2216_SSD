<?php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

require_once '../session_manager.php';
require_once '../csrf_helper.php';
require_once '../error_helper.php';
include_once '../devFunctions.php';

checkAdminAccess();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_product') {
    requireCsrf();
    try {
        // Log the received data for debugging
        error_log("Received form data: " . print_r($_POST, true));
        error_log("Received files: " . print_r($_FILES, true));
        
        // Validate required fields
        $requiredFields = ['product_id', 'brand', 'model', 'price', 'specs', 'colour', 'capacity'];
        foreach ($requiredFields as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("Missing required field: $field");
            }
        }
        // Validate product ID to ensure it's numeric
        $productId = intval($_POST['product_id']);
        
        // Handle image upload or use existing URL
        $imageUrl = $_POST['image_url']; // Default to current URL
        
        // Process new uploaded image if present
        if (!empty($_FILES['image_file']['name'])) {
            $targetDir = "../images/";
            
            // Create directory if it doesn't exist
            if (!is_dir($targetDir)) {
                if (!mkdir($targetDir, 0755, true)) {
                    throw new Exception("Failed to create upload directory.");
                }
            }
            
            // Generate unique filename
            $fileName = time() . '_' . basename($_FILES['image_file']['name']);
            $fileName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $fileName); // Sanitize filename
            $targetFilePath = $targetDir . $fileName;
            
            // Validate file extension
            $fileType = strtolower(pathinfo($targetFilePath, PATHINFO_EXTENSION));
            $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            if (!in_array($fileType, $allowedTypes)) {
                throw new Exception("Only JPG, JPEG, PNG, GIF, and WEBP files are allowed.");
            }

            // Validate actual MIME type (prevents renamed webshells)
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $_FILES['image_file']['tmp_name']);
            finfo_close($finfo);
            $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!in_array($mimeType, $allowedMimes)) {
                throw new Exception("Invalid image file content. Only image files are accepted.");
            }

            // Move uploaded file
            if (!move_uploaded_file($_FILES['image_file']['tmp_name'], $targetFilePath)) {
                throw new Exception("Failed to upload image: " . error_get_last()['message']);
            }
            
            // Update image URL to the new uploaded file path
            $imageUrl = "../images/" . $fileName;
        }
        
        // Parse JSON fields
        $specs = json_decode($_POST['specs'], true);
        $colour = json_decode($_POST['colour'], true);
        $capacity = json_decode($_POST['capacity'], true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("Invalid JSON data: " . json_last_error_msg());
        }
        
        // Update product data
        $productData = [
            'brand' => $_POST['brand'],
            'model' => $_POST['model'],
            'price' => floatval($_POST['price']),
            'image_url' => $imageUrl,
            'specs' => $specs,
            'colour' => $colour,
            'capacity' => $capacity
        ];
        
        // Update product using the function from devFunctions.php
        updateProduct($productId, $productData);
        header("Location: ../dev.php?message=Product updated successfully"); // Redirect to success page
        exit;
    } catch (Exception $e) {
        error_log("Error updating product: " . $e->getMessage());
        header("Location: ../dev.php?error=" . urlencode(safeErrorMessage($e)));
        exit;
    }
} else {
    // Invalid request
    header("Location: ../dev.php?error=Invalid request");
    exit;
}
?>