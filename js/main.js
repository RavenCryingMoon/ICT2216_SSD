document.addEventListener('DOMContentLoaded', () => {
    const emailInput = document.getElementById('email');
    const continueToShippingBtn = document.getElementById('continue-to-shipping');
    const shippingCard = document.getElementById('shipping-card');
    const shippingForm = document.getElementById('shipping-form');
    const continueToPaymentBtn = document.getElementById('continue-to-payment');
    const paymentMethodCard = document.getElementById('payment-method-card');
    const proceedToPaymentBtn = document.getElementById('proceed-to-payment');

    continueToShippingBtn.addEventListener('click', (e) => {
        e.preventDefault();
        if (validateEmail(emailInput.value)) {
            shippingCard.classList.remove('collapsed');
        } else {
            alert('Please enter a valid email address.');
        }
    });

    continueToPaymentBtn.addEventListener('click', (e) => {
        e.preventDefault();
        if (validateForm(shippingForm)) {
            paymentMethodCard.classList.remove('collapsed');
        } else {
            alert('Please fill in all required fields.');
        }
    });

    proceedToPaymentBtn.addEventListener('click', () => {
        const itemImage = 'images/product.jpg'; // Replace with the actual image URL
        const itemPrice = 2000; // Replace with the actual price in cents
        const itemName = 'T.shirt'; // Replace with the actual item name

        const url = new URL('http://35.212.179.73/payment.php');
        url.searchParams.append('item_image', itemImage);
        url.searchParams.append('item_price', itemPrice);
        url.searchParams.append('item_name', itemName);

        window.location.href = url.toString();
    });

    function validateEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(String(email).toLowerCase());
    }

    function validateForm(form) {
        const inputs = form.querySelectorAll('input[required], select[required]');
        for (let input of inputs) {
            if (!input.value) {
                return false;
            }
        }
        return true;
    }

    // Autocomplete for country input
    const countries = ["Afghanistan", "Albania", "Algeria", "Andorra", "Angola", "Antigua and Barbuda", "Argentina", "Armenia", "Australia", "Austria", "Azerbaijan", "Bahamas", "Bahrain", "Bangladesh", "Barbados", "Belarus", "Belgium", "Belize", "Benin", "Bhutan", "Bolivia", "Bosnia and Herzegovina", "Botswana", "Brazil", "Brunei", "Bulgaria", "Burkina Faso", "Burundi", "Cabo Verde", "Cambodia", "Cameroon", "Canada", "Central African Republic", "Chad", "Chile", "China", "Colombia", "Comoros", "Congo", "Costa Rica", "Croatia", "Cuba", "Cyprus", "Czech Republic", "Denmark", "Djibouti", "Dominica", "Dominican Republic", "Ecuador", "Egypt", "El Salvador", "Equatorial Guinea", "Eritrea", "Estonia", "Eswatini", "Ethiopia", "Fiji", "Finland", "France", "Gabon", "Gambia", "Georgia", "Germany", "Ghana", "Greece", "Grenada", "Guatemala", "Guinea", "Guinea-Bissau", "Guyana", "Haiti", "Honduras", "Hungary", "Iceland", "India", "Indonesia", "Iran", "Iraq", "Ireland", "Israel", "Italy", "Jamaica", "Japan", "Jordan", "Kazakhstan", "Kenya", "Kiribati", "Kuwait", "Kyrgyzstan", "Laos", "Latvia", "Lebanon", "Lesotho", "Liberia", "Libya", "Liechtenstein", "Lithuania", "Luxembourg", "Madagascar", "Malawi", "Malaysia", "Maldives", "Mali", "Malta", "Marshall Islands", "Mauritania", "Mauritius", "Mexico", "Micronesia", "Moldova", "Monaco", "Mongolia", "Montenegro", "Morocco", "Mozambique", "Myanmar", "Namibia", "Nauru", "Nepal", "Netherlands", "New Zealand", "Nicaragua", "Niger", "Nigeria", "North Korea", "North Macedonia", "Norway", "Oman", "Pakistan", "Palau", "Palestine", "Panama", "Papua New Guinea", "Paraguay", "Peru", "Philippines", "Poland", "Portugal", "Qatar", "Romania", "Russia", "Rwanda", "Saint Kitts and Nevis", "Saint Lucia", "Saint Vincent and the Grenadines", "Samoa", "San Marino", "Sao Tome and Principe", "Saudi Arabia", "Senegal", "Serbia", "Seychelles", "Sierra Leone", "Singapore", "Slovakia", "Slovenia", "Solomon Islands", "Somalia", "South Africa", "South Korea", "South Sudan", "Spain", "Sri Lanka", "Sudan", "Suriname", "Sweden", "Switzerland", "Syria", "Taiwan", "Tajikistan", "Tanzania", "Thailand", "Timor-Leste", "Togo", "Tonga", "Trinidad and Tobago", "Tunisia", "Turkey", "Turkmenistan", "Tuvalu", "Uganda", "Ukraine", "United Arab Emirates", "United Kingdom", "United States", "Uruguay", "Uzbekistan", "Vanuatu", "Vatican City", "Venezuela", "Vietnam", "Yemen", "Zambia", "Zimbabwe"];

    function autocomplete(inp, arr) {
        let currentFocus;
        inp.addEventListener("input", function(e) {
            let a, b, i, val = this.value;
            closeAllLists();
            if (!val) { return false;}
            currentFocus = -1;
            a = document.createElement("DIV");
            a.setAttribute("id", this.id + "autocomplete-list");
            a.setAttribute("class", "autocomplete-items");
            this.parentNode.appendChild(a);
            for (i = 0; i < arr.length; i++) {
                if (arr[i].substr(0, val.length).toUpperCase() == val.toUpperCase()) {
                    b = document.createElement("DIV");
                    b.innerHTML = "<strong>" + arr[i].substr(0, val.length) + "</strong>";
                    b.innerHTML += arr[i].substr(val.length);
                    b.innerHTML += "<input type='hidden' value='" + arr[i] + "'>";
                    b.addEventListener("click", function(e) {
                        inp.value = this.getElementsByTagName("input")[0].value;
                        closeAllLists();
                    });
                    a.appendChild(b);
                }
            }
        });
        inp.addEventListener("keydown", function(e) {
            let x = document.getElementById(this.id + "autocomplete-list");
            if (x) x = x.getElementsByTagName("div");
            if (e.keyCode == 40) {
                currentFocus++;
                addActive(x);
            } else if (e.keyCode == 38) {
                currentFocus--;
                addActive(x);
            } else if (e.keyCode == 13) {
                e.preventDefault();
                if (currentFocus > -1) {
                    if (x) x[currentFocus].click();
                }
            }
        });
        function addActive(x) {
            if (!x) return false;
            removeActive(x);
            if (currentFocus >= x.length) currentFocus = 0;
            if (currentFocus < 0) currentFocus = (x.length - 1);
            x[currentFocus].classList.add("autocomplete-active");
        }
        function removeActive(x) {
            for (let i = 0; i < x.length; i++) {
                x[i].classList.remove("autocomplete-active");
            }
        }
        function closeAllLists(elmnt) {
            let x = document.getElementsByClassName("autocomplete-items");
            for (let i = 0; i < x.length; i++) {
                if (elmnt != x[i] && elmnt != inp) {
                    x[i].parentNode.removeChild(x[i]);
                }
            }
        }
        document.addEventListener("click", function (e) {
            closeAllLists(e.target);
        });
    }

    autocomplete(document.getElementById("country-input"), countries);
});

