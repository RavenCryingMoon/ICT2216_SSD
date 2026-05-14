document.addEventListener('DOMContentLoaded', function() {
    // Address selection functionality
    const defaultAddressRadio = document.getElementById('defaultAddress');
    const newAddressRadio = document.getElementById('newAddress');
    const newAddressForm = document.getElementById('newAddressForm');
    const defaultAddressCard = document.getElementById('default-address-card');
    const newAddressCard = document.getElementById('new-address-card');

    // Function to update the visual selection state
    function updateSelectionState() {
        if (defaultAddressRadio && defaultAddressRadio.checked) {
            // Default address is selected
            defaultAddressCard.classList.add('selected');
            newAddressCard.classList.remove('selected');
            newAddressForm.style.display = 'none';
            
            // Disable required validation for new address fields
            toggleRequiredFields(false);
        } else {
            // New address is selected
            if (defaultAddressCard) defaultAddressCard.classList.remove('selected');
            newAddressCard.classList.add('selected');
            newAddressForm.style.display = 'block';
            
            // Enable required validation for new address fields
            toggleRequiredFields(true);
        }
    }
    
    // Toggle required attribute on new address fields
    function toggleRequiredFields(isRequired) {
        const requiredFields = newAddressForm.querySelectorAll('input[required]');
        requiredFields.forEach(field => {
            field.required = isRequired;
        });
    }

    // Add event listeners for radio buttons
    if (defaultAddressRadio) {
        defaultAddressRadio.addEventListener('change', updateSelectionState);
    }
    
    if (newAddressRadio) {
        newAddressRadio.addEventListener('change', updateSelectionState);
    }
    
    // Add click event listeners to the entire address cards
    if (defaultAddressCard) {
        defaultAddressCard.addEventListener('click', function(e) {
            // Don't trigger if clicking the radio button itself (it has its own event)
            if (e.target !== defaultAddressRadio) {
                defaultAddressRadio.checked = true;
                updateSelectionState();
            }
        });
    }
    
    if (newAddressCard) {
        newAddressCard.addEventListener('click', function(e) {
            // Don't trigger if clicking the radio button itself (it has its own event)
            if (e.target !== newAddressRadio) {
                newAddressRadio.checked = true;
                updateSelectionState();
            }
        });
    }

    // Initialize selection state
    updateSelectionState();
    
    // Points usage functionality
    const usePointsCheckbox = document.getElementById('usePointsCheckbox');
    const pointsInputContainer = document.getElementById('pointsInputContainer');
    const pointsInput = document.getElementById('pointsToUse');
    const discountElement = document.getElementById('discountAmount');
    const subtotalElement = document.querySelector('.price-summary span'); // Subtotal element
    const totalElement = document.querySelector('.total span'); // Total price element
    const orderSummaryDiscount = document.createElement('p'); // Discount row in order summary

    // Get data from data attributes
    const userPoints = parseInt(document.body.dataset.userPoints, 10) || 0;
    const subtotal = parseFloat(document.body.dataset.subtotal) || 0;
    const shippingFee = parseFloat(document.body.dataset.shippingFee) || 0;
    const dutiesFee = parseFloat(document.body.dataset.dutiesFee) || 0;

    console.log("User Points:", userPoints);
    console.log("Subtotal:", subtotal);

    // Add the discount row to the order summary
    const priceSummary = document.querySelector('.price-summary');
    if (priceSummary) {
        orderSummaryDiscount.innerHTML = `Discount: <span id="orderSummaryDiscount">-S$0.00</span>`;
        priceSummary.insertBefore(orderSummaryDiscount, priceSummary.lastElementChild);
    }

    // Toggle points input visibility
    if (usePointsCheckbox) {
        usePointsCheckbox.addEventListener('change', function() {
            if (usePointsCheckbox.checked) {
                // Set default points to use (all available points or up to subtotal)
                const maxPointsToUse = Math.min(userPoints, Math.floor(subtotal));
                pointsInput.value = 0;
                updateDiscount(0);
                pointsInputContainer.style.display = 'block';
            } else {
                pointsInputContainer.style.display = 'none';
                pointsInput.value = 0; // Reset points input
                updateDiscount(0); // Reset discount
            }
        });
    }

    // Ensure the discount is 0 on page load
    updateDiscount(0);

    // Update discount and total price dynamically
    if (pointsInput) {
        pointsInput.setAttribute('max', userPoints); // Ensure max is set correctly
        pointsInput.addEventListener('input', function() {
            let pointsToUse = parseInt(pointsInput.value, 10) || 0;
            console.log("Points to Use (Before Validation):", pointsToUse);

            if (pointsToUse < 0) pointsToUse = 0;
            if (pointsToUse > userPoints) pointsToUse = userPoints;

            console.log("Points to Use (After Validation):", pointsToUse);
            pointsInput.value = pointsToUse; // Update the input value if it's invalid
            updateDiscount(pointsToUse);
        });
    }

    function updateDiscount(pointsToUse) {
        const discount = parseFloat(pointsToUse) || 0; // Ensure discount is a valid number
        const subtotal = parseFloat(document.body.dataset.subtotal) || 0;
        const tax = parseFloat(document.body.dataset.tax) || parseFloat((subtotal * 0.09).toFixed(2)) || 0;
        const shippingFee = parseFloat(document.body.dataset.shippingFee) || 0;
        const dutiesFee = parseFloat(document.body.dataset.dutiesFee) || 0;

        // Calculate the new total
        const newTotal = subtotal + tax + shippingFee + dutiesFee - discount;
    
        // Ensure total is not negative
        const finalTotal = newTotal < 0 ? 0 : newTotal;
    
        console.log("Subtotal:", subtotal);
        console.log("Tax:", tax);
        console.log("Shipping Fee:", shippingFee);
        console.log("Duties Fee:", dutiesFee);
        console.log("Discount:", discount);
        console.log("Final Total:", finalTotal);
    
        // Update the discount display
        if (discountElement) {
            discountElement.textContent = `S$${discount.toFixed(2)}`;
        }
        
        // Update the total price dynamically
        if (totalElement) {
            totalElement.textContent = `S$${finalTotal.toFixed(2)}`;
        }

        // Update the discount in the order summary
        const orderSummaryDiscountElement = document.getElementById('orderSummaryDiscount');
        if (orderSummaryDiscountElement) {
            orderSummaryDiscountElement.textContent = `-S$${discount.toFixed(2)}`;
        }
    }

    // Shipping form validation and navigation
    const shippingForm = document.getElementById('shipping-form');
    const continueToPaymentBtn = document.getElementById('continue-to-payment');

    if (continueToPaymentBtn) {
        continueToPaymentBtn.addEventListener('click', (e) => {
            // Form has its own validation with onsubmit="return validateForm();"
            // The event listener is just for additional handling if needed
        });
    }

    // Country autocomplete functionality
    const countryInput = document.getElementById('country');
    if (countryInput) {
        // Wrap the country input in a container for proper positioning
        const wrapper = document.createElement('div');
        wrapper.className = 'country-field-wrapper';
        countryInput.parentNode.insertBefore(wrapper, countryInput);
        wrapper.appendChild(countryInput);
        
        // Initialize autocomplete with countries array
        const countries = ["Afghanistan", "Albania", "Algeria", "Andorra", "Angola", "Antigua and Barbuda", "Argentina", "Armenia", "Australia", "Austria", "Azerbaijan", "Bahamas", "Bahrain", "Bangladesh", "Barbados", "Belarus", "Belgium", "Belize", "Benin", "Bhutan", "Bolivia", "Bosnia and Herzegovina", "Botswana", "Brazil", "Brunei", "Bulgaria", "Burkina Faso", "Burundi", "Cabo Verde", "Cambodia", "Cameroon", "Canada", "Central African Republic", "Chad", "Chile", "China", "Colombia", "Comoros", "Congo", "Costa Rica", "Croatia", "Cuba", "Cyprus", "Czech Republic", "Denmark", "Djibouti", "Dominica", "Dominican Republic", "Ecuador", "Egypt", "El Salvador", "Equatorial Guinea", "Eritrea", "Estonia", "Eswatini", "Ethiopia", "Fiji", "Finland", "France", "Gabon", "Gambia", "Georgia", "Germany", "Ghana", "Greece", "Grenada", "Guatemala", "Guinea", "Guinea-Bissau", "Guyana", "Haiti", "Honduras", "Hungary", "Iceland", "India", "Indonesia", "Iran", "Iraq", "Ireland", "Israel", "Italy", "Jamaica", "Japan", "Jordan", "Kazakhstan", "Kenya", "Kiribati", "Kuwait", "Kyrgyzstan", "Laos", "Latvia", "Lebanon", "Lesotho", "Liberia", "Libya", "Liechtenstein", "Lithuania", "Luxembourg", "Madagascar", "Malawi", "Malaysia", "Maldives", "Mali", "Malta", "Marshall Islands", "Mauritania", "Mauritius", "Mexico", "Micronesia", "Moldova", "Monaco", "Mongolia", "Montenegro", "Morocco", "Mozambique", "Myanmar", "Namibia", "Nauru", "Nepal", "Netherlands", "New Zealand", "Nicaragua", "Niger", "Nigeria", "North Korea", "North Macedonia", "Norway", "Oman", "Pakistan", "Palau", "Palestine", "Panama", "Papua New Guinea", "Paraguay", "Peru", "Philippines", "Poland", "Portugal", "Qatar", "Romania", "Russia", "Rwanda", "Saint Kitts and Nevis", "Saint Lucia", "Saint Vincent and the Grenadines", "Samoa", "San Marino", "Sao Tome and Principe", "Saudi Arabia", "Senegal", "Serbia", "Seychelles", "Sierra Leone", "Singapore", "Slovakia", "Slovenia", "Solomon Islands", "Somalia", "South Africa", "South Korea", "South Sudan", "Spain", "Sri Lanka", "Sudan", "Suriname", "Sweden", "Switzerland", "Syria", "Taiwan", "Tajikistan", "Tanzania", "Thailand", "Timor-Leste", "Togo", "Tonga", "Trinidad and Tobago", "Tunisia", "Turkey", "Turkmenistan", "Tuvalu", "Uganda", "Ukraine", "United Arab Emirates", "United Kingdom", "United States", "Uruguay", "Uzbekistan", "Vanuatu", "Vatican City", "Venezuela", "Vietnam", "Yemen", "Zambia", "Zimbabwe"];
        autocomplete(countryInput, countries);
    }

    // Update the autocomplete function in checkout.js
    function autocomplete(inp, arr) {
        let currentFocus;
        
        // Create a container for the autocomplete items
        const autocompleteContainer = document.createElement("DIV");
        autocompleteContainer.setAttribute("class", "autocomplete-items");
        autocompleteContainer.style.maxHeight = "200px"; // Limit height
        autocompleteContainer.style.overflowY = "auto"; // Make it scrollable
        autocompleteContainer.style.display = "none"; // Hide by default
        
        // Insert the container after the input
        inp.parentNode.appendChild(autocompleteContainer);
        
        // Function to display autocomplete suggestions
        function showSuggestions(value) {
            // Close any already open lists
            autocompleteContainer.innerHTML = "";
            
            if (!value) {
                autocompleteContainer.style.display = "none";
                return false;
            }
            
            currentFocus = -1;
            autocompleteContainer.style.display = "block";
            
            // Count matches to limit the number displayed
            let matchCount = 0;
            const maxMatches = 8; // Maximum suggestions to show
            
            // Create a regular expression for case-insensitive search
            const regex = new RegExp(value.replace(/[-\/\\^$*+?.()|[\]{}]/g, '\\$&'), 'i');
            
            for (let i = 0; i < arr.length; i++) {
                // Check if the item starts with the same letters as the text field value
                if (regex.test(arr[i])) {
                    if (matchCount >= maxMatches) break; // Limit number of suggestions
                    
                    matchCount++;
                    // Create a DIV element for each matching element
                    const itemDiv = document.createElement("DIV");
                    
                    // Bold the matching characters
                    const index = arr[i].search(regex);
                    itemDiv.innerHTML = arr[i].substr(0, index) + 
                                        "<strong>" + arr[i].substr(index, value.length) + "</strong>" +
                                        arr[i].substr(index + value.length);
                    
                    itemDiv.innerHTML += "<input type='hidden' value='" + arr[i] + "'>";
                    
                    // Execute a function when someone clicks on an item value
                    itemDiv.addEventListener("click", function(e) {
                        // Insert the value into the text field
                        inp.value = this.getElementsByTagName("input")[0].value;
                        
                        // Close the list
                        autocompleteContainer.style.display = "none";
                        
                        // Focus on the next field (if there is one)
                        const form = inp.closest('form');
                        const inputs = Array.from(form.elements);
                        const currentIndex = inputs.indexOf(inp);
                        if (currentIndex < inputs.length - 1) {
                            inputs[currentIndex + 1].focus();
                        }
                    });
                    
                    autocompleteContainer.appendChild(itemDiv);
                }
            }
        }
        
        // Execute a function when someone writes in the text field
        inp.addEventListener("input", function(e) {
            showSuggestions(this.value);
        });
        
        // Execute a function when someone clicks in the text field
        inp.addEventListener("focus", function(e) {
            if (this.value) {
                showSuggestions(this.value);
            }
        });
        
        // Close the list when clicking elsewhere
        document.addEventListener("click", function(e) {
            if (e.target !== inp && e.target.parentNode !== autocompleteContainer) {
                autocompleteContainer.style.display = "none";
            }
        });
        
        // Execute a function when pressing a key on the keyboard
        inp.addEventListener("keydown", function(e) {
            if (autocompleteContainer.style.display === "none") return;
            
            let items = autocompleteContainer.getElementsByTagName("div");
            if (!items.length) return;
            
            // Arrow DOWN key
            if (e.keyCode === 40) {
                currentFocus++;
                // Make sure we don't go beyond available items
                if (currentFocus >= items.length) currentFocus = 0;
                setActive(items);
            } 
            // Arrow UP key
            else if (e.keyCode === 38) {
                currentFocus--;
                // Make sure we don't go below first item
                if (currentFocus < 0) currentFocus = (items.length - 1);
                setActive(items);
            } 
            // ENTER key
            else if (e.keyCode === 13) {
                e.preventDefault(); // Prevent form submission
                if (currentFocus > -1 && items) {
                    // Simulate click on the active item
                    items[currentFocus].click();
                }
            }
        });
        
        // Highlight the active item
        function setActive(items) {
            // Remove active class from all items
            for (let i = 0; i < items.length; i++) {
                items[i].classList.remove("autocomplete-active");
            }
            
            // Add active class to current item
            if (currentFocus >= 0 && currentFocus < items.length) {
                items[currentFocus].classList.add("autocomplete-active");
                
                // Scroll item into view if needed
                const containerHeight = autocompleteContainer.offsetHeight;
                const itemTop = items[currentFocus].offsetTop;
                const itemHeight = items[currentFocus].offsetHeight;
                
                if (itemTop < autocompleteContainer.scrollTop) {
                    autocompleteContainer.scrollTop = itemTop;
                } else if (itemTop + itemHeight > autocompleteContainer.scrollTop + containerHeight) {
                    autocompleteContainer.scrollTop = itemTop + itemHeight - containerHeight;
                }
            }
        }
    }
    // Debug data attributes
    console.log("DEBUG - Data attributes:");
    console.log("User Points:", document.body.dataset.userPoints);
    console.log("Subtotal:", document.body.dataset.subtotal);
    console.log("Shipping Fee:", document.body.dataset.shippingFee);
    console.log("Duties Fee:", document.body.dataset.dutiesFee);
    console.log("Tax:", document.body.dataset.tax);
});

