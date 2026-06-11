<?php
// Enable error reporting for debugging
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

require_once "session_manager.php";

header('Content-Type: application/json');

// Validate input
if (!isset($_POST['forgot-email']) || empty($_POST['forgot-email'])) {
    echo json_encode(["success" => false, "message" => "Email is required."]);
    exit;
}

$email = sanitize_input($_POST['forgot-email']);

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
    // Check if email exists
    $stmt = $conn->prepare("SELECT user_id, role FROM users WHERE email = ?");
    if (!$stmt) {
        echo json_encode(["success" => false, "message" => "SQL error: " . $conn->error]);
        $conn->close();
        exit;
    }

    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $userId = $row['user_id'];
        $role = $row['role'];
        
        if ($role === 'admin') {
            echo json_encode(["success" => false, "message" => "Admins cannot reset their password via this flow. Please contact another administrator via the Admin Dashboard."]);
            $stmt->close();
            $conn->close();
            exit;
        }
        
        // Check 2FA
        $stmt2fa = $conn->prepare("SELECT is_enabled FROM user_2fa WHERE user_id = ?");
        $stmt2fa->bind_param("i", $userId);
        $stmt2fa->execute();
        $res2fa = $stmt2fa->get_result();
        
        $has2fa = ($res2fa->num_rows > 0 && $res2fa->fetch_assoc()['is_enabled']);
        
        // Setup session for reset authorization
        $_SESSION['reset_user_email'] = $email;
        $_SESSION['reset_user_id'] = $userId;
        
        // Generate Email OTP
        $otp = sprintf("%06d", mt_rand(0, 999999));
        $_SESSION['reset_email_otp'] = $otp;
        $_SESSION['reset_email_otp_expires'] = time() + 300; // 5 minutes
        
        require_once 'config.php';
        if (defined('SMTP_HOST') && SMTP_HOST !== '') {
            require_once 'vendor/autoload.php';
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            try {
                $mail->isSMTP();
                $mail->Host       = SMTP_HOST;
                $mail->SMTPAuth   = true;
                $mail->Username   = SMTP_USER;
                $mail->Password   = SMTP_PASS;
                $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port       = SMTP_PORT;

                $mail->setFrom(SMTP_FROM, 'PRISM Support');
                $mail->addAddress($email);

                $mail->isHTML(true);
                $mail->Subject = 'Your PRISM Password Reset OTP';
                $mail->Body    = "Your password reset OTP is: <b>$otp</b><br>It expires in 5 minutes.";
                $mail->AltBody = "Your password reset OTP is: $otp\nIt expires in 5 minutes.";

                $mail->send();
            } catch (Exception $e) {
                error_log("Message could not be sent. Mailer Error: {$mail->ErrorInfo}");
            }
        } else {
            error_log("=========================================");
            error_log("PASSWORD RESET OTP FOR $email IS: $otp");
            error_log("=========================================");
        }
        
        if ($has2fa) {
            echo json_encode([
                "success" => true, 
                "require_2fa" => true, 
                "message" => "Please use the OTP sent to your email to verify your identity."
            ]);
        } else {
            echo json_encode([
                "success" => true, 
                "require_2fa" => false, 
                "message" => "Please use the OTP sent to your email to verify your identity."
            ]);
        }
        $stmt2fa->close();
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