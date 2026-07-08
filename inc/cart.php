<?php
// session_start();
require_once "session_manager.php";
include_once "cartFunctions.php";

// Get user ID from session if logged in
$userId = $_SESSION['user_id'] ?? null;

// Retrieve cart items
$cartItems = retrieveCartDetails($userId);

// Calculate totals
$subtotal = 0;
$gst = 0;
$total = 0;

if (!empty($cartItems)) {
    foreach ($cartItems as $item) {
        $subtotal += $item['total_price'];
    }
    $gst = $subtotal * 0.10;
    $total = $subtotal + $gst;
}
?>

<!-- Cart Overlay -->
<div id="cart-overlay" class="cart-overlay"></div>

<!-- Cart Sidebar -->
<div id="cart-sidebar" class="cart-sidebar">
    <div class="cart-header">
        <h2>Shopping Cart</h2>
        <button class="close-btn" id="close-cart">&times;</button>
    </div>

    <div class="cart-body">
        <!-- Left: Product Section -->
        <div class="cart-products">
            <?php if (empty($cartItems)): ?>
            <p class="empty-cart-message">Your cart is empty</p>
            <?php else: ?>
            <?php foreach ($cartItems as $item): ?>
            <div class="cart-item" 
                 data-product-id="<?php echo htmlspecialchars((string)($item['product_id'] ?? 0), ENT_QUOTES, 'UTF-8'); ?>"
                 data-selected-colour="<?php echo htmlspecialchars($item['selected_colour'] ?? ''); ?>"
                 data-selected-capacity="<?php echo htmlspecialchars($item['selected_capacity'] ?? ''); ?>">
                <img src="<?php echo htmlspecialchars($item['image_url']); ?>"
                    alt="<?php echo htmlspecialchars($item['model']); ?>">
                <div class="item-info">
                    <h3><?php echo htmlspecialchars($item['model'] ?? ''); ?></h3>
                    <p>$<?php echo number_format($item['price'] ?? 0, 2); ?></p>
                    <!-- Display selected options -->
                    <p>Colour: <?php echo htmlspecialchars($item['selected_colour'] ?? 'N/A'); ?></p>
                    <p>Storage: <?php echo htmlspecialchars($item['selected_capacity'] ?? 'N/A'); ?></p>
                    <div class="quantity-controls">
                        <button class="quantity-btn decrease-btn"
                            data-product-id="<?php echo htmlspecialchars((string)($item['product_id'] ?? 0), ENT_QUOTES, 'UTF-8'); ?>">−</button>
                        <span><?php echo htmlspecialchars((string)($item['quantity'] ?? 0), ENT_QUOTES, 'UTF-8'); ?></span>
                        <button class="quantity-btn increase-btn"
                            data-product-id="<?php echo htmlspecialchars((string)($item['product_id'] ?? 0), ENT_QUOTES, 'UTF-8'); ?>">+</button>
                        <button class="remove-item"
                            data-product-id="<?php echo htmlspecialchars((string)($item['product_id'] ?? 0), ENT_QUOTES, 'UTF-8'); ?>">Remove</button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Right: Price Summary -->
        <div class="cart-summary">
            <div class="summary-item">
                <span>Subtotal:</span>
                <span>$<?php echo number_format($subtotal, 2); ?></span>
            </div>
            <div class="summary-item">
                <span>GST (10%):</span>
                <span>$<?php echo number_format($gst, 2); ?></span>
            </div>
            <div class="summary-item summary-total">
                <span>Total:</span>
                <span>$<?php echo number_format($total, 2); ?></span>
            </div>
            <?php if (empty($cartItems)): ?>
            <button id="continue-shopping" class="continue-shopping-btn">Continue Shopping</button>
            <?php else: ?>
            <button id="checkout-btn" class="checkout-btn">Checkout</button>
            <?php endif; ?>
        </div>
    </div>
</div>
