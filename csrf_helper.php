<?php
require_once "session_manager.php";

function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCsrfToken($token) {
    if (empty($_SESSION['csrf_token']) || empty($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        return false;
    }
    return true;
}

function getCsrfTokenField() {
    $token = generateCsrfToken();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
}

/**
 * Extract the CSRF token a client sent, regardless of transport.
 * Supports: POST form field (forms / FormData) and the X-CSRF-Token
 * header (used by JSON fetch requests via the global auto-attach script).
 */
function getRequestCsrfToken() {
    if (!empty($_POST['csrf_token'])) {
        return $_POST['csrf_token'];
    }
    $headers = [
        $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '',   // X-CSRF-Token
        $_SERVER['HTTP_X_XSRF_TOKEN'] ?? '',   // X-XSRF-Token (common alias)
    ];
    foreach ($headers as $h) {
        if (!empty($h)) {
            return $h;
        }
    }
    return '';
}

/**
 * Guard for state-changing endpoints. Validates the request's CSRF token and,
 * if invalid, emits a 403 JSON error and stops. Call this at the top of any
 * POST handler that mutates state.
 */
function requireCsrf() {
    if (!validateCsrfToken(getRequestCsrfToken())) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Your session has expired. Please refresh the page and try again.']);
        exit();
    }
}
?>
