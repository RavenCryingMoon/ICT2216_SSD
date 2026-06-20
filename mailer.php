<?php
/**
 * Central email helper built on PHPMailer + SMTP.
 *
 * All outbound mail (OTPs, notifications) should go through this file so SMTP
 * configuration lives in exactly one place. Configuration is read from
 * config.php (which in turn loads .env via phpdotenv).
 *
 * Behaviour when SMTP is not configured (SMTP_HOST empty):
 *   - sendMail() returns false and logs the message body via error_log so that
 *     local development without a mail server still surfaces OTP codes.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

/**
 * Returns true when SMTP credentials are present and mail can actually be sent.
 */
function isMailConfigured(): bool
{
    return defined('SMTP_HOST') && SMTP_HOST !== ''
        && defined('SMTP_USER') && SMTP_USER !== ''
        && defined('SMTP_PASS') && SMTP_PASS !== '';
}

/**
 * Send an email via SMTP.
 *
 * @param string      $toEmail  Recipient address.
 * @param string      $subject  Email subject.
 * @param string      $htmlBody HTML body.
 * @param string|null $altBody  Optional plain-text body (auto-derived if null).
 * @param string|null $toName   Optional recipient display name.
 *
 * @return bool True if the message was handed off to the SMTP server.
 */
function sendMail(string $toEmail, string $subject, string $htmlBody, ?string $altBody = null, ?string $toName = null): bool
{
    if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        error_log("sendMail: refusing to send to invalid address '$toEmail'");
        return false;
    }

    if ($altBody === null) {
        // Strip tags for a reasonable plain-text fallback.
        $altBody = trim(strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $htmlBody)));
    }

    if (!isMailConfigured()) {
        // No SMTP server configured: log instead of sending so dev flows still work.
        error_log('=========================================');
        error_log("MAIL (SMTP not configured) to $toEmail | Subject: $subject");
        error_log($altBody);
        error_log('=========================================');
        return false;
    }

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = (int) SMTP_PORT;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom(SMTP_FROM, 'PRISM Support');
        if ($toName !== null) {
            $mail->addAddress($toEmail, $toName);
        } else {
            $mail->addAddress($toEmail);
        }

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;
        $mail->AltBody = $altBody;

        $mail->send();
        return true;
    } catch (PHPMailerException $e) {
        // $mail->ErrorInfo holds the detailed reason; never expose it to the user.
        error_log("sendMail failed for $toEmail: {$mail->ErrorInfo}");
        return false;
    }
}

/**
 * Send a one-time password email.
 *
 * @param string $toEmail    Recipient address.
 * @param string $otp        The numeric OTP code.
 * @param string $purpose    Human-readable purpose, e.g. "Password Reset".
 * @param int    $ttlMinutes Validity window shown to the user.
 *
 * @return bool True if the message was sent via SMTP.
 */
function sendOtpEmail(string $toEmail, string $otp, string $purpose = 'Verification', int $ttlMinutes = 5): bool
{
    $safeOtp     = htmlspecialchars($otp, ENT_QUOTES, 'UTF-8');
    $safePurpose = htmlspecialchars($purpose, ENT_QUOTES, 'UTF-8');

    $subject = "Your PRISM $safePurpose Code";
    $htmlBody = "
        <div style=\"font-family: Arial, sans-serif; max-width: 480px; margin: auto;\">
            <h2 style=\"color:#111;\">PRISM $safePurpose</h2>
            <p>Use the one-time code below to continue. It expires in <strong>$ttlMinutes minutes</strong>.</p>
            <p style=\"font-size:28px; letter-spacing:6px; font-weight:bold; text-align:center;
                      background:#f4f4f4; padding:16px; border-radius:6px;\">$safeOtp</p>
            <p style=\"color:#666; font-size:13px;\">If you did not request this, you can safely ignore this email.</p>
        </div>";
    $altBody = "Your PRISM $purpose code is: $otp\nIt expires in $ttlMinutes minutes.\nIf you did not request this, you can ignore this email.";

    return sendMail($toEmail, $subject, $htmlBody, $altBody);
}

/**
 * Notify an address that a registration was attempted but an account already
 * exists. Sent instead of an OTP so the sign-up response can stay uniform
 * (enumeration-resistant) while still being helpful to the real account owner.
 *
 * @return bool True if the message was sent via SMTP.
 */
function sendAccountExistsEmail(string $toEmail): bool
{
    $subject  = 'About your PRISM account';
    $htmlBody = "
        <div style=\"font-family: Arial, sans-serif; max-width: 480px; margin: auto;\">
            <h2 style=\"color:#111;\">You already have a PRISM account</h2>
            <p>Someone just tried to register using this email address, but an
               account already exists for it.</p>
            <p>If this was you, simply <strong>log in</strong> instead. If you have
               forgotten your password, use the <strong>Forgot Password</strong>
               option on the login screen.</p>
            <p style=\"color:#666; font-size:13px;\">If this wasn't you, no action is
               needed &mdash; no changes were made to your account.</p>
        </div>";
    $altBody = "You already have a PRISM account.\n\nSomeone just tried to register using this email address, but an account already exists for it.\n\nIf this was you, simply log in instead. If you forgot your password, use the Forgot Password option.\n\nIf this wasn't you, no action is needed - no changes were made to your account.";

    return sendMail($toEmail, $subject, $htmlBody, $altBody);
}
