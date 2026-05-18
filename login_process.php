<?php
header("Content-Type: application/json"); // Set JSON response
header("Access-Control-Allow-Origin: *"); // Allow cross-origin requests
error_reporting(E_ALL);
ini_set("display_errors", 0); // Change to 0 to prevent errors from being displayed in the output

// session_start(); // Start session
require_once "session_manager.php";
require_once "validation_helper.php";

$response = ["success" => false, "message" => ""]; // Initialize response array

// Helper function to sanitize input
function sanitize_input($data)
{
    return htmlspecialchars(stripslashes(trim($data)));
}

try {
    // Validate email
    if (!empty($_POST["login-email"])) {
        $email = validateEmail($_POST["login-email"]);
    } else {
        throw new Exception("Email is required.");
    }

    // Validate password (basic check - detailed validation happens at registration)
    if (empty($_POST["login-password"])) {
        throw new Exception("Password is required.");
    }
    $pwd = $_POST["login-password"];

    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $response["message"] = "Invalid email format.";
        echo json_encode($response);
        exit();
    }
} catch (Exception $e) {
    $response["message"] = $e->getMessage();
    echo json_encode($response);
    exit();
}

// Connect to database using singleton pattern
try {
    require_once __DIR__ . "/db.php";
    $db = Database::getInstance();
    $conn = $db->getConnection();

    // Prepare SQL query to check user credentials
    $stmt = $conn->prepare(
        "SELECT user_id, email, password, role FROM users WHERE email = ?",
    );
    if (!$stmt) {
        $response["message"] = "SQL error: " . $conn->error;
        echo json_encode($response);
        exit();
    }

    $stmt->bind_param("s", $email);
    $stmt->execute();

    $result = $stmt->get_result();

    // Check if user exists
    if ($result->num_rows === 0) {
        $response["message"] = "Wrong email or password.";
        echo json_encode($response);
        exit();
    }

    $row = $result->fetch_assoc();
    $id = $row["user_id"];
    $db_email = $row["email"];
    $db_password = $row["password"];
    $role = $row["role"];

    // Verify password
    if (!password_verify($pwd, $db_password)) {
        $response["message"] = "Wrong email or password.";
        echo json_encode($response);
        exit();
    }

    // If login is successful, start session and store user role
    $_SESSION["user_id"] = $id;
    $_SESSION["user_email"] = $db_email;
    $_SESSION["user_role"] = $role; // Store the role in the session

    $response["success"] = true;
    $response["message"] = "Login successful!";
    $response["role"] = $role; // Include the role in the response for frontend use

    // Close statement only (connection is singleton-managed)
    $stmt->close();
} catch (Exception $e) {
    $response["message"] = "An error occurred: " . $e->getMessage();
}

echo json_encode($response);
exit();
?>
