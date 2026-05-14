<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'db.php';

function getOrders($searchTerm = '') {
    $db = Database::getInstance()->getConnection();
    
    // Base query for orders with joins
    $sql = "SELECT 
                o.orderid, 
                o.order_num, 
                o.orderdate, 
                o.order_status, 
                o.updated_at, 
                CONCAT(u.first_name, ' ', u.last_name) AS CustomerName, 
                pt.total_amount
            FROM orders o
            JOIN users u ON o.user_id = u.user_id
            JOIN payments pt ON o.payment_id = pt.payment_id";
    
    // Add WHERE clause if search term is provided
    if (!empty($searchTerm)) {
        $sql .= " WHERE o.order_num LIKE ?";
        $stmt = $db->prepare($sql . " ORDER BY o.orderdate DESC");
        $searchParam = "%$searchTerm%";
        $stmt->bind_param("s", $searchParam);
    } else {
        $stmt = $db->prepare($sql . " ORDER BY o.orderdate DESC");
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}

function updateOrderStatus($orderId, $newStatus) {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("UPDATE orders SET order_status = ?, updated_at = NOW() WHERE orderid = ?");
    $stmt->bind_param("si", $newStatus, $orderId);
    $stmt->execute();
    $stmt->close();
}

function getUsers() {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("SELECT user_id, email, phone, first_name, last_name, role, 
                          default_shipping_address_id, default_billing_address_id 
                          FROM users"); // Replace 'users' with your actual table name
    if (!$stmt) {
        die("Prepare failed: " . $db->error);
    }

    $stmt->execute();
    $result = $stmt->get_result();

    // Fetch all results as an associative array
    $users = $result->fetch_all(MYSQLI_ASSOC);

    // Replace NULL values with empty strings
    foreach ($users as &$user) {
        foreach ($user as $key => $value) {
            if (is_null($value)) {
                $user[$key] = ""; // Replace NULL with an empty string
            }
        }
    }

    $stmt->close();
    return $users;
}

function updateUser($userId, $userData) {
    $db = Database::getInstance()->getConnection();
    
    try {
        $db->begin_transaction();
        
        // Build update query dynamically based on provided fields
        $updates = [];
        $types = '';
        $params = [];
        
        // Map fields to their SQL types
        $fields = [
            'first_name' => 's',
            'last_name' => 's',
            'email' => 's',
            'phone' => 's',
            'role' => 's',
            'default_shipping_address_id' => 'i',
            'default_billing_address_id' => 'i'
        ];
        
        // Add password separately if it's provided
        if (!empty($userData['password'])) {
            $fields['password'] = 's';
            $userData['password'] = password_hash($userData['password'], PASSWORD_DEFAULT);
        }
        
        // Build query parts for non-empty fields
        foreach ($fields as $field => $type) {
            if (isset($userData[$field]) && $userData[$field] !== '') {
                $updates[] = "$field = ?";
                $types .= $type;
                $params[] = $userData[$field];
            }
        }
        
        // If no fields to update, return
        if (empty($updates)) {
            return true;
        }
        
        // Add user_id to params
        $types .= 'i';
        $params[] = $userId;
        
        // Prepare and execute update query
        $sql = "UPDATE users SET " . implode(', ', $updates) . " WHERE user_id = ?";
        $stmt = $db->prepare($sql);
        
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $db->error);
        }
        
        // Bind parameters dynamically
        $stmt->bind_param($types, ...$params);
        
        if (!$stmt->execute()) {
            throw new Exception("Execute failed: " . $stmt->error);
        }
        
        $db->commit();
        $stmt->close();
        
        return true;
    } catch (Exception $e) {
        $db->rollback();
        error_log('Error updating user: ' . $e->getMessage());
        throw $e;
    }
}
// Get all products from the database
// This function will be called when the page loads to display all products
function getProducts() { 
    // Connect to the database to get Products
    $db = Database::getInstance()->getConnection();

    // SQL query to fetch all products
    $stmt = $db->prepare("SELECT product_id, brand, model, price, image_url, specs, colour, capacity FROM product");
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $db->error);
    }
    $stmt->execute(); // Execute the statement
    $result = $stmt->get_result();
    $products = $result->fetch_all(MYSQLI_ASSOC); // Fetch all results as an associative array
    $stmt->close();
    return $products;
 }

 // Create a new product in the database to reflect in the product table
 // This function will be called when the form is submitted
 function createProduct($productData) {
    $db = Database::getInstance()->getConnection();

    $stmt = $db->prepare("INSERT INTO product (brand, model, price, image_url, specs, colour, capacity) VALUES (?, ?, ?, ?, ?, ?, ?)");
    if (!$stmt) {
        error_log("Prepare failed: " . $db->error);
        throw new Exception("Prepare failed: " . $db->error);
    }

    // Assign json_encode results to variables
    $specs = json_encode($productData['specs']);
    $colour = json_encode($productData['colour']);
    $capacity = json_encode($productData['capacity']);

    $stmt->bind_param(
        "ssdssss",
        $productData['brand'],
        $productData['model'],
        $productData['price'],
        $productData['image_url'],
        $specs,
        $colour,
        $capacity
    );

    if (!$stmt->execute()) {
        error_log("Execute failed: " . $stmt->error);
        throw new Exception("Execute failed: " . $stmt->error);
    }
    $stmt->close();
    return true;
 }

