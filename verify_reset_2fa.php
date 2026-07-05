<?php
header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', 0);

require_once 'session_manager.php';
require_once 'db.php';
require_once 'csrf_helper.php';
require_once 'vendor/autoload.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["success" => false, "message" => "Invalid request method."]);
    exit();
}

requireCsrf();

if (!isset($_SESSION['reset_user_id']) || !isset($_SESSION['reset_user_email'])) {
    echo json_encode(["success" => false, "message" => "Invalid session state. Please restart password reset."]);
    exit();
}

$code = $_POST['code'] ?? '';
$code = trim(preg_replace('/\s+/', '', $code));

if (empty($code)) {
    echo json_encode(["success" => false, "message" => "Verification code is required."]);
    exit();
}

$userId = $_SESSION['reset_user_id'];
$db = Database::getInstance()->getConnection();

// Rate limiting (simple)
if (isset($_SESSION['reset_2fa_attempts']) && $_SESSION['reset_2fa_attempts'] >= 5) {
    if (time() - $_SESSION['last_reset_2fa_attempt'] < 900) {
        echo json_encode(["success" => false, "message" => "Too many attempts. Please try again later."]);
        exit();
    }
    $_SESSION['reset_2fa_attempts'] = 0;
}

try {
    // Check the OTP against its hash. The plaintext OTP is never stored in the
    // session, so this comparison (not a prior plaintext match) is the only
    // gate -- and it must run in constant time to avoid leaking timing info.
    $expectedHash = $_SESSION['reset_email_otp_hash'] ?? null;
    if ($expectedHash !== null && hash_equals($expectedHash, hash('sha256', $code))) {
        if (time() <= $_SESSION['reset_email_otp_expires']) {
            $_SESSION['reset_authorized_email'] = $_SESSION['reset_user_email'];
            unset($_SESSION['reset_user_email'], $_SESSION['reset_user_id'], $_SESSION['reset_2fa_attempts'], $_SESSION['reset_email_otp_expires'], $_SESSION['reset_email_otp_hash']);

            echo json_encode(["success" => true, "message" => "Email OTP verified."]);
            exit();
        } else {
            echo json_encode(["success" => false, "message" => "Email OTP has expired. Please request a new one."]);
            exit();
        }
    }

    // Failed attempt
    $_SESSION['reset_2fa_attempts'] = ($_SESSION['reset_2fa_attempts'] ?? 0) + 1;
    $_SESSION['last_reset_2fa_attempt'] = time();
    echo json_encode(["success" => false, "message" => "Invalid verification code."]);

} catch (Exception $e) {
    error_log("verify_reset_2fa: " . $e->getMessage());
    echo json_encode(["success" => false, "message" => "An error occurred. Please try again later."]);
}
?>
