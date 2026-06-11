<?php
/**
 * Central application configuration loader.
 * Reads from .env file via phpdotenv, with fallback to environment/system vars.
 * This file must be included BEFORE db.php or any Stripe-dependent code.
 */

// Load autoload first (needed for phpdotenv)
$autoloadPath = __DIR__ . '/vendor/autoload.php';
if (file_exists($autoloadPath)) {
    require_once $autoloadPath;
}

// Try to load .env using phpdotenv
$envLoaded = false;
if (class_exists('\Dotenv\Dotenv')) {
    try {
        $dotenv = \Dotenv\Dotenv::createImmutable(__DIR__);
        $dotenv->load();
        $envLoaded = true;
    } catch (\Dotenv\Exception\InvalidPathException $e) {
        // .env file not found - this is okay, we use defaults
    } catch (\Dotenv\Exception\ValidationException $e) {
        // .env has invalid entries - still try to use what we have
    }
}

/**
 * Get config value with fallback priority:
 * 1. $_ENV (from phpdotenv)
 * 2. getenv()
 * 3. $default
 */
function getConfig($key, $default = null) {
    if (isset($_ENV[$key])) {
        return $_ENV[$key];
    }
    $envVal = getenv($key);
    if ($envVal !== false && $envVal !== '') {
        return $envVal;
    }
    return $default;
}

// ========================
// Database Configuration
// ========================
define('DB_HOST', getConfig('DB_HOST', 'localhost'));
define('DB_USER', getConfig('DB_USER', 'root'));
define('DB_PASS', getConfig('DB_PASS', ''));
define('DB_NAME', getConfig('DB_NAME', 'prism_db'));
define('DB_PORT', getConfig('DB_PORT', '3306'));

// ========================
// Stripe Configuration
// ========================
define('STRIPE_SECRET_KEY', getConfig('STRIPE_SECRET_KEY', ''));
define('STRIPE_PUBLIC_KEY', getConfig('STRIPE_PUBLIC_KEY', ''));

// ========================
// SMTP Configuration
// ========================
define('SMTP_HOST', getConfig('SMTP_HOST', ''));
define('SMTP_USER', getConfig('SMTP_USER', ''));
define('SMTP_PASS', getConfig('SMTP_PASS', ''));
define('SMTP_PORT', getConfig('SMTP_PORT', '587'));
define('SMTP_FROM', getConfig('SMTP_FROM', 'noreply@prism.com'));

/**
 * Check if Stripe is properly configured with a valid secret key
 * Returns true only if STRIPE_SECRET_KEY is non-empty AND starts with 'sk_'
 */
function isStripeConfigured() {
    $key = STRIPE_SECRET_KEY;
    return !empty($key) && (strpos($key, 'sk_') === 0 || strpos($key, 'rk_') === 0);
}