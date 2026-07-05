<?php
/**
 * product_db.php - Provides a global $conn variable for legacy procedural code.
 * Uses the Database singleton so there is only ONE connection pool.
 * 
 * Include this file in pages that use the global $conn variable directly
 * (brands.php, compare.php, phone.php, inc/nav.php, add_to_cart.php)
 */

require_once __DIR__ . '/db.php';

try {
    $db = Database::getInstance();
    $conn = $db->getConnection();
} catch (Exception $e) {
    error_log("product_db.php connection error: " . $e->getMessage());
    die("An error occurred. Please try again later.");
}
