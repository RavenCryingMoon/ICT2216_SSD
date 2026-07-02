<?php
ob_start(); // Start output buffering FIRST to catch any stray output
ini_set("display_errors", 0); // Never leak errors into JSON output
ini_set("display_startup_errors", 0);
ini_set("log_errors", 1);
error_reporting(E_ALL);
header("Content-Type: application/json");
require_once "validation_helper.php";
require_once "csrf_helper.php";

// Captured up-front to enforce a constant-time response floor, so the
// "email already exists" path cannot be distinguished by response timing.
$requestStart = microtime(true);

// Rate Limiting Check
if (isset($_SESSION['register_attempts']) && $_SESSION['register_attempts'] >= 5) {
    if (time() - $_SESSION['last_register_attempt'] < 900) { // 15 minutes lockout
        ob_end_clean();
        echo json_encode(['success' => false, 'message' => 'Too many registration attempts. Please try again later.']);
        exit();
    }
    // Reset after 15 mins
    $_SESSION['register_attempts'] = 0;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        ob_end_clean();
        echo json_encode(['success' => false, 'message' => 'Your session has expired. Please refresh the page and try again.']);
        exit();
    }
}

global $fname, $lname, $email, $pwd_hashed, $errorMsg, $success;
$fname = "";
$lname = "";
$email = "";
$pwd = "";
$pwd_hashed = "";
$pwd_confirm = "";
$errorMsg = "";
$role = "user";
$success = true;
try {
    // Validate all inputs using validation helper
    if (!empty($_POST["register-fname"])) {
        $fname = validateName($_POST["register-fname"]);
    } else {
        $errorMsg .= "First name is required.<br>";
        $success = false;
    }

    if (!empty($_POST["register-lname"])) {
        $lname = validateName($_POST["register-lname"]);
    } else {
        $errorMsg .= "Last name is required.<br>";
        $success = false;
    }

    if (!empty($_POST["register-email"])) {
        $email = validateEmail($_POST["register-email"]);
    } else {
        $errorMsg .= "Email is required.<br>";
        $success = false;
    }

    if (!empty($_POST["register-password"])) {
        $pwd = validatePassword($_POST["register-password"]);
        if (isPasswordCompromised($pwd)) {
            throw new Exception('This password has appeared in a known data breach. Please choose a different password.');
        }
        $pwd_hashed = password_hash($pwd, PASSWORD_BCRYPT);
    } else {
        $errorMsg .= "Password is required.<br>";
        $success = false;
    }

    // Validate password confirmation
    if (!empty($_POST["confirm-register-password"])) {
        if (
            $_POST["register-password"] !== $_POST["confirm-register-password"]
        ) {
            $errorMsg .= "Passwords do not match.<br>";
            $success = false;
        }
    } else {
        $errorMsg .= "Password confirmation is required.<br>";
        $success = false;
    }
} catch (Exception $e) {
    $errorMsg .= $e->getMessage() . "<br>";
    $success = false;
}

// If validation failed, return the specific input errors (these reveal nothing
// about whether an account exists) and stop here.
if (!$success) {
    $_SESSION['register_attempts'] = ($_SESSION['register_attempts'] ?? 0) + 1;
    $_SESSION['last_register_attempt'] = time();
    ob_end_clean();
    echo json_encode([
        "success" => false,
        "message" => $errorMsg,
    ]);
    exit();
}

// Validation passed. Instead of creating the account immediately, begin an
// email-verification step: stash the pending registration, send an OTP to the
// address, and respond uniformly whether or not the email already exists.
$_SESSION['register_attempts'] = 0;
beginEmailVerification($fname, $lname, $email, $pwd_hashed, $requestStart);
exit();

/*
 * Helper function that checks input for malicious or unwanted content.
 */
function sanitize_input($data)
{
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/*
 * Begin the email-verification step for a new registration.
 *
 * Stores the pending registration + a one-time code in the session, then emails
 * the code (for a brand-new address) or an "account already exists" notice (for
 * an existing address). The HTTP response is identical in both cases, and the
 * email is sent only AFTER the response is flushed, so neither the response body
 * nor its timing reveals whether the email is already registered.
 */
function beginEmailVerification($fname, $lname, $email, $pwd_hashed, $requestStart)
{
    $genericMessage = "If that email can be used, we've sent a verification code to it. Please check your inbox to finish creating your account.";

    // Determine (server-side only) whether this is a new address.
    $isNew = false;
    try {
        require_once __DIR__ . "/db.php";
        $conn = Database::getInstance()->getConnection();
        $stmt = $conn->prepare("SELECT 1 FROM users WHERE email = ?");
        if ($stmt) {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();
            $isNew = ($stmt->num_rows === 0);
            $stmt->close();
        }
    } catch (Exception $e) {
        // On error, treat as "not new" so no account creation is attempted, but
        // still respond uniformly below.
        error_log("Register existence check failed: " . $e->getMessage());
    }

    // Always create a pending record + OTP, even for an existing email, so the
    // later verification step (verify_register_otp.php) behaves identically and
    // does not leak existence via "no pending registration" vs "invalid code".
    $otp = sprintf("%06d", random_int(0, 999999));
    $_SESSION['pending_registration'] = [
        'fname'      => $fname,
        'lname'      => $lname,
        'email'      => $email,
        'pwd_hashed' => $pwd_hashed,
    ];
    $_SESSION['pending_registration_otp']     = $otp;
    $_SESSION['pending_registration_expires'] = time() + 600; // 10 minutes
    unset($_SESSION['pending_registration_attempts']);

    $json = json_encode([
        "success"             => true,
        "require_verification" => true,
        "message"             => $genericMessage,
    ]);

    // Constant-time floor with jitter to mask the existence-check timing.
    $minMs    = 500;
    $targetMs = $minMs + random_int(0, 200);
    $elapsedMs = (microtime(true) - $requestStart) * 1000;
    if ($elapsedMs < $targetMs) {
        usleep((int) (($targetMs - $elapsedMs) * 1000));
    }

    // Discard any buffered output, persist the session, then flush the response
    // to the client BEFORE doing the (slow) SMTP send.
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    session_write_close();

    if (function_exists('fastcgi_finish_request')) {
        header('Content-Type: application/json');
        echo $json;
        fastcgi_finish_request();
    } else {
        ignore_user_abort(true);
        header('Content-Type: application/json');
        header('Connection: close');
        header('Content-Length: ' . strlen($json));
        echo $json;
        flush();
    }

    require_once __DIR__ . '/mailer.php';
    if ($isNew) {
        sendOtpEmail($email, $otp, 'Account Verification', 10);
    } else {
        // Real owner is told an account already exists; no OTP is sent, so the
        // pending registration can never be completed for an existing email.
        sendAccountExistsEmail($email);
    }
}
?>
