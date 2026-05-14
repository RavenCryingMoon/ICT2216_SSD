<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // Allow all domains (for testing)
ob_start(); // Start output buffering
require_once "validation_helper.php";

global $fname, $lname, $email, $pwd_hashed, $errorMsg, $success;
$fname = "";
$lname = "";
$email = "";
$pwd = "";
$pwd_hashed = "";
$pwd_confirm = "";
$errorMsg = "";
$role = "user";
$success = true;
try {
    // Validate all inputs using validation helper
    if (!empty($_POST["register-fname"])) {
        $fname = validateName($_POST["register-fname"]);
    } else {
        $errorMsg .= "First name is required.<br>";
        $success = false;
    }

    if (!empty($_POST["register-lname"])) {
        $lname = validateName($_POST["register-lname"]);
    } else {
        $errorMsg .= "Last name is required.<br>";
        $success = false;
    }

    if (!empty($_POST["register-email"])) {
        $email = validateEmail($_POST["register-email"]);
    } else {
        $errorMsg .= "Email is required.<br>";
        $success = false;
    }

    if (!empty($_POST["register-password"])) {
        $pwd = validatePassword($_POST["register-password"]);
        $pwd_hashed = password_hash($pwd, PASSWORD_BCRYPT);
    } else {
        $errorMsg .= "Password is required.<br>";
        $success = false;
    }

    // Validate password confirmation
    if (!empty($_POST["confirm-register-password"])) {
        if ($_POST["register-password"] !== $_POST["confirm-register-password"]) {
            $errorMsg .= "Passwords do not match.<br>";
            $success = false;
        }
    } else {
        $errorMsg .= "Password confirmation is required.<br>";
        $success = false;
    }

} catch (Exception $e) {
    $errorMsg .= $e->getMessage() . "<br>";
    $success = false;
}

// If no errors, proceed with saving to DB
if ($success) {
    saveMemberToDB();
}

ob_end_clean();
if ($success) {
    echo json_encode(["success" => true, "message" => "Registration successful!"]);
} else {
    echo json_encode(["success" => false, "message" => $errorMsg, "debug" => error_get_last()]);
}
exit;

/*
    * Helper function that checks input for malicious or unwanted content.
    */
function sanitize_input($data)
{
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/*
* Helper function to write the member data to the database.
*/
function saveMemberToDB()
{
    global $fname, $lname, $email, $pwd_hashed, $role, $errorMsg, $success;

    // Create database connection.
    $config = parse_ini_file('/var/www/private/db-config.ini');
    if (!$config) {
        $errorMsg = "Failed to read database config file.";
        $success = false;
    } else {
        $conn = new mysqli(
            $config['servername'],
            $config['username'],
            $config['password'],
            $config['dbname']
        );

        // Check connection
        if ($conn->connect_error) {
            $errorMsg = "Connection failed: " . $conn->connect_error;
            $success = false;
            return;
        } else {
            // Check if email already exists
            $stmt = $conn->prepare("SELECT email FROM users WHERE email = ?");
            if (!$stmt) {
                $errorMsg .= "SQL error: " . $conn->error . "<br>";
                $success = false;
                return;
            }

            $stmt->bind_param("s", $email);
            if (!$stmt->execute()) {
                $errorMsg .= "Execute failed: (" . $stmt->errno . ") " . $stmt->error . "<br>";
                $success = false;
                return; // exit after failure
            } else {
                $stmt->execute();
            }

            $stmt->store_result();

            if ($stmt->num_rows > 0) {
                $errorMsg .= "This email is already registered. Please use another email.<br>";
                $success = false;
                $stmt->close();
                $conn->close();
                return;
            }
            $stmt->close();
            error_log("First Name: $fname, Last Name: $lname, Email: $email");
            // Prepare the statement:
            $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, password, role) VALUES (?, ?, ?, ?, ?)");

            if (!$stmt) {
                $errorMsg .= "Prepare failed: (" . $conn->errno . ") " . $conn->error . "<br>";
                $success = false;
                return;
            }

            // Bind & execute the query statement:
            $stmt->bind_param("sssss", $fname, $lname, $email, $pwd_hashed, $role);
            if (!$stmt->execute()) {
                $errorMsg .= "Execute failed: (" . $stmt->errno . ") " . $stmt->error . "<br>";
                $success = false;
            }
            $stmt->close();
        }
        $conn->close();
    }
}
?>
