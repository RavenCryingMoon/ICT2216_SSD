document.addEventListener('DOMContentLoaded', function() {
  // Get all required elements
  const form = document.getElementById('profileForm');
  const editButton = document.getElementById('editButton');
  const saveButton = document.getElementById('saveButton');
  const inputs = form.querySelectorAll('input:not([type="hidden"]), textarea');
  
  // Create a "Remove Address" button
  const removeAddressButton = document.createElement('button');
  removeAddressButton.type = 'button';
  removeAddressButton.id = 'removeAddressButton';
  removeAddressButton.className = 'remove-btn hidden';
  removeAddressButton.textContent = 'Remove Address';
  
  // Insert the button after the shipping section heading
  const shippingHeading = document.querySelector('#profileForm h2');
  if (shippingHeading) {
      // Insert the Remove Address button after the heading
      shippingHeading.insertAdjacentElement('afterend', removeAddressButton);
        
      // Add some margin to the button for better appearance
      removeAddressButton.style.marginBottom = '10px';
      removeAddressButton.style.marginLeft = '0';
  } else {
      console.error('Shipping address heading not found');
  }
  
  // Add a hidden field to track which section is being edited
  const updateFlagField = document.createElement('input');
  updateFlagField.type = 'hidden';
  updateFlagField.name = 'updateShippingAddress';
  updateFlagField.value = 'false'; // Default to not updating shipping
  if (form) {
      form.appendChild(updateFlagField);
  }
  
  // Add edit button functionality
  if (editButton) {
      editButton.addEventListener('click', function() {
          inputs.forEach(input => input.disabled = false);
          editButton.classList.add('hidden');
          saveButton.classList.remove('hidden');
          removeAddressButton.classList.remove('hidden'); // Show the remove button in edit mode
      });
  }
  
  // Add "Remove Address" button functionality
  if (removeAddressButton) {
      removeAddressButton.addEventListener('click', function() {
          // Clear all shipping address fields
          const shippingFields = form.querySelectorAll('[name^="shipping"]');
          shippingFields.forEach(field => {
              field.value = '';
          });
          
          // Set the update flag to true to process the address removal
          updateFlagField.value = 'true';
          
          // Confirmation
          alert('Address will be removed when you save your profile.');
      });
  }
  
  // Add change event listeners to shipping fields
  const shippingFields = form.querySelectorAll('[name^="shipping"]');
  shippingFields.forEach(field => {
      field.addEventListener('change', function() {
          // If any shipping field changes, set the flag to true
          updateFlagField.value = 'true';
      });
  });

  // Form submission handler
  if (form) {
      form.addEventListener('submit', function(e) {
          e.preventDefault();
          
          // CALL VALIDATION HERE BEFORE SUBMITTING
          if (!validateForm()) {
              return false; // Stop form submission if validation fails
          }
          
          const formData = new FormData(form);

          // Show a loading indicator or disable the form
          saveButton.disabled = true;
          saveButton.textContent = 'Saving...';

          fetch('edit_profile.php', {
              method: 'POST',
              body: formData
          })
          .then(response => {
              if (!response.ok) {
                  throw new Error('Network response was not ok: ' + response.statusText);
              }
              return response.text();
          })
          .then(text => {
              console.log('Raw server response:', text);  // Debugging
              try {
                  return JSON.parse(text);
              } catch (e) {
                  console.error('Error parsing JSON:', e);
                  console.error('Response text:', text);
                  throw new Error('Invalid JSON response from server');
              }
          })
          .then(data => {
              if (data.success) {
                  inputs.forEach(input => input.disabled = true);
                  editButton.classList.remove('hidden');
                  saveButton.classList.add('hidden');
                  removeAddressButton.classList.add('hidden');
                  alert('Profile updated successfully!');
                  // Reload the page to show the updated information
                  window.location.reload();
              } else {
                  throw new Error(data.message || 'Update failed');
              }
          })
          .catch(error => {
              // Show a more detailed error message to the user
              let errorMessage = error.message;
              if (error.message.includes('Invalid JSON')) {
                  errorMessage = 'Server returned an invalid response. Please check server logs.';
              }
              
              alert('Failed to update profile: ' + errorMessage);
              
              // Log additional details to console for debugging
              console.error('Error details:', error);
          })
          .finally(() => {
              // Re-enable the save button
              saveButton.disabled = false;
              saveButton.textContent = 'Save';
          });
      });
  }
});

function validateInput(input, type) {
  const value = input.value.trim();
  if (value === '') return true; // Empty inputs are valid for optional fields
  
  switch(type) {
      case 'email':
          // Simple email format validation
          return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
      case 'phone':
          // Simple phone format validation
          return /^[+]?[0-9\s()-]{8,20}$/.test(value);
      case 'length':
          // Just check if there's a value for required fields
          return value.length > 0;
      default:
          return true;
  }
}

