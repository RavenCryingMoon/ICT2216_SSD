<?php
// Enable error reporting for debugging
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

require_once "session_manager.php";
require_once "csrf_helper.php";

header('Content-Type: application/json');

requireCsrf();

// Captured up-front so we can enforce a constant-time response floor below,
// masking the timing difference between existing and non-existing accounts.
$requestStart = microtime(true);

// Validate input
if (!isset($_POST['forgot-email']) || empty($_POST['forgot-email'])) {
    echo json_encode(["success" => false, "message" => "Email is required."]);
    exit;
}

$email = sanitize_input($_POST['forgot-email']);

// Reject malformed addresses. (This does not reveal account existence.)
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(["success" => false, "message" => "Please enter a valid email address."]);
    exit;
}

// Single uniform response used for every valid-format email, so an attacker
// cannot tell from the reply whether the account exists.
$genericMessage = "If an account with that email exists, a one-time password has been sent. Please check your inbox.";

// Database connection via singleton
try {
    require_once __DIR__ . '/db.php';
    $db = Database::getInstance();
    $conn = $db->getConnection();
} catch (Exception $e) {
    echo json_encode(["success" => false, "message" => "Database connection failed."]);
    exit;
}

try {
    // Look up the account. Whether it exists must NOT be revealed to the client.
    $stmt = $conn->prepare("SELECT user_id, role FROM users WHERE email = ?");
    if (!$stmt) {
        // Never leak DB internals to the user.
        error_log("Forgot password SQL prepare failed: " . $conn->error);
        echo json_encode(["success" => false, "message" => "An error occurred. Please try again later."]);
        $conn->close();
        exit;
    }

    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    $userExists = false;
    $userId = 0;
    $role = null;
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $userId = (int) $row['user_id'];
        $role = $row['role'];
        $userExists = true;
    }
    $stmt->close();

    // Always establish an identical reset session + OTP, regardless of whether the
    // account exists. This removes the enumeration signal from BOTH this step and
    // the later OTP-verification step (verify_reset_2fa.php), which would otherwise
    // respond differently ("Invalid session state" vs "Invalid verification code").
    $otp = sprintf("%06d", random_int(0, 999999));
    $otpHash = hash('sha256', $otp);
    $_SESSION['reset_user_email'] = $email;
    $_SESSION['reset_user_id'] = $userId;
    $_SESSION['reset_email_otp'] = $otp;
    $_SESSION['reset_email_otp_expires'] = time() + 300; // 5 minutes
    $_SESSION['reset_email_otp_hash'] = $otpHash;
    unset($_SESSION['reset_2fa_attempts'], $_SESSION['last_reset_2fa_attempt']);

    // Only actually deliver the OTP to real, non-admin accounts. Non-existent
    // emails have nowhere to send; admins cannot reset via this flow. In both
    // cases the OTP simply never arrives, so the flow cannot be completed -- but
    // the response and verification behaviour stay identical to a real account.
    $shouldSend = ($userExists && $role !== 'admin');
    $json = json_encode(["success" => true, "message" => $genericMessage]);

    // --- Constant-time floor ---
    // Pad every request to a minimum duration (plus jitter) so the cheap
    // "account not found" path cannot be distinguished from the work done for a
    // real account by measuring how quickly the server replies.
    $minMs    = 500;
    $targetMs = $minMs + random_int(0, 200);
    $elapsedMs = (microtime(true) - $requestStart) * 1000;
    if ($elapsedMs < $targetMs) {
        usleep((int) (($targetMs - $elapsedMs) * 1000));
    }

    // Persist the session before any slow, post-response work.
    session_write_close();

    // --- Deliver the response BEFORE the SMTP send ---
    // The email is only sent for real, non-admin accounts and can take 1-2s.
    // Flushing the response first keeps the client-visible timing identical for
    // every email, so SMTP latency does not become an enumeration oracle.
    if (function_exists('fastcgi_finish_request')) {
        echo $json;
        fastcgi_finish_request();
    } else {
        // Apache / mod_php fallback: close the connection but keep executing.
        ignore_user_abort(true);
        header('Connection: close');
        header('Content-Length: ' . strlen($json));
        echo $json;
        while (ob_get_level() > 0) {
            ob_end_flush();
        }
        flush();
    }

    if ($shouldSend) {
        require_once 'mailer.php';
        sendOtpEmail($email, $otp, 'Password Reset', 5);
    }
    exit;
} catch (Exception $e) {
    error_log("Forgot password error: " . $e->getMessage());
    echo json_encode(["success" => false, "message" => "An error occurred. Please try again later."]);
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