// Shopping Cart
const cartBtn = document.getElementById('cart-btn');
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

if (cartBtn) {
    cartBtn.addEventListener('click', (e) => {
        e.preventDefault();
        openCart();
    });
}

if (closeCartBtn) {
    closeCartBtn.addEventListener('click', () => {
        closeCart();
    });
}

if (continueBtn) {
    continueBtn.addEventListener('click', () => {
        closeCart();
    });
}

if (cartOverlay) {
    cartOverlay.addEventListener('click', () => {
        closeCart();
    });
}

if (checkoutBtn) {
    checkoutBtn.addEventListener('click', () => {
        window.location.href = 'http://35.212.179.73/checkout.php';
    })
}

//login & register
const loginBtn = document.getElementById('login-btn');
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

if (loginBtn) {
    loginBtn.addEventListener('click', (e) => {
        e.preventDefault();
        openLogin();
    });
}
if (closeLoginBtn) {
    closeLoginBtn.addEventListener('click', () => {
        closeLogin();
    });
}
if (loginOverlay) {
    loginOverlay.addEventListener('click', (e) => {
        if (e.target === loginOverlay) {
            closeLogin();
        }
    });
}

const registerBtn = document.getElementById('register-btn');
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

if (registerBtn) {
    registerBtn.addEventListener('click', (e) => {
        e.preventDefault();
        openRegister();
    console.log("yes");

    });
}
if (closeRegisterBtn) {
    closeRegisterBtn.addEventListener('click', () => {
        closeRegister();
    });
}
if (registerOverlay) {
    registerOverlay.addEventListener('click', (e) => {
        if (e.target === registerOverlay) {
            closeRegister();
        }
    });
}

