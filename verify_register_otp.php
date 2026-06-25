<?php
/**
 * Step 2 of registration: verify the email OTP and, if valid, create the
 * account. The pending registration data was stashed in the session by
 * process_register.php.
 */
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once 'session_manager.php';
require_once 'csrf_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["success" => false, "message" => "Invalid request method."]);
    exit();
}

if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
    echo json_encode(["success" => false, "message" => "Your session has expired. Please refresh the page and try again."]);
    exit();
}

if (!isset(
    $_SESSION['pending_registration'],
    $_SESSION['pending_registration_otp'],
    $_SESSION['pending_registration_expires']
)) {
    echo json_encode(["success" => false, "message" => "No pending registration. Please sign up again."]);
    exit();
}

/**
 * Remove all pending-registration session state.
 */
function clearPendingRegistration(): void
{
    unset(
        $_SESSION['pending_registration'],
        $_SESSION['pending_registration_otp'],
        $_SESSION['pending_registration_expires'],
        $_SESSION['pending_registration_attempts']
    );
}

// Limit OTP guesses.
if (isset($_SESSION['pending_registration_attempts']) && $_SESSION['pending_registration_attempts'] >= 5) {
    clearPendingRegistration();
    echo json_encode(["success" => false, "message" => "Too many incorrect attempts. Please sign up again."]);
    exit();
}

// Expiry.
if (time() > $_SESSION['pending_registration_expires']) {
    clearPendingRegistration();
    echo json_encode(["success" => false, "message" => "Verification code expired. Please sign up again."]);
    exit();
}

$code = trim(preg_replace('/\s+/', '', $_POST['otp'] ?? ''));

// Constant-time comparison; never reveals how close the guess was.
if ($code === '' || !hash_equals($_SESSION['pending_registration_otp'], $code)) {
    $_SESSION['pending_registration_attempts'] = ($_SESSION['pending_registration_attempts'] ?? 0) + 1;
    echo json_encode(["success" => false, "message" => "Invalid verification code."]);
    exit();
}

// OTP is valid: create the account now.
$reg = $_SESSION['pending_registration'];

require_once 'db.php';
try {
    $conn = Database::getInstance()->getConnection();
    $role = 'user';

    $stmt = $conn->prepare(
        "INSERT INTO users (first_name, last_name, email, password, role) VALUES (?, ?, ?, ?, ?)"
    );
    if (!$stmt) {
        error_log("verify_register_otp: prepare failed: " . $conn->error);
        echo json_encode(["success" => false, "message" => "An error occurred. Please try again later."]);
        exit();
    }

    $stmt->bind_param("sssss", $reg['fname'], $reg['lname'], $reg['email'], $reg['pwd_hashed'], $role);
    $ok    = $stmt->execute();
    $errno = $stmt->errno;
    $stmt->close();

    // One-time use: clear pending state whether or not the insert succeeded.
    clearPendingRegistration();

    if (!$ok) {
        if ($errno === 1062) {
            // UNIQUE violation: an account for this email already exists
            // (e.g. created in a race). Don't create a duplicate.
            echo json_encode(["success" => false, "message" => "This account could not be created. Please try logging in instead."]);
        } else {
            error_log("verify_register_otp: insert failed errno=$errno");
            echo json_encode(["success" => false, "message" => "An error occurred. Please try again later."]);
        }
        exit();
    }

    echo json_encode(["success" => true, "message" => "Email verified. Your account has been created."]);
} catch (Exception $e) {
    error_log("verify_register_otp error: " . $e->getMessage());
    echo json_encode(["success" => false, "message" => "An error occurred. Please try again later."]);
}
