<?php
// session_start(); // Start the session
require_once "session_manager.php";

// Destroy all session variables
session_unset();

// Destroy the session
session_destroy();

// Redirect to the login page
header("Location: index.php");
exit;
?>