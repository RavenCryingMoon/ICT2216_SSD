<?php
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');
require_once "validation_helper.php";
require_once "db.php";
require_once "error_helper.php";

try {
    require_once "session_manager.php";
    require_once "csrf_helper.php";

    requireCsrf();

    // Check authorization flag
    if (!isset($_SESSION['reset_authorized_email'])) {
        throw new Exception("Unauthorized reset attempt. Please complete 2FA verification.");
    }
    
    // Validate input existence
    if (!isset($_POST['new-password'], $_POST['confirm-password'])) {
        throw new Exception("All fields are required.");
    }

    $email = $_SESSION['reset_authorized_email'];
    $newPassword = $_POST['new-password'];
    $confirmPassword = $_POST['confirm-password'];

    // Password match validation
    if ($newPassword !== $confirmPassword) {
        throw new Exception("Passwords do not match.");
    }

    // Password strength validation using helper
    validatePassword($newPassword);

    // Screen against known-compromised passwords
    if (isPasswordCompromised($newPassword)) {
        throw new Exception("This password has appeared in a known data breach. Please choose a different password.");
    }

    // Hash the validated password
    $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);

    // Get database connection
    $db = Database::getInstance()->getConnection();
    
    // Update password with rate limiting check
    if (isset($_SESSION['password_reset_attempts']) && $_SESSION['password_reset_attempts'] >= 3) {
        if (time() - $_SESSION['last_reset_attempt'] < 900) { // 15 minutes lockout
            throw new Exception("Too many reset attempts. Please try again later.");
        }
        $_SESSION['password_reset_attempts'] = 0;
    }

    // Update the password and clear any brute-force lockout, so resetting the
    // password immediately restores access to a locked-out account.
    $stmt = $db->prepare("UPDATE users SET password = ?, failed_login_attempts = 0, locked_until = NULL WHERE email = ?");
    if (!$stmt) {
        throw new Exception("Database error occurred");
    }

    $stmt->bind_param("ss", $hashedPassword, $email);
    if (!$stmt->execute()) {
        throw new Exception("Failed to update password");
    }

    if ($stmt->affected_rows === 0) {
        // Increment attempt counter but don't reveal email existence
        $_SESSION['password_reset_attempts'] = ($_SESSION['password_reset_attempts'] ?? 0) + 1;
        $_SESSION['last_reset_attempt'] = time();
        throw new Exception("Password reset failed");
    }

    // Success
    unset($_SESSION['reset_authorized_email']);
    
    echo json_encode([
        "success" => true,
        "message" => "Password has been reset successfully."
    ]);

} catch (Exception $e) {
    error_log("Password reset error: " . $e->getMessage());
    echo json_encode([
        "success" => false,
        "message" => safeErrorMessage($e)
    ]);
}