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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_product') {
    requireCsrf();
    try {
        // Log the received data for debugging
        error_log("Received form data: " . print_r($_POST, true));
        error_log("Received files: " . print_r($_FILES, true));

        // Validate required fields
        $requiredFields = ['brand', 'model', 'price', 'specs', 'colour', 'capacity'];
        foreach ($requiredFields as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("Missing required field: $field");
            }
        }
        // Handle image upload or use provided URL
        $imageUrl = '';
        
        // Check if a file was uploaded
        if (!empty($_FILES['image_file']['name'])) {
            $targetDir = "../images/";
            
            // Generate unique filename to prevent overwriting
            $fileName = time() . '_' . basename($_FILES['image_file']['name']);
            $fileName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $fileName); // Sanitize filename
            $targetFilePath = $targetDir . $fileName;
            
            // Check if directory exists, create if needed
            if (!is_dir($targetDir)) {
                if (!mkdir($targetDir, 0755, true)) {
                    throw new Exception("Failed to create directory for uploads.");
                }
            }
            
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
            
            // Set image URL to the uploaded file path (relative)
            $imageUrl = "../images/" . $fileName;
            
        } elseif (!empty($_POST['image_url'])) {
            // Use provided URL if no file was uploaded
            $imageUrl = $_POST['image_url'];
        } else {
            throw new Exception("Either an image file or URL is required.");
        }
        
        // Validate and decode JSON fields
        $specs = json_decode($_POST['specs'], true);
        $colour = json_decode($_POST['colour'], true);
        $capacity = json_decode($_POST['capacity'], true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("Invalid JSON format in specs, colour, or capacity: " . json_last_error_msg());
        }

        $productData = [
            'brand' => $_POST['brand'],
            'model' => $_POST['model'],
            'price' => $_POST['price'],
            'image_url' => $imageUrl,
            'specs' => $specs,
            'colour' => $colour,
            'capacity' => $capacity
        ];

        // Create product from devFunctions.php
        createProduct($productData);
        header("Location: ../dev.php?success=Product created successfully"); // Redirect to success page
        exit;
    } catch (Exception $e) {
        error_log("Error creating product: " . $e->getMessage());
        header("Location: ../dev.php?error=Failed to create product: " . urlencode(safeErrorMessage($e)));
        exit;
    }
} else {
    // Redirect back if accessed directly
    header("Location: ../dev.php");
    exit;
}
?>