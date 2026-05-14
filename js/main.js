document.addEventListener('DOMContentLoaded', function () {
    const mobileMenu = document.getElementById('mobile-menu');
    const mobileNavLinks = document.getElementById('mobile-nav-links');

    mobileMenu.addEventListener('click', function () {
        mobileNavLinks.classList.toggle('active');
    });
});

// Shopping Cart
const cartButtons = document.querySelectorAll('.cart-btn');
const cartSidebar = document.getElementById('cart-sidebar');
const cartOverlay = document.getElementById('cart-overlay');
const closeCartBtn = document.getElementById('close-cart');
const continueBtn = document.getElementById('continue-shopping');
const checkoutBtn = document.getElementById('checkout-btn');

function openCart() {
    cartSidebar.classList.add('open');
    if (cartOverlay) {
        cartOverlay.classList.add('active');
    }
}

function closeCart() {
    cartSidebar.classList.remove('open');
    if (cartOverlay) {
        cartOverlay.classList.remove('active');
    }
}

cartButtons.forEach((btn) => {
    btn.addEventListener('click', (e) => {
        e.preventDefault();
        openCart();
    });
});

if (closeCartBtn) {
    closeCartBtn.addEventListener('click', closeCart);
}

if (continueBtn) {
    continueBtn.addEventListener('click', closeCart);
}

if (cartOverlay) {
    cartOverlay.addEventListener('click', closeCart);
}

if (checkoutBtn) {
    checkoutBtn.addEventListener('click', () => {
        window.location.href = 'https://linkify.zapto.org//checkout.php';
    });
}

// Login Modal
document.addEventListener('DOMContentLoaded', function () {
    const loginButtons = document.querySelectorAll('.login-btn');
    const loginModal = document.getElementById('login-modal');
    const closeLoginBtn = document.getElementById('close-login');
    const loginOverlay = document.getElementById('login-overlay');

    function openLogin() {
        if (loginModal) loginModal.classList.add('show');
        if (loginOverlay) loginOverlay.classList.add('active');
    }

    function closeLogin() {
        if (loginModal) loginModal.classList.remove('show');
        if (loginOverlay) loginOverlay.classList.remove('active');
    }

    loginButtons.forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            openLogin();
        });
    });

    if (closeLoginBtn) {
        closeLoginBtn.addEventListener('click', closeLogin);
    }
    if (loginOverlay) {
        loginOverlay.addEventListener('click', (e) => {
            if (e.target === loginOverlay) {
                closeLogin();
            }
        });
    }

    // Register Modal
    const registerButtons = document.querySelectorAll('.register-btn');
    const registerModal = document.getElementById('register-modal');
    const closeRegisterBtn = document.getElementById('close-register');
    const registerOverlay = document.getElementById('register-overlay');

    function openRegister() {
        if (registerModal) registerModal.classList.add('show');
        if (registerOverlay) registerOverlay.classList.add('active');
    }

    function closeRegister() {
        if (registerModal) registerModal.classList.remove('show');
        if (registerOverlay) registerOverlay.classList.remove('active');
    }

    registerButtons.forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            openRegister();
        });
    });

    if (closeRegisterBtn) {
        closeRegisterBtn.addEventListener('click', closeRegister);
    }
    if (registerOverlay) {
        registerOverlay.addEventListener('click', (e) => {
            if (e.target === registerOverlay) {
                closeRegister();
            }
        });
    }
});



// logout
const logoutBtn = document.getElementById('logout-btn');
const logoutModal = document.getElementById('logout-modal');
const logoutOverlay = document.getElementById('logout-overlay');
const closeLogoutBtn = document.getElementById('close-logout-modal');
const cancelLogoutBtn = document.getElementById('cancel-logout-btn');
const confirmLogoutBtn = document.getElementById('confirm-logout-btn');

function openLogoutModal() {
    logoutModal.classList.add('show');
    logoutOverlay.classList.add('active');
}

function closeLogoutModal() {
    logoutModal.classList.remove('show');
    logoutOverlay.classList.remove('active');
}

logoutBtn?.addEventListener('click', (e) => {
    e.preventDefault();
    openLogoutModal();
});

closeLogoutBtn?.addEventListener('click', closeLogoutModal);
cancelLogoutBtn?.addEventListener('click', closeLogoutModal);

logoutOverlay?.addEventListener('click', (e) => {
    if (e.target === logoutOverlay) {
        closeLogoutModal();
    }
});

confirmLogoutBtn?.addEventListener('click', () => {
    window.location.href = 'logout.php';
});



// Cart functionality
const quantityBtns = document.querySelectorAll('.quantity-btn');
const removeButtons = document.querySelectorAll('.remove-item');

quantityBtns.forEach(btn => {
    btn.addEventListener('click', handleQuantityChange);
});

