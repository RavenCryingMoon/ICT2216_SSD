<?php
require_once "session_manager.php";
require_once "db.php";
require_once "csrf_helper.php";
require 'vendor/autoload.php';

use OTPHP\TOTP;

if (!isset($_SESSION['2fa_pending']) || !$_SESSION['2fa_pending']) {
    header("Location: index.php");
    exit();
}

if (!empty($_SESSION['2fa_expires_at']) && time() > (int) $_SESSION['2fa_expires_at']) {
    session_destroy();
    header("Location: index.php?error=Your verification session expired. Please sign in again.");
    exit();
}

$errorMsg = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !validateCsrfToken($_POST['csrf_token'] ?? '')) {
    $errorMsg = "Invalid CSRF token. Please try again.";
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['totp_code'] ?? '');

    if (isset($_SESSION['2fa_attempts']) && $_SESSION['2fa_attempts'] >= 5) {
        session_destroy();
        header("Location: index.php?error=Too many failed 2FA attempts");
        exit();
    }

    $db = Database::getInstance()->getConnection();
    $userId = $_SESSION['2fa_user_id'];

    // Get the TOTP secret
    $stmt = $db->prepare("SELECT totp_secret FROM user_2fa WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $res = $stmt->get_result();
    $secret = null;
    if ($res->num_rows > 0) {
        $secret = $res->fetch_assoc()['totp_secret'];
    }
    $stmt->close();

    $valid = false;
    
    if ($secret) {
        $totp = TOTP::create($secret);
        if ($totp->verify($code)) {
            $valid = true;
        }
    }
    
    // Check backup codes if TOTP fails
    if (!$valid) {
        $stmt = $db->prepare("SELECT code_id, code_hash FROM user_2fa_backup_codes WHERE user_id = ? AND used = 0");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            if (password_verify($code, $row['code_hash'])) {
                $valid = true;
                // Mark as used
                $upd = $db->prepare("UPDATE user_2fa_backup_codes SET used = 1 WHERE code_id = ?");
                $upd->bind_param("i", $row['code_id']);
                $upd->execute();
                $upd->close();
                break;
            }
        }
        $stmt->close();
    }

    if ($valid) {
        // Rotate the session ID to prevent session fixation attacks.
        session_regenerate_id(true);
        $_SESSION['user_id'] = $_SESSION['2fa_user_id'];
        $_SESSION['user_email'] = $_SESSION['2fa_user_email'];
        $_SESSION['user_role'] = $_SESSION['2fa_user_role'];
        unset($_SESSION['2fa_pending']);
        unset($_SESSION['2fa_user_id']);
        unset($_SESSION['2fa_user_email']);
        unset($_SESSION['2fa_user_role']);
        unset($_SESSION['2fa_attempts']);
        unset($_SESSION['2fa_expires_at']);
        
        if ($_SESSION['user_role'] === 'admin') {
            header("Location: dev.php");
        } else {
            header("Location: index.php");
        }
        exit();
    } else {
        $_SESSION['2fa_attempts'] = ($_SESSION['2fa_attempts'] ?? 0) + 1;
        $errorMsg = "Invalid authentication code.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include "inc/head.php"; ?>
    <link rel="stylesheet" href="css/main.css">
    <style>
        .container-2fa { max-width: 400px; margin: 100px auto; padding: 20px; background: white; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); color: black; }
        .container-2fa h2 { text-align: center; }
        .container-2fa form { display: flex; flex-direction: column; gap: 15px; }
        .container-2fa input { padding: 10px; font-size: 16px; text-align: center; letter-spacing: 2px;}
        .container-2fa button { padding: 10px; background-color: #000; color: white; border: none; cursor: pointer; border-radius: 4px; }
        .error { color: red; text-align: center; }
    </style>
</head>
<body>
    <header>
        <?php include "inc/banner.php"; ?>
        <?php include "inc/nav.php"; ?>
    </header>
    <?php include "inc/cart.php"; ?>
    <?php include "inc/register.php"; ?>
    <?php include "inc/login.php"; ?>
    
    <main class="container-2fa">
        <h2>Two-Factor Authentication</h2>
        <p style="text-align:center">Enter the 6-digit code from your authenticator app, or a backup code.</p>
        <?php if ($errorMsg): ?>
            <p class="error"><?php echo htmlspecialchars($errorMsg); ?></p>
        <?php endif; ?>
        <form method="POST" action="verify_2fa.php">
            <?php echo getCsrfTokenField(); ?>
            <input type="text" name="totp_code" required autofocus autocomplete="off" placeholder="000000" inputmode="numeric" pattern="[0-9]{6,16}" minlength="6" maxlength="16" title="Enter a 6-digit authenticator code or backup code">
            <button type="submit">Verify</button>
        </form>
    </main>
    <?php include "inc/footer.php"; ?>
</body>
</html>
