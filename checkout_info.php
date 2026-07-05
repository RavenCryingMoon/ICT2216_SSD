<?php
// session_start();
require_once "session_manager.php";
require_once "csrf_helper.php";
include_once "db.php"; // Ensure this contains database connection logic

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

// Get the database connection via the singleton pattern
$db = Database::getInstance();
$conn = $db->getConnection();

if (!isset($_SESSION['user_id'])) {
    die("Error: User is not logged in.");
}

$userID = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        die("Your session has expired. Please refresh the page and try again.");
    }

    $fullName = $_POST['first_name'] ?? '';
    $lastName = $_POST['last_name'] ?? '';
    $country = $_POST['country'] ?? '';
    $address = $_POST['address'] ?? '';
    $apartment = $_POST['apartment'] ?? '';
    $city = $_POST['city'] ?? '';
    $state = $_POST['state'] ?? '';
    $postalCode = $_POST['postal_code'] ?? '';
    $phone = $_POST['phone'] ?? '';

    if (empty($fullName) || empty($lastName) || empty($country) || empty($address) || empty($city) || empty($state) || empty($postalCode) || empty($phone)) {
        die("Error: Missing required fields.");
    }

    // Prepare SQL query to insert or update shipping address
    $stmt = $conn->prepare("INSERT INTO addresses (user_id, first_name, last_name, country, address, apartment, city, state, postal_code, phone_number) 
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?) 
                            ON DUPLICATE KEY UPDATE 
                            first_name = VALUES(first_name), last_name = VALUES(last_name), country = VALUES(country), 
                            address = VALUES(address), apartment = VALUES(apartment), city = VALUES(city), 
                            state = VALUES(state), postal_code = VALUES(postal_code), phone_number = VALUES(phone_number)");

    $stmt->bind_param("isssssssss", $userID, $fullName, $lastName, $country, $address, $apartment, $city, $state, $postalCode, $phone);
    
    if ($stmt->execute()) {
        $_SESSION['shipping_address'] = [
            'first_name' => $fullName,
            'last_name' => $lastName,
            'country' => $country,
            'address' => $address,
            'apartment' => $apartment,
            'city' => $city,
            'state' => $state,
            'postal_code' => $postalCode,
            'phone' => $phone,
        ];
        header("Location: payment.php"); // Redirect to the payment page
        exit();
    } else {
        die("Error: Unable to save shipping details.");
    }
}
?>
