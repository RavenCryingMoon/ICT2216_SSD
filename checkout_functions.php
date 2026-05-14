<?php

/**
 * Validate and sanitize user input.
 *
 * @param string $data The input data to validate.
 * @return string The sanitized input.
 */
function validateInput($data) {
    return trim($data, ENT_QUOTES, 'UTF-8');
}

/**
 * Validate and sanitize all shipping form inputs.
 *
 * @param array $postData The POST data from the form.
 * @return array The sanitized shipping data.
 */
function validateShippingData($postData) {
    $errors = [];

    // Required field validation
    $requiredFields = ['first_name', 'last_name', 'country', 'address', 'city', 'state', 'postal_code', 'phone'];
    foreach ($requiredFields as $field) {
        if (empty($postData[$field])) {
            $errors[$field] = ucfirst(str_replace("_", " ", $field)) . " is required.";
        }
    }

    // Specific validation rules
    if (!empty($postData['postal_code']) && !preg_match('/^\d{4,10}$/', $postData['postal_code'])) {
        $errors['postal_code'] = "Invalid postal code format.";
    }

    if (!empty($postData['phone']) && !preg_match('/^\+?\d{7,15}$/', $postData['phone'])) {
        $errors['phone'] = "Invalid phone number format.";
    }

    // Sanitize inputs without htmlspecialchars
    $sanitized = [
        'first_name' => trim($postData['first_name'] ?? ''),
        'last_name' => trim($postData['last_name'] ?? ''),
        'country' => trim($postData['country'] ?? ''),
        'address' => trim($postData['address'] ?? ''),
        'apartment' => trim($postData['apartment'] ?? ''),
        'city' => trim($postData['city'] ?? ''),
        'state' => trim($postData['state'] ?? ''),
        'postal_code' => trim($postData['postal_code'] ?? ''),
        'phone' => trim($postData['phone'] ?? ''),
    ];

    // Validate field lengths
    if (strlen($sanitized['first_name']) > 50) {
        $errors['first_name'] = "First name exceeds 50 characters.";
    }
    
    if (strlen($sanitized['last_name']) > 50) {
        $errors['last_name'] = "Last name exceeds 50 characters.";
    }
    
    if (strlen($sanitized['country']) > 50) {
        $errors['country'] = "Country exceeds 50 characters.";
    }
    
    if (strlen($sanitized['address']) > 100) {
        $errors['address'] = "Address exceeds 100 characters.";
    }
    
    if (strlen($sanitized['apartment']) > 100) {
        $errors['apartment'] = "Apartment/Suite exceeds 100 characters.";
    }
    
    if (strlen($sanitized['city']) > 50) {
        $errors['city'] = "City exceeds 50 characters.";
    }
    
    if (strlen($sanitized['state']) > 50) {
        $errors['state'] = "State/Province exceeds 50 characters.";
    }
    
    if (strlen($sanitized['postal_code']) > 20) {
        $errors['postal_code'] = "Postal code exceeds 20 characters.";
    }
    
    if (strlen($sanitized['phone']) > 15) {
        $errors['phone'] = "Phone number exceeds 15 characters.";
    }
    
    // Basic format validation for phone (simple pattern)
    if (!empty($sanitized['phone']) && !preg_match('/^\+?[0-9]{10,15}$/', $sanitized['phone'])) {
        $errors['phone'] = "Invalid phone number format.";
    }

    if (!empty($errors)) {
        return ['errors' => $errors];
    }

    return $sanitized;
}

/**
 * Generate a CSRF token and store it in session.
 */
function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify the CSRF token.
 *
 * @param string $token The token received from the form.
 * @return bool True if valid, false otherwise.
 */
function verifyCsrfToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Calculate subtotal, tax, and total for the cart items.
 *
 * @param array $cartItems The array of cart items.
 * @return array An associative array containing subtotal, tax, and total.
 */
function calculateTotals($cartItems, $discount = 0) {
    $subtotal = 0;

    // Calculate subtotal
    foreach ($cartItems as $item) {
        $subtotal += $item['total_price'];
    }

    // Calculate tax (9%)
    $tax = $subtotal * 0.09;
    $duties_fee = 0; // Adjust according
    $shipping_fee = 10.00; // Adjust according

    // Calculate total
    $total = $subtotal + $tax + $shipping_fee + $duties_fee - $discount;
    $total = max(0, $total); // Ensure total is not negative

    return [
        'subtotal' => number_format($subtotal, 2, '.', ''),
        'tax' => number_format($tax, 2, '.', ''),
        'shipping_fee' => number_format($shipping_fee, 2, '.', ''),
        'duties_fee' => number_format($duties_fee, 2, '.', ''),
        'total' => number_format($total, 2, '.', ''),
    ];
}
?>