removeButtons.forEach(btn => {
    btn.addEventListener('click', removeCartItem);
});

function handleQuantityChange(e) {
    e.preventDefault();
    // Get the closest cart item to retrieve options
    const cartItem = e.target.closest('.cart-item');
    const productId = cartItem.dataset.productId;
    const selectedColour = cartItem.dataset.selectedColour;
    const selectedCapacity = cartItem.dataset.selectedCapacity;
    const isIncrease = e.target.classList.contains('increase-btn');

    console.log(`Updating product ${productId} with colour ${selectedColour} and capacity ${selectedCapacity} - ${isIncrease ? 'increase' : 'decrease'}`);

    fetch('update_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            product_id: productId,
            action: isIncrease ? 'increase' : 'decrease',
            selected_colour: selectedColour,
            selected_capacity: selectedCapacity
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            updateCartUI();
        } else {
            alert(data.message || 'Failed to update cart');
        }
    })
    .catch(error => {
        console.error('Error updating cart:', error);
    });
}

function removeCartItem(e) {
    e.preventDefault();
    const cartItem = e.target.closest('.cart-item');
    const productId = cartItem.dataset.productId;
    const selectedColour = cartItem.dataset.selectedColour;
    const selectedCapacity = cartItem.dataset.selectedCapacity;

    fetch('update_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            product_id: productId,
            action: 'remove',
            selected_colour: selectedColour,
            selected_capacity: selectedCapacity
        })
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateCartUI();
            } else {
                alert(data.message || 'Failed to remove item');
            }
        })
        .catch(error => {
            console.error('Error removing item:', error);
        });
    }

// Update cart UI, refetching the latest cart data
function updateCartUI() {
    fetch('get_cart.php')
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            const cartProducts = document.querySelector('.cart-products');
            const cartSummary = document.querySelector('.cart-summary');

            if (!cartProducts || !cartSummary) {
                console.error('Cart containers not found in the DOM');
                return;
            }
            // Update/refresh products section HTML
            let productsHTML = '';
            if (!data.items || data.items.length === 0) {
                productsHTML = '<p class="empty-cart-message">Your cart is empty</p>';
            } else {
                data.items.forEach(item => {
                    const productId = item.product_id || 0;
                    productsHTML += `
                        <div class="cart-item" 
                             data-product-id="${productId}" 
                             data-selected-colour="${item.selected_colour || ''}" 
                             data-selected-capacity="${item.selected_capacity || ''}">
                            <img src="${item.image_url || ''}" alt="${item.model || 'Product'}">
                            <div class="item-info">
                                <h4>${item.model || 'Unknown Product'}</h4>
                                <p>$${(parseFloat(item.price) || 0).toFixed(2)}</p>
                                <p>Colour: ${item.selected_colour || 'N/A'}</p>
                                <p>Storage: ${item.selected_capacity || 'N/A'}</p>
                                <div class="quantity-controls">
                                    <button class="quantity-btn decrease-btn" data-product-id="${productId}">−</button>
                                    <span>${item.quantity || 1}</span>
                                    <button class="quantity-btn increase-btn" data-product-id="${productId}">+</button>
                                    <button class="remove-item" data-product-id="${productId}">Remove</button>
                                </div>
                            </div>
                        </div>
                    `;
                });
            }
            cartProducts.innerHTML = productsHTML;

            const subtotal = data.subtotal || 0;
            const gst = subtotal * 0.10;
            const total = subtotal + gst;

            cartSummary.innerHTML = `
                <div class="summary-item">
                    <span>Subtotal:</span>
                    <span>$${subtotal.toFixed(2)}</span>
                </div>
                <div class="summary-item">
                    <span>GST (10%):</span>
                    <span>$${gst.toFixed(2)}</span>
                </div>
                <div class="summary-item summary-total">
                    <span>Total:</span>
                    <span>$${total.toFixed(2)}</span>
                </div>
                <button id="checkout-btn" class="checkout-btn" ${(!data.items || data.items.length === 0) ? 'disabled' : ''}>Checkout</button>
            `;

            // Reattach event listeners
            document.querySelectorAll('.quantity-btn').forEach(btn => {
                btn.addEventListener('click', handleQuantityChange);
            });

            document.querySelectorAll('.remove-item').forEach(btn => {
                btn.addEventListener('click', removeCartItem);
            });

            const checkoutBtn = document.getElementById('checkout-btn');
            if (checkoutBtn) {
                checkoutBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    window.location.href = 'https://linkify.zapto.org//checkout.php';
                });
            }

            const continueShoppingBtn = document.getElementById('continue-shopping');
            if (continueShoppingBtn) {
                continueShoppingBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                });
            }
        } else {
            console.error('Failed to update cart:', data.message);
            alert(data.message || 'Failed to update cart');
        }
    })
    .catch(error => {
        console.error('Error updating cart UI:', error);
    });
}
