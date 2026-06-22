<?php
session_start();
require_once 'db.php';
require_once 'validation_helper.php';
require_once 'csrf_helper.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['support_error'] = "Invalid CSRF token. Please try again.";
        header("Location: support.php");
        exit();
    }
    $email = sanitizeInput($_POST['email'] ?? '');
    $subject = sanitizeInput($_POST['subject'] ?? '');
    $message = sanitizeInput($_POST['message'] ?? '');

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
    $stmt = $db->prepare("INSERT INTO support_tickets (email, subject, message) VALUES (?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("sss", $email, $subject, $message);
        if ($stmt->execute()) {
            $ticket_id = $stmt->insert_id;
            $_SESSION['support_msg'] = "Your support ticket has been submitted. Your Ticket ID is: " . $ticket_id . ". Please save this ID to check your ticket status.";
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
