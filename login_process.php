<?php
header("Content-Type: application/json"); // Set JSON response
error_reporting(E_ALL);
ini_set("display_errors", 0); // Change to 0 to prevent errors from being displayed in the output

// session_start(); // Start session
require_once "session_manager.php";
require_once "validation_helper.php";
require_once "csrf_helper.php";

requireCsrf();

$response = ["success" => false, "message" => ""]; // Initialize response array

// Account lockout policy. This is enforced in the database against the account
// itself, so it cannot be bypassed by dropping the session cookie (as a purely
// session-based counter could).
if (!defined('MAX_LOGIN_ATTEMPTS')) {
    define('MAX_LOGIN_ATTEMPTS', 5);
}
if (!defined('LOCKOUT_MINUTES')) {
    define('LOCKOUT_MINUTES', 15);
}

// Helper function to sanitize input
function sanitize_input($data)
{
    return htmlspecialchars(stripslashes(trim($data)));
}

// Helper to append a row to the security audit log.
function logAudit($conn, $action, $targetId, $details, $ip)
{
    $logStmt = $conn->prepare("INSERT INTO audit_logs (admin_id, action, target_table, target_id, details, ip_address) VALUES (NULL, ?, 'users', ?, ?, ?)");
    if ($logStmt) {
        $logStmt->bind_param("siss", $action, $targetId, $details, $ip);
        $logStmt->execute();
        $logStmt->close();
    }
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

    $clientIp = getClientIp();
    if (isIpRateLimited($conn, $clientIp, 20, 3600)) {
        $response["message"] = "Too many login attempts from your IP address. Please try again later.";
        $response["rate_limited"] = true;
        echo json_encode($response);
        exit();
    }

    // Prepare SQL query to check user credentials
    $stmt = $conn->prepare(
        "SELECT user_id, email, password, role, failed_login_attempts,
                (locked_until IS NOT NULL AND locked_until > NOW()) AS is_locked
         FROM users WHERE email = ?",
    );
    if (!$stmt) {
        error_log("login_process: prepare failed: " . $conn->error);
        $response["message"] = "An error occurred. Please try again later.";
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
    $failedAttempts = (int) ($row["failed_login_attempts"] ?? 0);
    // Whether the account is currently locked is evaluated by the database
    // (locked_until > NOW()), avoiding any PHP/MySQL timezone mismatch.
    $isLocked = (int) ($row["is_locked"] ?? 0) === 1;
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;

    $lockMessage = "Your account has been temporarily locked due to multiple failed login attempts. Please try again later, or reset your password to regain access now.";

    // If the account is currently locked, reject before even checking the password.
    if ($isLocked) {
        logAudit($conn, 'login_locked', $id, 'Login blocked: account is locked', $ip);
        $response["message"] = $lockMessage;
        $response["locked"] = true;
        echo json_encode($response);
        exit();
    }

    // Verify password
    if (!password_verify($pwd, $db_password)) {
        $failedAttempts++;
        $justLocked = false;

        if ($failedAttempts >= MAX_LOGIN_ATTEMPTS) {
            // Lock the account for the cooldown window; reset the counter so it
            // starts clean after the lock expires.
            $mins = LOCKOUT_MINUTES;
            $lockStmt = $conn->prepare("UPDATE users SET failed_login_attempts = 0, locked_until = DATE_ADD(NOW(), INTERVAL ? MINUTE) WHERE user_id = ?");
            if ($lockStmt) {
                $lockStmt->bind_param("ii", $mins, $id);
                $lockStmt->execute();
                $lockStmt->close();
            }
            $justLocked = true;
            logAudit($conn, 'login_lockout', $id, 'Account locked after ' . MAX_LOGIN_ATTEMPTS . ' failed attempts', $ip);
        } else {
            $updStmt = $conn->prepare("UPDATE users SET failed_login_attempts = ? WHERE user_id = ?");
            if ($updStmt) {
                $updStmt->bind_param("ii", $failedAttempts, $id);
                $updStmt->execute();
                $updStmt->close();
            }
            logAudit($conn, 'login_failed', $id, 'Failed password attempt', $ip);
        }

        if ($justLocked) {
            $response["message"] = $lockMessage;
            $response["locked"] = true;
        } else {
            $response["message"] = "Wrong email or password.";
        }
        echo json_encode($response);
        exit();
    }

    // Successful password: clear any failed-attempt / lock state on the account.
    $clearStmt = $conn->prepare("UPDATE users SET failed_login_attempts = 0, locked_until = NULL WHERE user_id = ?");
    if ($clearStmt) {
        $clearStmt->bind_param("i", $id);
        $clearStmt->execute();
        $clearStmt->close();
    }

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
        $_SESSION['2fa_expires_at'] = time() + 120;
        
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
    error_log("login_process: " . $e->getMessage());
    $response["message"] = "An error occurred. Please try again later.";
}

echo json_encode($response);
exit();
?>
