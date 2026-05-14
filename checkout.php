<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
// if (!isset($_SESSION['user_id'])) {
//     die("Error: User is not logged in.");
// }
include_once "db.php";
$userID = $_SESSION['user_id'] ?? null;
if($userID) {
    $cartItems = retrieveCartDetails($userID);
}
else {
    $cartItems = $_SESSION['cart'] ?? [];
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <?php include "inc/head.php"; ?>
    <link rel="stylesheet" href="css/main.css">
    <link rel="stylesheet" href="css/checkout.css">
</head>

<body>
    <?php include "inc/cart.php"; ?>
    <?php include "inc/banner.php"; ?>
    <?php include "inc/nav.php"; ?>
    <?php include "inc/register.php"; ?>
    <?php include "inc/login.php"; ?>

    <div class="checkout-container">
        <!-- left section - checkout form -->
        <div class="checkout-form">
            <div class="card" id="welcome-back-card">
                <div class="card-header">
                    <h2>1. Welcome Back</h2>
                </div>
                <div class="card-body">
                    <p>Already have an account? <a href="#">Log in</a></p>
                    <input type="email" id="email" placeholder="Email Address" required>
                    <button class="continue-btn" id="continue-to-shipping">Continue to Shipping</button>
                </div>
            </div>

            <div class="card collapsed" id="shipping-card">
                <div class="card-header">
                    <h2>2. Shipping</h2>
                </div>
                <div class="card-body">
                    <form id="shipping-form">
                        <label>Full Name*</label>
                        <input type="text" name="full_name" required>

                        <label>Country*</label>
                        <div class="autocomplete">
                            <input id="country-input" type="text" name="country" placeholder="Country" required>
                            <div id="country-list" class="autocomplete-items"></div>
                        </div>

                        <label>Street Address*</label>
                        <input type="text" name="address" required>

                        <label>Apartment, Suite, Building (Optional)</label>
                        <input type="text" name="apartment">

                        <div class="input-row">
                            <div>
                                <label>City*</label>
                                <input type="text" name="city" required>
                            </div>
                            <div>
                                <label>State/Province*</label>
                                <input type="text" name="state" required>
                            </div>
                            <div>
                                <label>Postal Code*</label>
                                <input type="text" name="postal_code" required>
                            </div>
                        </div>

                        <label>Phone Number*</label>
                        <input type="tel" name="phone" required>

                        <button class="continue-btn" id="continue-to-payment">Continue to payment</button>
                    </form>
                </div>
            </div>

            <div class="card collapsed" id="payment-method-card">
                <div class="card-header">
                    <h2>3. Payment Method</h2>
                </div>
                <div class="card-body">
                    <p>Select a payment method at the next step.</p>
                    <button class="continue-btn" id="proceed-to-payment">Proceed to Payment</button>
                </div>
            </div>
        </div>

        <!-- right section - order summary -->
        <div class="order-summary">
            <h3>Cart (<?php echo count($cartItems); ?>)</h3>

            <?php 
            $subtotal = 0;
            foreach ($cartItems as $item): 
                $subtotal += $item['total_price'];
            ?>
                <div class="cart-item">
                    <img src="<?php echo $item['image_url']; ?>" alt="Product">
                    <div>
                        <p class="product-name"><?php echo htmlspecialchars($item['product_name']); ?></p>
                        <p>Quantity: <?php echo $item['quantity']; ?></p>
                        <p>S$<?php echo number_format($item['total_price'], 2); ?></p>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="price-summary">
                <p>Subtotal: <span>S$<?php echo number_format($subtotal, 2); ?></span></p>
                <p>Duties: <span>Free</span></p>
                <p>Estimated Tax: <span>S$<?php echo number_format($subtotal * 0.09, 2); ?></span></p>
                <p>Estimated Shipping: <span>Free</span></p>
                <hr>
                <p class="total">Total: <span>S$<?php echo number_format($subtotal * 1.09, 2); ?></span></p>
            </div>

            <button class="place-order-btn" <?php echo ($subtotal > 0) ? '' : 'disabled'; ?>>Place Order</button>
        </div>

    </div>

    <?php include "inc/footer.php"; ?>
    <script src="js/main.js"></script>
</body>

</html>