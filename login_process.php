<?php
header("Content-Type: application/json"); // Set JSON response
header("Access-Control-Allow-Origin: *"); // Allow cross-origin requests
error_reporting(E_ALL);
ini_set("display_errors", 0); // Change to 0 to prevent errors from being displayed in the output

// session_start(); // Start session
require_once "session_manager.php";
require_once "validation_helper.php";

$response = ["success" => false, "message" => ""]; // Initialize response array

// Rate Limiting Check
if (isset($_SESSION['login_attempts']) && $_SESSION['login_attempts'] >= 5) {
    if (time() - $_SESSION['last_login_attempt'] < 900) { // 15 minutes lockout
        $response["message"] = "Too many login attempts. Please try again later.";
        echo json_encode($response);
        exit();
    }
    $_SESSION['login_attempts'] = 0;
}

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
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $logStmt = $conn->prepare("INSERT INTO audit_logs (admin_id, action, target_table, target_id, details, ip_address) VALUES (NULL, 'login_failed', 'users', NULL, ?, ?)");
        if ($logStmt) {
            $details = "Failed login: user not found ($email)";
            $logStmt->bind_param("ss", $details, $ip);
            $logStmt->execute();
            $logStmt->close();
        }
        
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
        $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
        $_SESSION['last_login_attempt'] = time();
        
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $logStmt = $conn->prepare("INSERT INTO audit_logs (admin_id, action, target_table, target_id, details, ip_address) VALUES (NULL, 'login_failed', 'users', ?, 'Failed password attempt', ?)");
        if ($logStmt) {
            $logStmt->bind_param("is", $id, $ip);
            $logStmt->execute();
            $logStmt->close();
        }

        $response["message"] = "Wrong email or password.";
        echo json_encode($response);
        exit();
    }

    $_SESSION['login_attempts'] = 0;

    // Check if 2FA is enabled
    $stmt2fa = $conn->prepare("SELECT is_enabled FROM user_2fa WHERE user_id = ?");
    $has2fa = false;
    if ($stmt2fa) {
        $stmt2fa->bind_param("i", $id);
        $stmt2fa->execute();
        $res2fa = $stmt2fa->get_result();
        if ($res2fa->num_rows > 0) {
            $row2fa = $res2fa->fetch_assoc();
            if ($row2fa['is_enabled']) {
                $has2fa = true;
            }
        }
        $stmt2fa->close();
    }

    if ($has2fa) {
        $_SESSION['2fa_pending'] = true;
        $_SESSION['2fa_user_id'] = $id;
        $_SESSION['2fa_user_email'] = $db_email;
        $_SESSION['2fa_user_role'] = $role;
        
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $logStmt = $conn->prepare("INSERT INTO audit_logs (admin_id, action, target_table, target_id, details, ip_address) VALUES (NULL, 'login_success', 'users', ?, 'Password verified (pending 2FA)', ?)");
        if ($logStmt) {
            $logStmt->bind_param("is", $id, $ip);
            $logStmt->execute();
            $logStmt->close();
        }
        
        $response["success"] = true;
        $response["require_2fa"] = true;
        $response["message"] = "2FA required.";
        $stmt->close();
        echo json_encode($response);
        exit();
    } else {
        // Mandatory 2FA Setup
        $_SESSION['2fa_setup_pending'] = $id;
        $_SESSION['2fa_user_email'] = $db_email;
        $_SESSION['2fa_user_role'] = $role;
        
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $logStmt = $conn->prepare("INSERT INTO audit_logs (admin_id, action, target_table, target_id, details, ip_address) VALUES (NULL, 'login_success', 'users', ?, 'Password verified (pending 2FA setup)', ?)");
        if ($logStmt) {
            $logStmt->bind_param("is", $id, $ip);
            $logStmt->execute();
            $logStmt->close();
        }
        
        $response["success"] = true;
        $response["require_2fa_setup"] = true;
        $response["message"] = "2FA setup required.";
        $stmt->close();
        echo json_encode($response);
        exit();
    }

    // Close statement only (connection is singleton-managed)
    $stmt->close();
} catch (Exception $e) {
    $response["message"] = "An error occurred: " . $e->getMessage();
}

echo json_encode($response);
exit();
?>