// Cart functionality
    // Get cart button elements
    const quantityBtns = document.querySelectorAll('.quantity-btn');
    const removeButtons = document.querySelectorAll('.remove-item');
    
    // Add event listeners to quantity + and - buttons
    quantityBtns.forEach(btn => {
        btn.addEventListener('click', handleQuantityChange);
    });
    
    // Add event listeners to remove buttons
    removeButtons.forEach(btn => {
        btn.addEventListener('click', removeCartItem);
    });
    
    // Handle quantity changes
    function handleQuantityChange(e) {
        e.preventDefault();
        const productId = e.target.dataset.productId;
        const isIncrease = e.target.classList.contains('increase-btn');
        
        console.log(`Updating product ${productId} - ${isIncrease ? 'increase' : 'decrease'}`);
        
        // Update quantity
        fetch('update_cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                product_id: productId,
                action: isIncrease ? 'increase' : 'decrease'
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update/Refreshes the UI
                updateCartUI();
            } else {
                alert(data.message || 'Failed to update cart');
            }
        })
        .catch(error => {
            console.error('Error updating cart:', error);
        });
    }
    
    // Remove item from cart
    function removeCartItem(e) {
        e.preventDefault();
        const productId = e.target.dataset.productId;
        
        // Remove item
        fetch('update_cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                product_id: productId,
                action: 'remove'
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update the UI
                updateCartUI();
            } else {
                alert(data.message || 'Failed to remove item');
            }
        })
        .catch(error => {
            console.error('Error removing item:', error);
        });
    }
    
    // Update cart UI, basically refeshes it and gets the newest data
    function updateCartUI() {
        // Fetch the updated cart data
        fetch('get_cart.php')
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                // Redo/Rebuild the cart HTML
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
                        // Make sure product_id exists and is valid
                        const productId = item.product_id || 0;
                        
                        productsHTML += `
                            <div class="cart-item" data-product-id="${productId}">
                                <img src="${item.image_url || ''}" alt="${item.product_name || 'Product'}">
                                <div class="item-info">
                                    <h4>${item.product_name || 'Unknown Product'}</h4>
                                    <p>$${(parseFloat(item.product_price) || 0).toFixed(2)}</p>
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
                
                // Update summary section
                const subtotal = data.subtotal || 0;
                const gst = subtotal * 0.10; // 10% GST, can be removed later bc it doesn't match with the checkout.php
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
                    <button id="continue-shopping" class="continue-shopping-btn">Continue Shopping</button>
                `;
                
                // Redo event listeners for buttons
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
                        window.location.href = 'http://35.212.179.73/checkout.php';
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





