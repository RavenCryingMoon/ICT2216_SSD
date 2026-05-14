document.addEventListener('DOMContentLoaded', () => {
    const phoneContainer = document.querySelector('.phone-container');
    const productId = phoneContainer ? phoneContainer.dataset.productId : null; // Get product ID

    // Handle colour selection
    document.querySelectorAll('.color-options button').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.color-options button').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
        });
    });

    // Handle capacity selection
    document.querySelectorAll('.capacity-options button').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.capacity-options button').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
        });
    });

    // Add to Cart Button Logic
    const addToCartBtn = document.querySelector('.add-to-cart-btn');
    if (addToCartBtn && productId) { // Make sure button and product ID exist
        addToCartBtn.addEventListener('click', () => {
            const selectedColorBtn = document.querySelector('.color-options button.active');
            const selectedCapacityBtn = document.querySelector('.capacity-options button.active');

            // Validation
            if (!selectedColorBtn) {
                alert('Please select a color.');
                return; // Stop execution if no color selected
            }
            if (!selectedCapacityBtn) {
                alert('Please select a capacity.');
                return; // Stop execution if no capacity selected
            }

            const selectedColor = selectedColorBtn.textContent;
            const selectedCapacity = selectedCapacityBtn.textContent;
            const quantity = 1; // Default quantity when adding to cart

            // Prepare data to send
            const data = {
                product_id: parseInt(productId, 10), // Ensure it's an integer
                selected_colour: selectedColor,
                selected_capacity: selectedCapacity,
                quantity: quantity
            };

            console.log('Sending data to cart:', data); // For debugging

            // Send data to the db
            fetch('add_to_cart.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(data)
            })
            .then(response => {
                 if (!response.ok) {
                    return response.json().then(err => {
                        throw new Error(err.message || `HTTP error! status: ${response.status}`);
                    });
                 }
                 return response.json();
            })
            .then(result => {
                console.log('Server response:', result); //debugging
                if (result.success) {
                    alert(result.message || 'Item added to cart successfully!');
                    updateCartUI();
                } else {
                    // debugging
                    alert(`Error: ${result.message || 'Could not add item to cart.'}`);
                }
            })
            .catch(error => {
                console.error('Error adding item to cart:', error);
                alert(`Error adding item to cart: ${error.message}. Please try again.`);
            });
        });
    }
});