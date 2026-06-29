<?php
require_once "session_manager.php";
require_once "cartFunctions.php";
require_once "checkout_functions.php";
require_once "db.php";

// Always fetch cart items fresh — do not rely on require_once get_cart.php
// which may be a no-op if inc/cart.php already included it.
$userId = $_SESSION["user_id"] ?? null;
$cartItems = retrieveCartDetails($userId);

// Error flag
$hasError = false;
$errorMessage = "";
$userPoints = 0;
$hasDefaultAddress = false;
$defaultShippingAddress = null;

try {
    // Check if cart is empty
    if (empty($cartItems)) {
        throw new Exception(
            "Your shopping cart is empty. Please add items before proceeding to checkout.",
        );
    }
    // Generate CSRF token if not set
    if (!isset($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }

    // Fetch user points from the database
    $userID = $_SESSION["user_id"] ?? null;
    if (!$userID) {
        throw new Exception("Please log in to proceed with checkout.");
    }
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("
        SELECT users.points, users.default_shipping_address_id,
            addresses.first_name, addresses.last_name, addresses.address,
            addresses.apartment, addresses.city, addresses.state,
            addresses.postal_code, addresses.country, addresses.phone_number
        FROM users
        LEFT JOIN addresses ON users.default_shipping_address_id = addresses.address_id
        WHERE users.user_id = ?
    ");
    $stmt->bind_param("i", $userID);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $userPoints = $user["points"] ?? 0;

    $hasDefaultAddress = !empty($user["default_shipping_address_id"]);
    $defaultShippingAddress = null;

    if ($hasDefaultAddress) {
        $defaultShippingAddress = [
            "first_name" => $user["first_name"],
            "last_name" => $user["last_name"],
            "address" => $user["address"],
            "apartment" => $user["apartment"],
            "city" => $user["city"],
            "state" => $user["state"],
            "postal_code" => $user["postal_code"],
            "country" => $user["country"],
            "phone" => $user["phone_number"],
        ];
    }

    // Handle form submission securely
    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["first_name"])) {
        // Validate CSRF token
        if (
            !isset($_POST["csrf_token"]) ||
            $_POST["csrf_token"] !== $_SESSION["csrf_token"]
        ) {
            die("Invalid CSRF token.");
        }

        // Check which shipping option was selected
        $shippingOption = $_POST["shipping_option"] ?? "new";

        if ($shippingOption === "default" && $hasDefaultAddress) {
            // Use the default shipping address
            $_SESSION["shipping_address"] = $defaultShippingAddress;
        } else {
            // Validate and sanitize new address input using validateShippingData
            $shippingData = validateShippingData($_POST);

            // Store the validated shipping data in the session
            $_SESSION["shipping_address"] = [
                "first_name" => $shippingData["first_name"],
                "last_name" => $shippingData["last_name"],
                "country" => $shippingData["country"],
                "address" => $shippingData["address"],
                "apartment" => $shippingData["apartment"],
                "city" => $shippingData["city"],
                "state" => $shippingData["state"],
                "postal_code" => $shippingData["postal_code"],
                "phone" => $shippingData["phone"],
            ];
        }

        // Check if the user wants to use points
        $pointsUsed = isset($_POST["points_to_use"])
            ? (int) $_POST["points_to_use"]
            : 0;

        // Validate points input
        if ($pointsUsed < 0 || $pointsUsed > $userPoints) {
            die(
                "Invalid points input. Points used cannot exceed available points or be negative."
            );
        }

        $pointsUsed = min($pointsUsed, $userPoints); // Ensure pointsUsed is valid
        $discount = $pointsUsed > 0 ? $pointsUsed : 0; // 1 point = $1 discount

        // Store sanitized shipping address in session
        // $_SESSION['shipping_address'] = $shippingData;
        $_SESSION["discount"] = $discount;
        $_SESSION["points_used"] = $pointsUsed;

        // Redirect to payment page
        header("Location: payment.php");
        exit();
    }

    $discount = $_SESSION["discount"] ?? 0;
    // Calculate totals and store in session securely
    $totals = calculateTotals($cartItems, $discount);
    $_SESSION["subtotal"] = $totals["subtotal"];
    $_SESSION["tax"] = $totals["tax"];
    $_SESSION["shipping_fee"] = $totals["shipping_fee"];
    $_SESSION["duties_fee"] = $totals["duties_fee"];
    $_SESSION["total"] = $totals["total"];
    $_SESSION["cart_items"] = $cartItems;
} catch (Exception $e) {
    // Set error flag and message
    $hasError = true;
    $errorMessage = $e->getMessage();

    // Log the error for debugging
    error_log("Checkout Error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include "inc/head.php"; ?>
    <link rel="stylesheet" href="css/main.css">
    <link rel="stylesheet" href="css/checkout.css">
    <script defer src="js/checkout.js"></script>
</head>
<body data-user-points="<?php echo htmlspecialchars($userPoints); ?>"
      data-subtotal="<?php echo htmlspecialchars($_SESSION["subtotal"] ?? '0'); ?>"
      data-shipping-fee="<?php echo htmlspecialchars($_SESSION["shipping_fee"] ?? '0'); ?>"
      data-duties-fee="<?php echo htmlspecialchars($_SESSION["duties_fee"] ?? '0'); ?>"
      data-tax="<?php echo htmlspecialchars($_SESSION["tax"] ?? '0'); ?>">

    <header role="banner">
        <?php include "inc/banner.php"; ?>
        <?php include "inc/nav.php"; ?>
    </header>

    <div class="modals-container">
        <?php include "inc/cart.php"; ?>
        <?php include "inc/register.php"; ?>
        <?php include "inc/login.php"; ?>
    </div>

    <?php if ($hasError): ?>
        <script>
            // Show a simple alert with the error message
            alert(<?php echo json_encode("Error: " . $errorMessage); ?>);
            // Redirect to appropriate page based on error
            <?php if (strpos($errorMessage, "log in") !== false): ?>
                window.location.href = "login.php";
            <?php elseif (strpos($errorMessage, "cart is empty") !== false): ?>
            window.location.href = "index.php";
            <?php else: ?>
            window.history.back();
            <?php endif; ?>
        </script>
    <?php else: ?>

    <main role="main" class="checkout-container">
        <div class="checkout-header">
            <h1>Checkout</h1>
        </div>

        <!-- Left section - checkout form -->
        <section role="region" aria-labelledby="shipping-title" class="checkout-form">
            <div class="card" id="shipping-card">
                <div class="card-header">
                    <h2 id="shipping-title">1. Shipping</h2>
                </div>
                <div class="card-body">
                    <form id="shipping-form" method="POST" onsubmit="return validateForm();">
                        <!-- CSRF Token -->
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(
                            $_SESSION["csrf_token"],
                        ); ?>">

                        <div class="shipping-options">
                            <h3>Shipping Address</h3>
                            <?php if ($hasDefaultAddress): ?>
                            <!-- Default shipping address card -->
                            <div class="address-card selected" id="default-address-card">
                                <input type="radio" id="defaultAddress" name="shipping_option" value="default" class="address-radio" checked>
                                <div class="address-details">
                                    <div class="address-name">
                                        <?php echo htmlspecialchars(
                                            $defaultShippingAddress[
                                                "first_name"
                                            ] .
                                                " " .
                                                $defaultShippingAddress[
                                                    "last_name"
                                                ],
                                        ); ?>
                                    </div>
                                    <div class="address-line">
                                        <?php echo htmlspecialchars(
                                            $defaultShippingAddress["address"],
                                        ); ?>
                                        <?php if (
                                            !empty(
                                                $defaultShippingAddress[
                                                    "apartment"
                                                ]
                                            )
                                        ): ?>
                                            , <?php echo htmlspecialchars(
                                                $defaultShippingAddress[
                                                    "apartment"
                                                ],
                                            ); ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="address-line">
                                        <?php echo htmlspecialchars(
                                            $defaultShippingAddress["city"] .
                                                ", " .
                                                $defaultShippingAddress[
                                                    "state"
                                                ] .
                                                " " .
                                                $defaultShippingAddress[
                                                    "postal_code"
                                                ],
                                        ); ?>
                                    </div>
                                    <div class="address-line">
                                        <?php echo htmlspecialchars(
                                            $defaultShippingAddress["country"],
                                        ); ?>
                                    </div>
                                    <div class="address-line">
                                        Phone: <?php echo htmlspecialchars(
                                            $defaultShippingAddress["phone"],
                                        ); ?>
                                    </div>
                                    <div class="address-badge">
                                        <small>Default Address</small>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>

                            <!-- New address option -->
                            <div class="address-card <?php echo !$hasDefaultAddress
                                ? "selected"
                                : ""; ?>" id="new-address-card">
                                <input type="radio" id="newAddress" name="shipping_option" value="new" class="address-radio" <?php echo !$hasDefaultAddress
                                    ? "checked"
                                    : ""; ?>>
                                <div class="address-details">
                                    <div class="address-name">Use a different address</div>
                                    <div class="address-line">
                                        Use this option to ship to a different address
                                    </div>
                                </div>
                            </div>

                            <!-- Shipping form for entering a new address -->
                            <div id="newAddressForm" style="<?php echo $hasDefaultAddress
                                ? "display: none;"
                                : ""; ?>">
                                <label for="first_name">First Name*</label>
                                <input type="text" id="first_name" name="first_name" required maxlength="50" pattern="[A-Za-z\s]+" title="Only letters and spaces are allowed">

                                <label for="last_name">Last Name*</label>
                                <input type="text" id="last_name" name="last_name" required maxlength="50" pattern="[A-Za-z\s]+" title="Only letters and spaces are allowed">

                                <label for="country">Country*</label>
                                <input type="text" id="country" name="country" required maxlength="50" pattern="[A-Za-z\s]+" title="Only letters and spaces are allowed">

                                <label for="address">Street Address*</label>
                                <input type="text" id="address" name="address" required maxlength="100">

                                <label for="apartment">Apartment, Suite, Building (Optional)</label>
                                <input type="text" id="apartment" name="apartment" maxlength="100">

                                <div class="input-row">
                                    <div>
                                        <label for="city">City*</label>
                                        <input type="text" id="city" name="city" required maxlength="50" pattern="[A-Za-z\s]+" title="Only letters and spaces are allowed">
                                    </div>
                                    <div>
                                        <label for="state">State/Province*</label>
                                        <input type="text" id="state" name="state" required maxlength="50" pattern="[A-Za-z\s]+" title="Only letters and spaces are allowed">
                                    </div>
                                    <div>
                                        <label for="postal_code">Postal Code*</label>
                                        <input type="text" id="postal_code" name="postal_code" required maxlength="20" pattern="[0-9\s]+" title="Only numbers and spaces are allowed">
                                    </div>
                                </div>

                                <label for="phone">Phone Number*</label>
                                <input type="tel" id="phone" name="phone" required maxlength="15" pattern="^\+?[0-9]{10,15}$" title="Phone number should be between 10 to 15 digits and may include a '+' at the beginning">
                            </div>
                        </div>

                        <div class="points-section">
                            <p>You have <strong><?php echo htmlspecialchars($userPoints); ?></strong> points.</p>
                            <?php if ($userPoints > 0): ?>
                                <div class="use-points-toggle">
                                    <label class="toggle-label">
                                        <input type="checkbox" id="usePointsCheckbox" class="toggle-checkbox">
                                        <span class="toggle-slider"></span>
                                        <span class="toggle-text">Use Points</span>
                                    </label>
                                </div>
                                <div id="pointsInputContainer" style="display: none;">
                                    <label for="pointsToUse">Enter points to use:</label>
                                    <input type="number" id="pointsToUse" name="points_to_use"
                                        min="0"
                                        max="<?php echo htmlspecialchars($userPoints); ?>"
                                        value="0">
                                    <p>Discount: <span id="discountAmount">S$0.00</span></p>
                                </div>
                            <?php else: ?>
                                <p>You have no points available to use for this purchase.</p>
                            <?php endif; ?>
                        </div>

                        <button type="submit" class="continue-btn" id="continue-to-payment">Continue to Payment</button>
                    </form>
                </div>
            </div>
        </section>

        <!-- Right section - order summary -->
        <aside role="complementary" class="order-summary">
            <h2>Order Summary</h2>
            <h3>Cart (<?php echo count($cartItems); ?>)</h3>

            <?php foreach ($cartItems as $item): ?>
                <div class="cart-item">
                    <img src="<?php echo htmlspecialchars(
                        $item["image_url"],
                    ); ?>" alt="Product">
                    <div>
                        <p class="product-name"><?php echo htmlspecialchars(
                            $item["model"],
                        ); ?></p>
                        <p>Quantity: <?php echo htmlspecialchars(
                            $item["quantity"],
                        ); ?></p>
                        <p>S$<?php echo htmlspecialchars(
                            number_format($item["total_price"], 2),
                        ); ?></p>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="price-summary">
                <p>Subtotal: <span>S$<?php echo htmlspecialchars($_SESSION["subtotal"] ?? '0'); ?></span></p>
                <p>Duties: <span>S$<?php echo htmlspecialchars($_SESSION["duties_fee"] ?? '0'); ?></span></p>
                <p>Estimated Tax: <span>S$<?php echo htmlspecialchars($_SESSION["tax"] ?? '0'); ?></span></p>
                <p>Estimated Shipping: <span>S$<?php echo htmlspecialchars($_SESSION["shipping_fee"] ?? '0'); ?></span></p>
                <hr>
                <p class="total">Total: <span>S$<?php echo htmlspecialchars($_SESSION["total"] ?? '0'); ?></span></p>
            </div>
        </aside>
    </main>
    <?php endif; ?>

    <?php include "inc/footer.php"; ?>
</body>
</html>
