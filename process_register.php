<?php
ob_start(); // Start output buffering FIRST to catch any stray output
ini_set("display_errors", 0); // Never leak errors into JSON output
ini_set("display_startup_errors", 0);
ini_set("log_errors", 1);
error_reporting(E_ALL);
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
require_once "validation_helper.php";
require_once "csrf_helper.php";

// Rate Limiting Check
if (isset($_SESSION['register_attempts']) && $_SESSION['register_attempts'] >= 5) {
    if (time() - $_SESSION['last_register_attempt'] < 900) { // 15 minutes lockout
        ob_end_clean();
        echo json_encode(['success' => false, 'message' => 'Too many registration attempts. Please try again later.']);
        exit();
    }
    // Reset after 15 mins
    $_SESSION['register_attempts'] = 0;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        ob_end_clean();
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
        exit();
    }
}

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
        if (
            $_POST["register-password"] !== $_POST["confirm-register-password"]
        ) {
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

if (!$success) {
    $_SESSION['register_attempts'] = ($_SESSION['register_attempts'] ?? 0) + 1;
    $_SESSION['last_register_attempt'] = time();
} else {
    $_SESSION['register_attempts'] = 0;
}

ob_end_clean();
if ($success) {
    echo json_encode([
        "success" => true,
        "message" => "Registration successful!",
    ]);
} else {
    echo json_encode([
        "success" => false,
        "message" => $errorMsg,
        "debug" => error_get_last(),
    ]);
}
exit();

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

    try {
        require_once __DIR__ . "/db.php";
        $db = Database::getInstance();
        $conn = $db->getConnection();

        if (!$conn || $conn->connect_error) {
            $errorMsg =
                "Connection failed: " .
                ($conn->connect_error ?? "Unknown error");
            $success = false;
            return;
        }

        // Check if email already exists
        $stmt = $conn->prepare("SELECT email FROM users WHERE email = ?");
        if (!$stmt) {
            $errorMsg = "SQL error: " . $conn->error;
            $success = false;
            return;
        }

        $stmt->bind_param("s", $email);
        if (!$stmt->execute()) {
            $errorMsg =
                "Execute failed: (" . $stmt->errno . ") " . $stmt->error;
            $success = false;
            $stmt->close();
            return;
        }

        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $errorMsg =
                "This email is already registered. Please use another email.";
            $success = false;
            $stmt->close();
            return;
        }
        $stmt->close();

        error_log("First Name: $fname, Last Name: $lname, Email: $email");

        // Insert new user
        $stmt = $conn->prepare(
            "INSERT INTO users (first_name, last_name, email, password, role) VALUES (?, ?, ?, ?, ?)",
        );
        if (!$stmt) {
            $errorMsg = "Prepare failed: " . $conn->error;
            $success = false;
            return;
        }

        $stmt->bind_param("sssss", $fname, $lname, $email, $pwd_hashed, $role);
        if (!$stmt->execute()) {
            $errorMsg = "Execute failed: " . $stmt->error;
            $success = false;
        }
        $stmt->close();
    } catch (Exception $e) {
        $errorMsg = "Database error: " . $e->getMessage();
        $success = false;
    }
}
?>
