<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once "session_manager.php";
require_once "db.php";
require_once "csrf_helper.php";

if (!isLoggedIn()) {
    header('Location: index.php');
    exit();
}

try {
    // Get database connection
    $db = Database::getInstance();
    $conn = $db->getConnection();

    // Get user ID first
    $userId = getCurrentUserId();
    if (!$userId) {
        throw new Exception('Failed to get user ID');
    }

    $stmt = $conn->prepare("
    SELECT 
        users.*, 
        addresses.first_name AS shippingFirstName,
        addresses.last_name AS shippingLastName,
        addresses.address AS shippingAddress,
        addresses.apartment AS shippingApartment,
        addresses.city AS shippingCity,
        addresses.state AS shippingState,
        addresses.postal_code AS shippingPostalCode,
        addresses.country AS shippingCountry,
        addresses.phone_number AS shippingPhone
    FROM users
    LEFT JOIN addresses ON users.default_shipping_address_id = addresses.address_id
    WHERE users.user_id = ?
    ");

    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if (!$user) {
        throw new Exception('Failed to get user data');
    }

    // Set null values to empty strings
    $fields = ['first_name', 'last_name', 'email', 'phone', 'default_shipping_address_id', 'default_billing_address_id'];
    foreach ($fields as $field) {
        $user[$field] = $user[$field] ?? '';
    }

    // Set null values to empty strings for shipping fields
    $shippingFields = ['shippingFirstName', 'shippingLastName', 'shippingAddress', 
    'shippingApartment', 'shippingCity', 'shippingState', 
    'shippingPostalCode', 'shippingCountry', 'shippingPhone'];
    foreach ($shippingFields as $field) {
    $user[$field] = $user[$field] ?? '';
    }

    // Check 2FA status
    $stmt2fa = $conn->prepare("SELECT is_enabled FROM user_2fa WHERE user_id = ?");
    $stmt2fa->bind_param("i", $userId);
    $stmt2fa->execute();
    $res2fa = $stmt2fa->get_result();
    $is2FAEnabled = ($res2fa->num_rows > 0 && $res2fa->fetch_assoc()['is_enabled']);
    $stmt2fa->close();

    // Debug user data
    error_log('User data: ' . print_r($user, true));
} catch (Exception $e) {
    error_log('Error in profile.php: ' . $e->getMessage());
    die('An error occurred while loading your profile. Please try again later.');
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <?php include "inc/head.php"; ?>
    <link rel="stylesheet" href="css/profile.css">
    <script defer src="js/profile.js"></script>
</head>

<body>

    <header role="banner">
        <?php include "inc/banner.php"; ?>
        <?php include "inc/nav.php"; ?>
    </header>
    
    <div class="modals-container">
        <?php include "inc/cart.php"; ?>
        <?php include "inc/register.php"; ?>
        <?php include "inc/login.php"; ?>
    </div>
    
    <main role="main">
        <div class="content">
            <div class="profile-form-container">
                <div class="profile-card">
                    <form id="profileForm" aria-labelledby="profile-title">
                        <h1 id="profile-title"style="color: white;">Profile</h1>
                        <?php echo getCsrfTokenField(); ?>
                        <input type="hidden" name="user_id" value="<?php echo htmlspecialchars($user['user_id']); ?>">

                        <label for="firstName">First Name:</label>
                        <input type="text" id="firstName" name="firstName" maxlength="50" value="<?php echo htmlspecialchars($user['first_name']); ?>" disabled>

                        <label for="lastName">Last Name:</label>
                        <input type="text" id="lastName" name="lastName" maxlength="50" value="<?php echo htmlspecialchars($user['last_name']); ?>" disabled>

                        <label for="email">Email:</label>
                        <input type="email" id="email" name="email" maxlength="100" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>

                        <label for="phone">Phone:</label>
                        <input type="tel" id="phone" name="phone" maxlength="20" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" disabled>

                        <div id="errorMessages" style="display: none; color: red;"></div>

                        <h2>Shipping Address</h2>
                        <label for="shippingFirstName">First Name:</label>
                        <input type="text" id="shippingFirstName" name="shippingFirstName" maxlength="50" value="<?php echo htmlspecialchars($user['shippingFirstName']); ?>" disabled>

                        <label for="shippingLastName">Last Name:</label>
                        <input type="text" id="shippingLastName" name="shippingLastName" maxlength="50" value="<?php echo htmlspecialchars($user['shippingLastName']); ?>" disabled>

                        <label for="shippingAddress">Street Address:</label>
                        <input type="text" id="shippingAddress" name="shippingAddress" maxlength="100" value="<?php echo htmlspecialchars($user['shippingAddress']); ?>" disabled>

                        <label for="shippingApartment">Apartment, Suite, Building (Optional):</label>
                        <input type="text" id="shippingApartment" name="shippingApartment" maxlength="50" value="<?php echo htmlspecialchars($user['shippingApartment']); ?>" disabled>

                        <label for="shippingCity">City:</label>
                        <input type="text" id="shippingCity" name="shippingCity" maxlength="50" value="<?php echo htmlspecialchars($user['shippingCity']); ?>" disabled>

                        <label for="shippingState">State/Province:</label>
                        <input type="text" id="shippingState" name="shippingState" maxlength="50" value="<?php echo htmlspecialchars($user['shippingState']); ?>" disabled>

                        <label for="shippingPostalCode">Postal Code:</label>
                        <input type="text" id="shippingPostalCode" name="shippingPostalCode" maxlength="20" value="<?php echo htmlspecialchars($user['shippingPostalCode']); ?>" disabled>

                        <label for="shippingCountry">Country:</label>
                        <input type="text" id="shippingCountry" name="shippingCountry" value="<?php echo htmlspecialchars($user['shippingCountry']); ?>" disabled>

                        <label for="shippingPhone">Phone Number:</label>
                        <input type="tel" id="shippingPhone" name="shippingPhone" value="<?php echo htmlspecialchars($user['shippingPhone']); ?>" disabled>
                        <div class="form-buttons">
                            <button type="button" id="editButton" class="create-btn">Edit</button>
                            <button type="submit" id="saveButton" class="create-btn hidden">Save</button>
                        </div>
                    </form>
                </div>
                
                <div class="profile-card" style="margin-top: 20px;">
                    <h2 style="color: white;">Security Settings</h2>
                    <p style="color: white; margin-bottom: 15px;">Two-Factor Authentication (2FA) adds an extra layer of security to your account.</p>
                    <?php if ($is2FAEnabled): ?>
                        <p style="color: #4CAF50; font-weight: bold; margin-bottom: 15px;">✓ 2FA is currently ENABLED</p>
                        <p style="color: white; font-size: 0.9em;">2FA is mandatory and cannot be disabled.</p>
                    <?php else: ?>
                        <p style="color: #f44336; font-weight: bold; margin-bottom: 15px;">✗ 2FA is currently DISABLED</p>
                        <button type="button" class="create-btn" onclick="window.location.href='setup_2fa.php'">Enable 2FA</button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
    <?php include "inc/footer.php"; ?>
</body>

</html>

<script>
// Handle form submission
document.getElementById('profileForm').addEventListener('submit', function(event) {
    event.preventDefault();

    // Clear previous error messages
    document.getElementById('errorMessages').style.display = 'none';
    document.getElementById('errorMessages').innerHTML = '';

    // Submit form using AJAX
    var formData = new FormData(this);

    fetch('edit_profile.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            //alert(data.message); // Success message
        } else {
            // Display errors above Shipping Address label
            var errorMessagesDiv = document.getElementById('errorMessages');
            errorMessagesDiv.style.display = 'block';
            errorMessagesDiv.innerHTML = data.message;
        }
    })
    .catch(error => {
        console.error('Error:', error);
    });
});
</script>