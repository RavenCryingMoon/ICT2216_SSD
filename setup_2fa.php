<?php
require_once "session_manager.php";
require_once "db.php";
require_once "csrf_helper.php";
require_once "totp_helper.php"; // in-house RFC 6238 TOTP (replaces spomky-labs/otphp)
require 'vendor/autoload.php';  // still needed for the QR-code renderer below

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

if (!isLoggedIn() && !isset($_SESSION['2fa_setup_pending'])) {
    header("Location: index.php");
    exit();
}

$db = Database::getInstance()->getConnection();
$userId = $_SESSION['2fa_setup_pending'] ?? getCurrentUserId();

// Check if already enabled
$stmt = $db->prepare("SELECT is_enabled FROM user_2fa WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows > 0 && $res->fetch_assoc()['is_enabled']) {
    header("Location: profile.php");
    exit();
}
$stmt->close();

$totp = TOTP::create();
$emailLabel = $_SESSION['user_email'] ?? $_SESSION['2fa_user_email'] ?? 'User';
$totp->setLabel($emailLabel);
$totp->setIssuer('PRISM');
$secret = $totp->getSecret();
$qrCodeUrl = $totp->getProvisioningUri();

$options = new QROptions([
    'outputInterface' => \chillerlan\QRCode\Output\QRMarkupSVG::class,
    'eccLevel'        => \chillerlan\QRCode\Common\EccLevel::L,
]);
$qrcode = (new QRCode($options))->render($qrCodeUrl);

$errorMsg = "";
$success = false;
$backupCodes = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !validateCsrfToken($_POST['csrf_token'] ?? '')) {
    $errorMsg = "Invalid CSRF token. Please try again.";
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = $_POST['totp_code'] ?? '';
    $postedSecret = $_POST['secret'] ?? '';

    $verifyTotp = TOTP::create($postedSecret);
    if ($verifyTotp->verify($code)) {
        // Generate backup codes
        for ($i = 0; $i < 8; $i++) {
            $bc = bin2hex(random_bytes(4)); // 8 chars
            $backupCodes[] = $bc;
        }
        
        $db->begin_transaction();
        try {
            // Delete old 2FA info
            $del1 = $db->prepare("DELETE FROM user_2fa WHERE user_id = ?");
            $del1->bind_param("i", $userId);
            $del1->execute();
            
            $del2 = $db->prepare("DELETE FROM user_2fa_backup_codes WHERE user_id = ?");
            $del2->bind_param("i", $userId);
            $del2->execute();
            
            $ins1 = $db->prepare("INSERT INTO user_2fa (user_id, totp_secret, is_enabled) VALUES (?, ?, 1)");
            $ins1->bind_param("is", $userId, $postedSecret);
            $ins1->execute();
            
            $ins2 = $db->prepare("INSERT INTO user_2fa_backup_codes (user_id, code_hash, used) VALUES (?, ?, 0)");
            foreach ($backupCodes as $bc) {
                $hash = password_hash($bc, PASSWORD_BCRYPT);
                $ins2->bind_param("is", $userId, $hash);
                $ins2->execute();
            }
            $db->commit();
            
            // If the user was pending setup, fully log them in now
            if (isset($_SESSION['2fa_setup_pending'])) {
                // Rotate session ID to prevent session fixation attacks.
                session_regenerate_id(true);
                $_SESSION['user_id'] = $_SESSION['2fa_setup_pending'];
                $_SESSION['user_email'] = $_SESSION['2fa_user_email'];
                $_SESSION['user_role'] = $_SESSION['2fa_user_role'] ?? 'user';
                unset($_SESSION['2fa_setup_pending']);
                unset($_SESSION['2fa_user_email']);
                unset($_SESSION['2fa_user_role']);
            }
            
            $success = true;
        } catch (Exception $e) {
            $db->rollback();
            $errorMsg = "Failed to enable 2FA.";
        }
    } else {
        $errorMsg = "Invalid code. Please try again.";
        // Reset secret to the posted one so QR code matches
        $totp = TOTP::create($postedSecret);
        $emailLabel = $_SESSION['user_email'] ?? $_SESSION['2fa_user_email'] ?? 'User';
        $totp->setLabel($emailLabel);
        $totp->setIssuer('PRISM');
        $secret = $totp->getSecret();
        $qrcode = (new QRCode($options))->render($totp->getProvisioningUri());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include "inc/head.php"; ?>
    <link rel="stylesheet" href="css/main.css">
    <style>
        .container-2fa { max-width: 600px; margin: 50px auto; padding: 20px; background: white; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); color: black; }
        .container-2fa h2 { text-align: center; color: black; }
        .qr-code { text-align: center; margin: 20px 0; }
        .qr-code img { max-width: 200px; }
        .backup-codes { background: #f4f4f4; padding: 15px; border-radius: 5px; font-family: monospace; text-align: center; font-size: 18px; letter-spacing: 2px;}
        .error { color: red; text-align: center; }
        .container-2fa p { color: black; }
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
        <?php if ($success): ?>
            <h2>2FA Enabled Successfully!</h2>
            <p>Please save these backup codes in a safe place. They will only be shown once.</p>
            <div class="backup-codes">
                <?php foreach($backupCodes as $bc): ?>
                    <div><?php echo htmlspecialchars($bc); ?></div>
                <?php endforeach; ?>
            </div>
            <br>
            <div style="text-align: center;">
                <button onclick="window.location.href='profile.php'" style="padding: 10px; background-color: #000; color: white; border: none; cursor: pointer; border-radius: 4px;">Return to Profile</button>
            </div>
        <?php else: ?>
            <h2>Setup Two-Factor Authentication</h2>
            <p>1. Scan the QR code below with your authenticator app (like Google Authenticator or Authy).</p>
            <div class="qr-code">
                <img src="<?php echo $qrcode; // nosemgrep: php.lang.security.injection.echoed-request.echoed-request ?>" alt="QR Code" />
            </div>
            <p style="text-align:center">Or enter this code manually: <strong><?php echo htmlspecialchars($secret); ?></strong></p>
            
            <p>2. Enter the 6-digit code generated by the app to verify.</p>
            <?php if ($errorMsg): ?>
                <p class="error"><?php echo htmlspecialchars($errorMsg); ?></p>
            <?php endif; ?>
            <form method="POST" action="setup_2fa.php" style="display: flex; flex-direction: column; gap: 15px; align-items:center;">
                <?php echo getCsrfTokenField(); ?>
                <input type="hidden" name="secret" value="<?php echo htmlspecialchars($secret); ?>">
                <input type="text" name="totp_code" required autofocus autocomplete="off" placeholder="000000" style="padding: 10px; font-size: 16px; text-align: center; letter-spacing: 2px;">
                <div>
                    <button type="submit" style="padding: 10px 20px; background-color: #000; color: white; border: none; cursor: pointer; border-radius: 4px;">Verify and Enable</button>
                    <button type="button" onclick="window.location.href='profile.php'" style="padding: 10px 20px; background-color: #ccc; color: black; border: none; cursor: pointer; border-radius: 4px;">Cancel</button>
                </div>
            </form>
        <?php endif; ?>
    </main>
    <?php include "inc/footer.php"; ?>
</body>
</html>
