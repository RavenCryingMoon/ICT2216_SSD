<!DOCTYPE html>

<html lang="en">

<body>
    <?php
    echo "script started";
    global $email, $pwd_hashed, $errorMsg, $success;
    $email = "";
    $pwd = "";
    $pwd_hashed = "";
    $pwd_confirm = "";
    $errorMsg = "";
    $role = "";
    $success = true;

    // Check if the email is empty
    if (empty($_POST["register-email"])) {
        $errorMsg .= "Email is required.<br>";
        $success = false;
        echo "email is empty";
    } else {
        $email = sanitize_input($_POST["register-email"]);
        // Additional check to make sure e-mail address is well-formed.
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errorMsg .= "Invalid email format.<br>";
            $success = false;
        }
        echo $email;
    }

    // Check if the password is empty
    if (empty($_POST["register-password"])) {
        $errorMsg .= "Password is required.<br>";
        $success = false;
    } else {
        $pwd = $_POST["register-password"];
        $pwd_hashed = password_hash($pwd, PASSWORD_BCRYPT);
        // Additional check to ensure password is at least 8 characters
        if (strlen($pwd) < 8) {
            $errorMsg .= "Password must be at least 8 characters.<br>";
            $success = false;
        }
        echo $pwd_hashed;
    }

    // Check if the confirm password is empty
    if (empty($_POST["confirm-register-password"])) {
        $errorMsg .= "Password confirmation is required.<br>";
        $success = false;
    } else {
        $pwd_confirm = $_POST["confirm-register-password"];
        if ($pwd !== $pwd_confirm) {
            $errorMsg .= "Passwords do not match.<br>";
            $success = false;
        }
        echo $pwd_confirm;
    }

    // Check if the role is selected
    if (empty($_POST["register-role"])) {
        $errorMsg .= "Role is required.<br>";
        $success = false;
    } else {
        $role = $_POST['register-role'];
        echo $role;

    }

    // If no errors, proceed with saving to DB
    if ($success) {
        saveMemberToDB();
    }


    // Display errors or success message
    if (!$success) {
        echo "<h4 class='register_header'>Oops!</h4>";
        echo "<h4>The following input errors were detected:</h4>";
        echo "<p class='err_msg'>" . $errorMsg . "</p>";
        echo "<a class='return_to_form' href='register.php'>Return to Sign Up</a>";

    } else {
        echo "<h4 class='register_header'>Registration successful!</h4>";
        echo "<a class='return_to_home' href='login.php'>Log-in</a>";

    }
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
        global $email, $pwd_hashed, $role, $errorMsg, $success;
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
                $stmt = $conn->prepare("SELECT email FROM world_of_pets_members WHERE email = ?");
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

                // Prepare the statement:
                $stmt = $conn->prepare("INSERT INTO world_of_pets.world_of_pets_members
    (email, password, role) VALUES (?, ?, ?)");

                if (!$stmt) {
                    $errorMsg .= "Prepare failed: (" . $conn->errno . ") " . $conn->error . "<br>";
                    $success = false;
                    return;
                }

                // Bind & execute the query statement:
                $stmt->bind_param("sss", $email, $pwd_hashed, $role);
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
</body>

<?php
include "inc/footer.inc.php"
    ?>