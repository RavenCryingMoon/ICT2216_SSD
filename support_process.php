<?php
require_once 'session_manager.php';
require_once 'db.php';
require_once 'csrf_helper.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['support_error'] = "Invalid request. Please try again.";
        header("Location: support.php");
        exit();
    }

    $email   = htmlspecialchars(strip_tags(trim($_POST['email']   ?? '')));
    $subject = htmlspecialchars(strip_tags(trim($_POST['subject'] ?? '')));
    $message = htmlspecialchars(strip_tags(trim($_POST['message'] ?? '')));

    if (empty($email) || empty($subject) || empty($message)) {
        $_SESSION['support_error'] = "All fields are required.";
        header("Location: support.php");
        exit();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['support_error'] = "Invalid email format.";
        header("Location: support.php");
        exit();
    }

    $db = Database::getInstance()->getConnection();
    $publicToken = bin2hex(random_bytes(16));
    $stmt = $db->prepare("INSERT INTO support_tickets (public_token, email, subject, message) VALUES (?, ?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("ssss", $publicToken, $email, $subject, $message);
        if ($stmt->execute()) {
            $_SESSION['support_msg'] = "Your support ticket has been submitted. Your Ticket Token is: " . $publicToken . ". Please save this token to check your ticket status.";
        } else {
            $_SESSION['support_error'] = "Failed to submit ticket. Please try again.";
        }
        $stmt->close();
    } else {
        $_SESSION['support_error'] = "Database error. Please try again later.";
    }

    header("Location: support.php");
    exit();
} else {
    header("Location: support.php");
    exit();
}
