<?php
// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

// Validate input
if (!isset($_POST['forgot-email']) || empty($_POST['forgot-email'])) {
    echo json_encode(["success" => false, "message" => "Email is required."]);
    exit;
}

$email = sanitize_input($_POST['forgot-email']);

// Database connection logic
$config = parse_ini_file('/var/www/private/db-config.ini');
if (!$config) {
    echo json_encode(["success" => false, "message" => "Failed to read database config file."]);
    exit;
}

$conn = new mysqli(
    $config['servername'],
    $config['username'],
    $config['password'],
    $config['dbname']
);

// Check connection
if ($conn->connect_error) {
    echo json_encode(["success" => false, "message" => "Connection failed: " . $conn->connect_error]);
    exit;
}

try {
    // Check if email exists
    $stmt = $conn->prepare("SELECT email FROM users WHERE email = ?");
    if (!$stmt) {
        echo json_encode(["success" => false, "message" => "SQL error: " . $conn->error]);
        $conn->close();
        exit;
    }

    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        echo json_encode(["success" => true, "message" => "Email found. Proceed to reset password."]);
    } else {
        echo json_encode(["success" => false, "message" => "Email does not exist."]);
    }

    $stmt->close();
} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => "An error occurred: " . $e->getMessage()]);
}

$conn->close();

/**
 * Helper function to sanitize input
 */
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}
?>