function validateForm() {
  let isValid = true;
  let firstErrorElement = null;
  
  // Length validation for all fields
  const lengthValidation = [
    { id: 'firstName', maxLength: 50, label: 'First name' },
    { id: 'lastName', maxLength: 50, label: 'Last name' },
    { id: 'email', maxLength: 100, label: 'Email' },
    { id: 'phone', maxLength: 20, label: 'Phone' },
    { id: 'shippingFirstName', maxLength: 50, label: 'Shipping first name' },
    { id: 'shippingLastName', maxLength: 50, label: 'Shipping last name' },
    { id: 'shippingAddress', maxLength: 100, label: 'Shipping address' },
    { id: 'shippingApartment', maxLength: 50, label: 'Apartment/Suite' },
    { id: 'shippingCity', maxLength: 50, label: 'City' },
    { id: 'shippingState', maxLength: 50, label: 'State/Province' },
    { id: 'shippingPostalCode', maxLength: 20, label: 'Postal code' },
    { id: 'shippingCountry', maxLength: 50, label: 'Country' },
    { id: 'shippingPhone', maxLength: 20, label: 'Shipping phone' }
  ];
  
  // Check length for all fields
  lengthValidation.forEach(field => {
    const input = document.getElementById(field.id);
    if (input && input.value.trim().length > field.maxLength) {
      showError(input, `${field.label} must be ${field.maxLength} characters or less`);
      isValid = false;
      firstErrorElement = firstErrorElement || input;
    }
  });
  
  // Email validation
  const email = document.getElementById('email');
  if (email.value.trim() && !validateInput(email, 'email')) {
    showError(email, 'Please enter a valid email address');
    isValid = false;
    firstErrorElement = firstErrorElement || email;
  } else if (!email.classList.contains('error-input')) {
    clearError(email);
  }
  
  // Phone validation
  const phone = document.getElementById('phone');
  if (phone.value.trim() && !validateInput(phone, 'phone')) {
    showError(phone, 'Please enter a valid phone number');
    isValid = false;
    firstErrorElement = firstErrorElement || phone;
  } else if (!phone.classList.contains('error-input')) {
    clearError(phone);
  }
  
  // Validate shipping fields if any are provided
  const updateFlagField = document.querySelector('[name="updateShippingAddress"]');
  
  // Check if we have shipping data
  const hasShippingData = Boolean(
    document.getElementById('shippingFirstName').value.trim() ||
    document.getElementById('shippingLastName').value.trim() ||
    document.getElementById('shippingAddress').value.trim() ||
    document.getElementById('shippingCity').value.trim() ||
    document.getElementById('shippingCountry').value.trim() ||
    document.getElementById('shippingPhone').value.trim()
  );
  
  // Explicitly validate shipping phone regardless of other shipping fields
  const shippingPhone = document.getElementById('shippingPhone');
  if (shippingPhone && shippingPhone.value.trim() && !validateInput(shippingPhone, 'phone')) {
    showError(shippingPhone, 'Please enter a valid shipping phone number');
    isValid = false;
    firstErrorElement = firstErrorElement || shippingPhone;
  }
  
  // If any shipping field is filled, all required shipping fields must be filled
  if (hasShippingData && updateFlagField.value === 'true') {
    // Check required shipping fields
    const requiredShippingFields = [
      { id: 'shippingFirstName', label: 'Shipping first name' },
      { id: 'shippingLastName', label: 'Shipping last name' },
      { id: 'shippingAddress', label: 'Shipping address' },
      { id: 'shippingCity', label: 'City' },
      { id: 'shippingCountry', label: 'Country' },
      { id: 'shippingPhone', label: 'Shipping phone' }
    ];
    
    for (const field of requiredShippingFields) {
      const input = document.getElementById(field.id);
      if (!input.value.trim()) {
        showError(input, `${field.label} is required when providing shipping information`);
        isValid = false;
        firstErrorElement = firstErrorElement || input;
      } else if (field.id === 'shippingPhone' && !validateInput(input, 'phone')) {
        // Already validated phone format above
      } else if (!input.classList.contains('error-input')) {
        clearError(input);
      }
    }
  }
  
  if (firstErrorElement) {
    firstErrorElement.focus();
  }
  
  return isValid;
}

// Improve the showError function to handle styling consistently
function showError(input, message) {
  // Clear any existing errors first
  clearError(input);
  
  // Create error element
  const errorDiv = document.createElement('div');
  errorDiv.className = 'error-message';
  errorDiv.textContent = message;
  errorDiv.style.color = 'red';
  errorDiv.style.fontSize = '0.8em';
  errorDiv.style.marginTop = '5px';
  
  // Add error styling to input
  input.style.borderColor = 'red';
  input.classList.add('error-input'); // Add a class for additional styling if needed
  
  // Insert error after input
  input.parentNode.insertBefore(errorDiv, input.nextSibling);
  
  // Log to console for debugging
  console.log(`Error shown for ${input.id}: ${message}`);
}

function clearError(input) {
  // Reset input styling
  input.style.borderColor = '';
  input.classList.remove('error-input'); // Remove the error class
  
  // Remove error message if exists
  const next = input.nextElementSibling;
  if (next && next.className === 'error-message') {
      next.parentNode.removeChild(next);
  }
}