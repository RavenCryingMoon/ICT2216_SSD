<?php
function validateEmail($email) {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception('Invalid email format');
    }
    return htmlspecialchars(strip_tags($email));
}

function validateName($name) {
    if (!preg_match("/^[a-zA-Z\s]{1,50}$/", $name)) {
        throw new Exception('Name must contain only letters and spaces, max 50 characters');
    }
    return htmlspecialchars(strip_tags($name));
}

function validatePhone($phone) {
    if (!preg_match("/^\+?[0-9]{8,15}$/", $phone)) {
        throw new Exception('Invalid phone number format');
    }
    return htmlspecialchars(strip_tags($phone));
}

function validatePassword($password) {
    if (strlen($password) < 8) {
        throw new Exception('Password must be at least 8 characters long');
    }
    return $password;
}

/*
 * Screens a password against the Have I Been Pwned "Pwned Passwords" database
 * using the k-Anonymity model: only the first 5 characters of the SHA-1 hash
 * are sent to the API, never the password itself or its full hash.
 *
 * Fails open (returns false) if the API can't be reached, so a third-party
 * outage never blocks registration/reset; the failure is logged for visibility.
 */
function isPasswordCompromised($password) {
    $sha1 = strtoupper(sha1($password));
    $prefix = substr($sha1, 0, 5);
    $suffix = substr($sha1, 5);

    $context = stream_context_create([
        'http' => [
            'method'        => 'GET',
            'header'        => "User-Agent: ICT2216-SSD-PasswordScreening\r\n",
            'timeout'       => 3,
            'ignore_errors' => true,
        ],
    ]);

    $response = @file_get_contents("https://api.pwnedpasswords.com/range/{$prefix}", false, $context);
    $statusLine = $http_response_header[0] ?? '';

    if ($response === false || strpos($statusLine, '200') === false) {
        error_log("Pwned Passwords API check failed: " . ($statusLine ?: 'no response'));
        return false;
    }

    foreach (explode("\r\n", $response) as $line) {
        $parts = explode(':', $line);
        if (count($parts) !== 2) {
            continue;
        }
        [$hashSuffix, ] = $parts;
        if (strcasecmp($hashSuffix, $suffix) === 0) {
            return true;
        }
    }
    return false;
}

function validateRole($role) {
    $validRoles = ['user', 'admin'];
    if (!in_array(strtolower($role), $validRoles)) {
        throw new Exception('An unexpected error has occured.');
    }
    return htmlspecialchars(strip_tags($role));
}

function validateId($id) {
    if (!filter_var($id, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]])) {
        throw new Exception('An unexpected error has occured.');
    }
    return (int)$id;
}
?>