// Add this function to your checkout.js file
function validateForm() {
    let isValid = true;
    let firstInvalidField = null;
    
    // Only validate if we're using a new address
    if (document.getElementById('newAddress').checked) {
        // Length validations
        const lengthValidations = [
            { id: 'first_name', maxLength: 50, label: 'First name' },
            { id: 'last_name', maxLength: 50, label: 'Last name' },
            { id: 'address', maxLength: 100, label: 'Street address' },
            { id: 'apartment', maxLength: 100, label: 'Apartment/Suite' },
            { id: 'city', maxLength: 50, label: 'City' },
            { id: 'state', maxLength: 50, label: 'State/Province' },
            { id: 'postal_code', maxLength: 20, label: 'Postal code' },
            { id: 'country', maxLength: 50, label: 'Country' },
            { id: 'phone', maxLength: 15, label: 'Phone number' }
        ];
        
        for (const validation of lengthValidations) {
            const field = document.getElementById(validation.id);
            const value = field.value.trim();
            
            if (value && value.length > validation.maxLength) {
                showError(field, `${validation.label} must be ${validation.maxLength} characters or less`);
                isValid = false;
                firstInvalidField = firstInvalidField || field;
            } else {
                clearError(field);
            }
        }
        
        // Other validations (required fields, formats, etc.)
        // ...existing validation code...
    }
    
    // Points validation
    if (document.getElementById('usePointsCheckbox').checked) {
        const pointsToUse = document.getElementById('pointsToUse');
        const maxPoints = parseInt(pointsToUse.getAttribute('max'));
        const enteredPoints = parseInt(pointsToUse.value);
        
        if (isNaN(enteredPoints) || enteredPoints < 0 || enteredPoints > maxPoints) {
            showError(pointsToUse, `Please enter a valid number of points (0-${maxPoints})`);
            isValid = false;
            firstInvalidField = firstInvalidField || pointsToUse;
        } else {
            clearError(pointsToUse);
        }
    }
    
    if (firstInvalidField) {
        firstInvalidField.focus();
    }
    
    return isValid;
}

// Helper functions for form validation
function showError(input, message) {
    clearError(input);
    
    const errorDiv = document.createElement('div');
    errorDiv.className = 'error-message';
    errorDiv.textContent = message;
    errorDiv.style.color = 'red';
    errorDiv.style.fontSize = '0.8em';
    errorDiv.style.marginTop = '5px';
    
    input.style.borderColor = 'red';
    input.classList.add('error-input');
    
    input.parentNode.insertBefore(errorDiv, input.nextSibling);
}

function clearError(input) {
    input.style.borderColor = '';
    input.classList.remove('error-input');
    
    const next = input.nextElementSibling;
    if (next && next.className === 'error-message') {
        next.parentNode.removeChild(next);
    }
}