// Update an existing product in the database to reflect in the product table
// This function will be called when the form is submitted
function updateProduct($productId, $productData) {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("UPDATE product SET brand = ?, model = ?, price = ?, image_url = ?, specs = ?, colour = ?, capacity = ? WHERE product_id = ?");

    // Assign json_encode results to variables
    $specs = json_encode($productData['specs']);
    $colour = json_encode($productData['colour']);
    $capacity = json_encode($productData['capacity']);

    $stmt->bind_param(
        "ssdssssi",
        $productData['brand'],
        $productData['model'],
        $productData['price'],
        $productData['image_url'],
        $specs, 
        $colour, 
        $capacity, 
        $productId
    );
    $stmt->execute();
    $stmt->close();
}

// Delete a product from the database
// This function will be called when the delete button is clicked
function deleteProduct($productId) {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("DELETE FROM product WHERE product_id = ?");
    $stmt->bind_param("i", $productId);
    $stmt->execute();
    $affectedRows = $stmt->affected_rows;
    $stmt->close();

    if ($affectedRows === 0) {
        throw new Exception("Product not found or deleted");
    }
}
function deleteUser($userId) {
    try {
        // Get database connection
        $db = Database::getInstance()->getConnection();
        
        // Start a transaction
        $db->begin_transaction();
        
        // First, update orders to set user_id to NULL
        $orderStmt = $db->prepare("UPDATE orders SET user_id = NULL WHERE user_id = ?");
        $orderStmt->bind_param("i", $userId);
        $orderStmt->execute();
        error_log("Updated orders for user ID $userId to NULL");
        
        // Delete cart items (if any)
        $cartStmt = $db->prepare("DELETE FROM cart WHERE user_id = ?");
        if ($cartStmt) {
            $cartStmt->bind_param("i", $userId);
            $cartStmt->execute();
            error_log("Deleted cart items for user ID $userId");
        }
        
        // Delete addresses (if any)
        $addressStmt = $db->prepare("DELETE FROM addresses WHERE user_id = ?");
        if ($addressStmt) {
            $addressStmt->bind_param("i", $userId);
            $addressStmt->execute();
            error_log("Deleted addresses for user ID $userId");
        }
        
        // Now delete the user
        $userStmt = $db->prepare("DELETE FROM users WHERE user_id = ?");
        $userStmt->bind_param("i", $userId);
        $userStmt->execute();
        
        if ($userStmt->affected_rows === 0) {
            throw new Exception("No user found with ID $userId");
        }
        
        // Commit the transaction
        $db->commit();
        return true;
    } catch (Exception $e) {
        // Rollback on error
        if (isset($db) && $db->connect_error === false) {
            $db->rollback();
        }
        error_log("Error deleting user: " . $e->getMessage());
        throw $e;
    }
}

function createUser($userData) {
    $db = Database::getInstance()->getConnection();
    
    try {
        // Validate required fields
        $required = ['first_name', 'last_name', 'email', 'password', 'role'];
        foreach ($required as $field) {
            if (empty($userData[$field])) {
                throw new Exception("Missing required field: $field");
            }
        }

        $db->begin_transaction();

        // Check if email already exists
        $stmt = $db->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->bind_param("s", $userData['email']);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            throw new Exception("Email already exists");
        }
        $stmt->close();

        // Handle optional fields - set to NULL if empty
        $phone = !empty($userData['phone']) ? $userData['phone'] : null;
        $shippingId = !empty($userData['default_shipping_address_id']) ? 
                      $userData['default_shipping_address_id'] : null;
        $billingId = !empty($userData['default_billing_address_id']) ? 
                     $userData['default_billing_address_id'] : null;

        // Insert new user with optional fields as NULL
        $stmt = $db->prepare("INSERT INTO users (
            first_name, last_name, email, password, phone, role, 
            default_shipping_address_id, default_billing_address_id
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $db->error);
        }

        $stmt->bind_param("ssssssii", 
            $userData['first_name'],
            $userData['last_name'],
            $userData['email'],
            $userData['password'],
            $phone,
            $userData['role'],
            $shippingId,
            $billingId
        );

        if (!$stmt->execute()) {
            throw new Exception("Execute failed: " . $stmt->error);
        }

        $db->commit();
        $stmt->close();
        
        error_log('User created successfully');
        return true;
        
    } catch (Exception $e) {
        $db->rollback();
        error_log('Error in createUser: ' . $e->getMessage());
        throw $e;
    }
}

function searchUsersByEmail($searchTerm) {
    $db = Database::getInstance()->getConnection();
    
    try {
        $searchTerm = "%$searchTerm%";
        
        $stmt = $db->prepare("SELECT user_id, email, phone, first_name, last_name, role, 
                             default_shipping_address_id, default_billing_address_id 
                             FROM users 
                             WHERE email LIKE ?");
        
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $db->error);
        }

        $stmt->bind_param("s", $searchTerm);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $users = [];
        while ($row = $result->fetch_assoc()) {
            // Ensure all fields exist and convert NULL to empty string
            $users[] = [
                'user_id' => $row['user_id'] ?? '',
                'email' => $row['email'] ?? '',
                'phone' => $row['phone'] ?? '',
                'first_name' => $row['first_name'] ?? '',
                'last_name' => $row['last_name'] ?? '',
                'role' => $row['role'] ?? '',
                'default_shipping_address_id' => $row['default_shipping_address_id'] ?? '',
                'default_billing_address_id' => $row['default_billing_address_id'] ?? ''
            ];
        }

        $stmt->close();
        return $users;
        
    } catch (Exception $e) {
        error_log("Error searching users: " . $e->getMessage());
        throw $e;
    }
}
?>