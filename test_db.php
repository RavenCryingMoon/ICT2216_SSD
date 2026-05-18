<?php
ini_set("display_errors", 1);
ini_set("display_startup_errors", 1);
error_reporting(E_ALL);

// Simulate POST data exactly as the register form sends it
$_POST["register-fname"] = "John";
$_POST["register-lname"] = "Doe";
$_POST["register-email"] = "johndoe_test@example.com";
$_POST["register-password"] = "Test1234";
$_POST["confirm-register-password"] = "Test1234";

// Capture all output (including warnings) from process_register
ob_start();
include "process_register.php";
$output = ob_get_clean();

echo "=== process_register.php output ===\n";
echo $output . "\n";
?>
