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
 * Parse the .env file directly into an array, independent of phpdotenv's
 * "immutable" loading. This is needed because in Docker the runtime may inject
 * an EMPTY variable (e.g. `STRIPE_SECRET_KEY: ${STRIPE_SECRET_KEY:-}` in
 * docker-compose). phpdotenv's createImmutable() refuses to overwrite a variable
 * that already exists in the environment, so an empty injected value would
 * otherwise permanently shadow the real value in /var/www/html/.env.
 */
function loadEnvFile() {
    static $values = null;
    if ($values !== null) {
        return $values;
    }
    $values = [];
    $path = __DIR__ . '/.env';
    if (is_readable($path)) {
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            $pos = strpos($line, '=');
            if ($pos === false) {
                continue;
            }
            $k = trim(substr($line, 0, $pos));
            $v = trim(substr($line, $pos + 1));
            // Strip a single pair of surrounding quotes, if present.
            $len = strlen($v);
            if ($len >= 2 && ($v[0] === '"' || $v[0] === "'") && $v[$len - 1] === $v[0]) {
                $v = substr($v, 1, -1);
            }
            $values[$k] = $v;
        }
    }
    return $values;
}

/**
 * Get config value with fallback priority:
 * 1. A NON-EMPTY real environment variable (Docker/host) — source of truth for
 *    infrastructure config like DB_HOST that compose sets.
 * 2. A NON-EMPTY value parsed directly from the .env file — fills in values that
 *    the environment left empty (the Stripe/SMTP shadowing case above).
 * 3. $default
 */
function getConfig($key, $default = null) {
    $envVal = getenv($key);
    if ($envVal !== false && $envVal !== '') {
        return $envVal;
    }
    if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
        return $_ENV[$key];
    }
    $fileVals = loadEnvFile();
    if (isset($fileVals[$key]) && $fileVals[$key] !== '') {
        return $fileVals[$key];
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
// Signing secret (whsec_...) from the Stripe Dashboard webhook endpoint. Used to
// verify that incoming webhook calls genuinely come from Stripe.
define('STRIPE_WEBHOOK_SECRET', getConfig('STRIPE_WEBHOOK_SECRET', ''));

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