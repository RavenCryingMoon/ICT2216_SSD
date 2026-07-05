<?php
// Disable error display and enable error logging
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_log("Starting profile update request");

require_once 'session_manager.php';
require_once 'db.php';
require_once 'csrf_helper.php';
require_once 'error_helper.php';

// Set strict content type
header('Content-Type: application/json');

// Authentication check
if (!isLoggedIn()) {
    error_log("Profile update attempted without login");
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
        exit();
    }
    
    try {
        $db = Database::getInstance();
        $conn = $db->getConnection();
        
        $userId = getCurrentUserId();
        if (!$userId || !is_numeric($userId) || $userId <= 0) {
            throw new Exception('Invalid user ID');
        }
        
        error_log("Processing profile update for user ID: $userId");

        $maxLengths = [
            'firstName' => 50,
            'lastName' => 50,
            'email' => 100,
            'phone' => 20,
            'shippingFirstName' => 50,
            'shippingLastName' => 50, 
            'shippingAddress' => 100,
            'shippingApartment' => 50,
            'shippingCity' => 50,
            'shippingState' => 50,
            'shippingPostalCode' => 20,
            'shippingCountry' => 50,
            'shippingPhone' => 20
        ];
        
        foreach ($maxLengths as $field => $maxLength) {
            if (isset($_POST[$field]) && strlen(trim($_POST[$field])) > $maxLength) {
                throw new Exception("$field exceeds maximum length of $maxLength characters");
            }
        }
        
        // Input validation for user profile data
        $firstName = isset($_POST['firstName']) ? trim($_POST['firstName']) : '';
        $lastName = isset($_POST['lastName']) ? trim($_POST['lastName']) : '';
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';

        try{
            // Validate first name
            if (!empty($firstName)) {
                if (strlen($firstName) > 50) {
                    throw new Exception('First name too long (maximum 50 characters)');
                }
                if (!preg_match('/^[a-zA-Z\s]+$/', $firstName)) {
                    throw new Exception('First name must contain only letters and spaces');
                }
            }

            // Validate last name
            if (!empty($lastName)) {
                if (strlen($lastName) > 50) {
                    throw new Exception('Last name too long (maximum 50 characters)');
                }
                if (!preg_match('/^[a-zA-Z\s]+$/', $lastName)) {
                    throw new Exception('Last name must contain only letters and spaces');
                }
            }

            // Validate email
            if (!empty($email)) {
                if (strlen($email) > 100) {
                    throw new Exception('Email too long (maximum 100 characters)');
                }
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new Exception('Invalid email format');
                }
            }

            // Validate phone
            if (!empty($phone) && !preg_match('/^[+]?[0-9\s()-]{8,20}$/', $phone)) {
                throw new Exception('Invalid phone number format');
            }
        } catch (Exception $e) {
            // Catch the exception and store the error message
            $errorMessages[] = $e->getMessage();
            $errors = implode("\n", $errorMessages);
            echo json_encode(['success' => false, 'message' => $errors]);
            exit();
        }
        
        // Input validation for shipping address
        $shippingFirstName = isset($_POST['shippingFirstName']) ? trim($_POST['shippingFirstName']) : '';
        $shippingLastName = isset($_POST['shippingLastName']) ? trim($_POST['shippingLastName']) : '';
        $shippingAddress = isset($_POST['shippingAddress']) ? trim($_POST['shippingAddress']) : '';
        $shippingApartment = isset($_POST['shippingApartment']) ? trim($_POST['shippingApartment']) : '';
        $shippingCity = isset($_POST['shippingCity']) ? trim($_POST['shippingCity']) : '';
        $shippingState = isset($_POST['shippingState']) ? trim($_POST['shippingState']) : '';
        $shippingPostalCode = isset($_POST['shippingPostalCode']) ? trim($_POST['shippingPostalCode']) : '';
        $shippingCountry = isset($_POST['shippingCountry']) ? trim($_POST['shippingCountry']) : '';
        $shippingPhone = isset($_POST['shippingPhone']) ? trim($_POST['shippingPhone']) : '';
        
        // Basic length validation only
        if (!empty($shippingFirstName) && strlen($shippingFirstName) > 50) {
            throw new Exception('Shipping first name too long (maximum 50 characters)');
        }

        if (!empty($shippingLastName) && strlen($shippingLastName) > 50) {
            throw new Exception('Shipping last name too long (maximum 50 characters)');
        }

        if (!empty($shippingAddress) && strlen($shippingAddress) > 100) {
            throw new Exception('Shipping address too long (maximum 100 characters)');
        }

        if (!empty($shippingApartment) && strlen($shippingApartment) > 50) {
            throw new Exception('Apartment/suite too long (maximum 50 characters)');
        }

        if (!empty($shippingCity) && strlen($shippingCity) > 50) {
            throw new Exception('City too long (maximum 50 characters)');
        }

        if (!empty($shippingState) && strlen($shippingState) > 50) {
            throw new Exception('State/province too long (maximum 50 characters)');
        }

        if (!empty($shippingPostalCode) && strlen($shippingPostalCode) > 20) {
            throw new Exception('Postal code too long (maximum 20 characters)');
        }

        if (!empty($shippingCountry) && strlen($shippingCountry) > 50) {
            throw new Exception('Country too long (maximum 50 characters)');
        }

        if (!empty($shippingPhone) && !preg_match('/^[+]?[0-9\s()-]{8,20}$/', $shippingPhone)) {
            throw new Exception('Invalid shipping phone number format');
        }
        // Check if shipping address should be updated
        $updateShippingAddress = isset($_POST['updateShippingAddress']) && $_POST['updateShippingAddress'] === 'true';
        
        // Check if removing shipping address
        $removeShippingAddress = $updateShippingAddress && 
                                 empty($shippingFirstName) && 
                                 empty($shippingLastName) && 
                                 empty($shippingAddress) && 
                                 empty($shippingCity) && 
                                 empty($shippingCountry);
        
        error_log("Update shipping flag: " . ($updateShippingAddress ? 'true' : 'false'));
        error_log("Remove shipping flag: " . ($removeShippingAddress ? 'true' : 'false'));
        
        // Start transaction
        $conn->begin_transaction();
        
        // Update user profile if any fields were provided
        if (!empty($firstName) || !empty($lastName) || !empty($email) || !empty($phone)) {
            error_log("Updating user profile fields");
            
            // Build update query for user profile
            $updates = [];
            $params = [];
            $types = '';

            if (!empty($firstName)) {
                $updates[] = "first_name = ?";
                $params[] = $firstName;
                $types .= 's';
            }
            
            if (!empty($lastName)) {
                $updates[] = "last_name = ?";
                $params[] = $lastName;
                $types .= 's';
            }
            
            if (!empty($email)) {
                // Check if email is already in use by another user
                $checkEmailStmt = $conn->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
                $checkEmailStmt->bind_param("si", $email, $userId);
                $checkEmailStmt->execute();
                $emailResult = $checkEmailStmt->get_result();
                
                if ($emailResult->num_rows > 0) {
                    throw new Exception('Email address is already in use by another account');
                }
                $checkEmailStmt->close();
                
                $updates[] = "email = ?";
                $params[] = $email;
                $types .= 's';
            }
            
            if (!empty($phone)) {
                $updates[] = "phone = ?";
                $params[] = $phone;
                $types .= 's';
            }

            // Only proceed with user update if we have fields to update
            if (!empty($updates)) {
                // Add user_id to params
                $params[] = $userId;
                $types .= 'i';

                $sql = "UPDATE users SET " . implode(', ', $updates) . " WHERE user_id = ?";
                error_log("User update SQL: $sql");
                
                $stmt = $conn->prepare($sql);
                
                if (!$stmt) {
                    error_log('Failed to prepare statement: ' . $conn->error);
                    throw new Exception('A database error occurred.');
                }

                // Bind parameters dynamically
                $stmt->bind_param($types, ...$params);

                if (!$stmt->execute()) {
                    error_log('Failed to update user profile: ' . $stmt->error);
                    throw new Exception('A database error occurred.');
                }
                
                error_log("User profile updated successfully: " . $stmt->affected_rows . " row(s) affected");
                $stmt->close();
            }
        }

        // Handle shipping address updates
        if ($updateShippingAddress) {
            error_log("Handling shipping address update/removal");
            
            // Fetch the user's current default shipping address ID
            $stmt = $conn->prepare("SELECT default_shipping_address_id FROM users WHERE user_id = ?");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
            $stmt->close();
            
            $currentAddressId = $user['default_shipping_address_id'] ?? null;
            error_log("Current shipping address ID: " . ($currentAddressId ?? 'NULL'));
            
            // If we need to remove the shipping address
            if ($removeShippingAddress) {
                error_log("Removing shipping address");
                
                // Set the default_shipping_address_id to NULL in users table
                $stmt = $conn->prepare("UPDATE users SET default_shipping_address_id = NULL WHERE user_id = ?");
                $stmt->bind_param("i", $userId);
                
                if (!$stmt->execute()) {
                    error_log('Failed to remove shipping address reference: ' . $stmt->error);
                    throw new Exception('A database error occurred.');
                }
                
                error_log("Shipping address reference removed: " . $stmt->affected_rows . " row(s) affected");
                $stmt->close();
                
            } 
            // If we need to add or update the shipping address with valid data
            else if (!empty($shippingAddress) && !empty($shippingCity) && !empty($shippingCountry) && 
                     !empty($shippingFirstName) && !empty($shippingLastName)) {
                
                if (!empty($currentAddressId)) {
                    error_log("Updating existing address ID: " . $currentAddressId);
                    
                    // First check if the address exists
                    $checkStmt = $conn->prepare("SELECT address_id FROM addresses WHERE address_id = ?");
                    $checkStmt->bind_param("i", $currentAddressId);
                    $checkStmt->execute();
                    $checkResult = $checkStmt->get_result();
                    
                    if ($checkResult->num_rows === 0) {
                        error_log("Address ID {$currentAddressId} not found in addresses table!");
                        throw new Exception('Shipping address not found in database');
                    }
                    $checkStmt->close();
                    
                    // Update existing address
                    $updateSql = "UPDATE addresses 
                    SET first_name = ?, last_name = ?, address = ?, apartment = ?, 
                        city = ?, state = ?, postal_code = ?, country = ?, phone_number = ?, type = ?
                    WHERE address_id = ?";
                    
                    error_log("Update SQL: $updateSql");
                    
                    $stmt = $conn->prepare($updateSql);
                    $type = "shipping";
                    $stmt->bind_param(
                        "ssssssssssi", 
                        $shippingFirstName, 
                        $shippingLastName, 
                        $shippingAddress, 
                        $shippingApartment, 
                        $shippingCity, 
                        $shippingState, 
                        $shippingPostalCode, 
                        $shippingCountry, 
                        $shippingPhone, 
                        $type,
                        $currentAddressId
                    );
                    
                    if (!$stmt->execute()) {
                        error_log("Update Error: " . $stmt->error);
                        throw new Exception('A database error occurred.');
                    }
                    
                    error_log("Successfully updated address: " . $stmt->affected_rows . " row(s) affected");
                    $stmt->close();
                } else {
                    error_log("Creating new address for user $userId");
                    $type = "shipping";
                    // Insert new address and update user
                    $stmt = $conn->prepare("
                        INSERT INTO addresses (user_id, first_name, last_name, address, apartment, city, state, postal_code, country, phone_number, type)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->bind_param("issssssssss", 
                        $userId, 
                        $shippingFirstName, 
                        $shippingLastName, 
                        $shippingAddress, 
                        $shippingApartment, 
                        $shippingCity, 
                        $shippingState, 
                        $shippingPostalCode, 
                        $shippingCountry, 
                        $shippingPhone, 
                        $type
                    );
                    
                    if (!$stmt->execute()) {
                        error_log("Insert Error: " . $stmt->error);
                        throw new Exception('A database error occurred.');
                    }
                    
                    $addressId = $stmt->insert_id;
                    $stmt->close();

                    if (!$addressId) {
                        error_log("Failed to get address ID after insertion");
                        throw new Exception("Failed to get address ID after insertion.");
                    }

                    error_log("New address created with ID: $addressId");

                    // Update user's default shipping address
                    $stmt = $conn->prepare("UPDATE users SET default_shipping_address_id = ? WHERE user_id = ?");
                    $stmt->bind_param("ii", $addressId, $userId);
                    
                    if (!$stmt->execute()) {
                        error_log("Update Error (user table): " . $stmt->error);
                        throw new Exception('A database error occurred.');
                    }
                    
                    error_log("Successfully updated user default_shipping_address_id: " . $stmt->affected_rows . " row(s) affected");
                    $stmt->close();
                }
            } else if ($updateShippingAddress && (!empty($shippingFirstName) || !empty($shippingLastName) || 
                      !empty($shippingAddress) || !empty($shippingCity) || !empty($shippingCountry))) {
                // Some shipping fields provided but not all required ones
                error_log("Incomplete shipping address data provided");
                throw new Exception('Please provide all required shipping address fields or clear all fields to remove the address');
            }
        }

        // Commit transaction
        $conn->commit();
        error_log("Transaction committed successfully");
        
        echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);

    } catch (Exception $e) {
        // Rollback transaction on failure
        if (isset($conn) && $conn->ping()) {
            $conn->rollback();
            error_log("Transaction rolled back due to error");
        }
        
        error_log("Critical error: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        http_response_code(500); // Explicitly set 500 error
        echo json_encode(['success' => false, 'message' => 'Error updating profile: ' . safeErrorMessage($e)]);
        exit();
    }
    exit(); // Make sure to exit after sending the JSON response
}

// If it's not a POST request, return an error
http_response_code(405); // Method Not Allowed
echo json_encode(['success' => false, 'message' => 'Invalid request method']);
exit();