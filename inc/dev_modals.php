<!-- Product Create Modal -->
<div id="product-create-modal" class="modal">
    <button class="close-btn" id="close-product-create">&times;</button>
    <h2>Create New Product</h2>
    <form id="product-create-form" method="POST" action="inc/productCreateForm.php" enctype="multipart/form-data">
        <input type="hidden" name="action" value="create_product">
        <?php echo getCsrfTokenField(); ?>
        <label for="product-brand">Product Brand</label>
        <input type="text" id="product-brand" name="brand" required maxlength="50">
        <label for="product-model">Product Model</label>
        <input type="text" id="product-model" name="model" required maxlength="50">
        <label for="product-price">Price</label>
        <input type="number" id="product-price" name="price" step="0.01" required min="0" title="Enter a valid price">
        <label for="product-image">Upload Image</label>
        <input type="file" id="product-image" name="image_file" accept="image/*" required>
        <label for="product-image-url">Or Enter Image URL</label>
        <input type="text" id="product-image-url" name="image_url">    
        <label for="product-specs">Product Specs (JSON)</label>
        <textarea id="product-specs" name="specs" required></textarea>
        <label for="product-colour">Product Colour (JSON)</label>
        <textarea id="product-colour" name="colour" required></textarea>
        <label for="product-capacity">Product Capacity (JSON)</label>
        <textarea id="product-capacity" name="capacity" required></textarea>
        <button type="submit" class="create-btn">Create</button>
    </form>
</div>
<div id="product-create-overlay" class="overlay"></div>

<!-- Product Edit Modal -->
<div id="product-edit-modal" class="modal">
    <button class="close-btn" id="close-product-edit">&times;</button>
    <h2>Edit Product</h2>
    <form id="product-edit-form" method="POST" action="inc/productEditForm.php" enctype="multipart/form-data">
        <input type="hidden" name="action" value="edit_product">
        <?php echo getCsrfTokenField(); ?>
        <input type="hidden" id="edit-product-id" name="product_id">        
        <label for="edit-product-brand">Product Brand</label>
        <input type="text" id="edit-product-brand" name="brand" required maxlength="50">        
        <label for="edit-product-model">Product Model</label>
        <input type="text" id="edit-product-model" name="model" required maxlength="50">        
        <label for="edit-product-price">Price</label>
        <input type="number" id="edit-product-price" name="price" step="0.01" required min="0" title="Enter a valid price">
        <div class="current-image-container">
            <label>Current Image:</label>
            <div class="current-image-preview" id="current-image-preview"></div>
            <input type="hidden" id="edit-product-image-url" name="image_url">
        </div>
        <label for="edit-product-image">Upload New Image (Optional)</label>
        <input type="file" id="edit-product-image" name="image_file" accept="image/*">
        <label for="edit-product-specs">Product Specs (JSON)</label>
        <textarea id="edit-product-specs" name="specs" required></textarea>        
        <label for="edit-product-colour">Product Colour (JSON)</label>
        <textarea id="edit-product-colour" name="colour" required></textarea>        
        <label for="edit-product-capacity">Product Capacity (JSON)</label>
        <textarea id="edit-product-capacity" name="capacity" required></textarea>     
        <button type="submit" class="create-btn">Save Changes</button>
    </form>
</div>
<div id="product-edit-overlay" class="overlay"></div>

<!-- Product Delete Modal -->
<div id="product-delete-modal" class="modal">
    <button class="close-btn" id="close-product-delete">&times;</button>
    <h2>Confirm Delete</h2>
    <p>Are you sure you want to delete this product? You cannot undo this action.</p>
    <form id="product-delete-form" method="POST" action="inc/productDeleteForm.php">
        <input type="hidden" name="action" value="delete_product">
        <?php echo getCsrfTokenField(); ?>
        <input type="hidden" id="delete-product-id" name="product_id">
        <div class="form-actions">
            <button type="button" class="cancel-btn" id="cancel-product-delete">Cancel</button>
            <button type="submit" class="delete-btn">Delete</button>
        </div>
    </form>
</div>
<div id="product-delete-overlay" class="overlay"></div>

<!-- User Create Modal -->
<div id="user-create-modal" class="modal">
    <button class="close-btn" id="close-user-create">&times;</button>
    <h2>Create New User</h2>
    <form id="user-create-form">
        <label>Role</label>
        <div class="radio-group-create">
            <input type="radio" id="create-user-role-user" name="edit-user-role" value="user" checked>
            <label for="create-user-role-user">User</label>
            <input type="radio" id="create-user-role-admin" name="edit-user-role" value="admin">
            <label for="create-user-role-admin">Admin</label>
        </div>
        <label for="user-first-name">First Name</label>
        <input type="text" id="user-first-name" required>
        <label for="user-last-name">Last Name</label>
        <input type="text" id="user-last-name" required>
        <label for="user-email">Email</label>
        <input type="email" id="user-email" required>
        <label for="user-password">Password</label>
        <input type="password" id="user-password" required>
        <label for="user-confirm-password">Confirm Password</label>
        <input type="password" id="user-confirm-password" required>
        <label for="user-phone">Phone</label>
        <input type="text" id="user-phone">
        <label for="user-default-shipping-address-id">Default Shipping Address ID</label>
        <input type="text" id="user-default-shipping-address">
        <label for="user-default-billing-address-id">Default Billing Address ID</label>
        <input type="text" id="user-default-billing-address-id">
        <div id="create-user-error" class="error-message" style="color: red; margin: 10px 0;"></div>
        <button type="submit" class="create-btn">Create</button>
    </form>
</div>
<div id="user-create-overlay" class="overlay"></div>

<!-- User Edit Modal -->
<div id="user-edit-modal" class="modal">
    <button class="close-btn" id="close-user-edit">&times;</button>
    <h2>Edit User</h2>
    <form id="user-edit-form">
        <label>Role</label>
        <div class="radio-group-edit">
            <input type="radio" id="edit-user-role-user" name="edit-user-role" value="user" checked>
            <label for="edit-user-role-user">User</label>
            <input type="radio" id="edit-user-role-admin" name="edit-user-role" value="admin">
            <label for="edit-user-role-admin">Admin</label>
        </div>
        <label for="edit-user-first-name">First Name</label>
        <input type="text" id="edit-user-first-name">
        <label for="edit-user-last-name">Last Name</label>
        <input type="text" id="edit-user-last-name">
        <label for="edit-user-email">Email</label>
        <input type="email" id="edit-user-email">
        <label for="edit-user-password">Password</label>
        <input type="password" id="edit-user-password">
        <label for="edit-user-phone">Phone</label>
        <input type="text" id="edit-user-phone">
        <label for="edit-user-default-shipping-address-id">Default Shipping Address ID</label>
        <input type="text" id="edit-user-default-shipping-address">
        <label for="edit-user-default-billing-address-id">Default Billing Address ID</label>
        <input type="text" id="edit-user-default-billing-address-id">
        <button type="submit" class="create-btn">Save Changes</button>
    </form>
</div>
<div id="user-edit-overlay" class="overlay"></div>

<!-- User Delete Modal -->
<div id="user-delete-modal" class="modal">
    <button class="close-btn" id="close-user-delete">&times;</button>
    <h2>Confirm Delete</h2>
    <p>Are you sure you want to delete this user?</p>
    <input type="hidden" id="delete-user-id">
    <button id="confirm-user-delete" class="delete-btn">Delete</button>
    <button id="cancel-user-delete" class="create-btn">Cancel</button>
</div>
<div id="user-delete-overlay" class="overlay"></div>

<script>
    document.addEventListener("DOMContentLoaded", function () {
    // Initialize DOM elements
    const userDeleteModal = document.getElementById("user-delete-modal");
    const deleteUserIdInput = document.getElementById("delete-user-id");
    const confirmUserDelete = document.getElementById("confirm-user-delete");
    const cancelUserDelete = document.getElementById("cancel-user-delete");
    const userCreateForm = document.getElementById("user-create-form");
    const userEditForm = document.getElementById('user-edit-form');
    const searchInput = document.getElementById('users-search-input');
    const searchButton = document.getElementById('users-search-btn');
    const usersTable = document.querySelector('.users-table tbody');
    const usersResetBtn = document.getElementById('users-reset-btn');
    const closeUserDelete = document.getElementById('close-user-delete');

    // Delete User Modal Functions
    window.openDeleteUserModal = function (userId) {
        console.log('openDeleteUserModal called with userId:', userId, 'type:', typeof userId);
    
        if (!userId) {
            console.error('User ID is null or empty');
            return;
        }
        
        const deleteUserIdInput = document.getElementById("delete-user-id");
        
        if (!deleteUserIdInput) {
            console.error('delete-user-id input element not found');
            return;
        }
        
        deleteUserIdInput.value = userId;
        console.log('Set hidden input value to:', deleteUserIdInput.value);
        
        const userDeleteModal = document.getElementById("user-delete-modal");
        const userDeleteOverlay = document.getElementById("user-delete-overlay");
        if (userDeleteModal) {
            userDeleteModal.style.display = "block";
            userDeleteModal.classList.add('show');
            if (userDeleteOverlay) {
                userDeleteOverlay.classList.add('active');
            }
        } else {
            console.error('user-delete-modal element not found');
        }
    };

    // Handle delete confirmation
    confirmUserDelete.addEventListener("click", function () {
        const userId = deleteUserIdInput.value;

        if (!userId) {
            console.error('No user ID found in hidden input');
            return;
        }
        console.log('Sending delete request for user ID:', userId);

        const formData = new FormData();
        formData.append('delete_user', '1');
        formData.append('user_id', userId);

        fetch("dev.php", {
            method: "POST",
            body: formData
        })
        .then(response => {
            if (!response.ok) {
                return response.text().then(text => {
                    throw new Error(`Server error (${response.status}): ${text}`);
                });
            }
            return response.json();
        })
        .then(data => {
            console.log('Delete response:', data);
            alert(data.message || 'User deleted successfully');
            userDeleteModal.style.display = "none";
            userDeleteModal.classList.remove('show');
            document.getElementById("user-delete-overlay").classList.remove('active');
            window.location.reload();
        })
        .catch(error => {
            console.error("Error:", error);
            alert("Failed to delete user: " + error.message);
        });
    });

    // Handle cancel delete
    cancelUserDelete.addEventListener("click", function () {
        userDeleteModal.style.display = "none";
        userDeleteModal.classList.remove('show');
        document.getElementById("user-delete-overlay").classList.remove('active');
    });

    // Close delete modal
    if (closeUserDelete) {
        closeUserDelete.addEventListener('click', function() {
            userDeleteModal.style.display = "none";
            userDeleteModal.classList.remove('show');
            document.getElementById("user-delete-overlay").classList.remove('active');
        });
    }

    // Create User Form Handler
    userCreateForm.addEventListener("submit", function (event) {
        event.preventDefault();
        const errorContainer = document.getElementById('create-user-error');
        const submitButton = event.target.querySelector('button[type="submit"]');
        
        // Clear previous errors and reset button state
        errorContainer.innerHTML = '';
        errorContainer.style.color = 'black';
        submitButton.disabled = true;
        
        try {
            const formData = new FormData();
            formData.append('create_user', '1');
            
            // Get and validate form data
            const password = document.getElementById('user-password').value;
            const confirmPassword = document.getElementById('user-confirm-password').value;
            const firstName = document.getElementById('user-first-name').value;
            const lastName = document.getElementById('user-last-name').value;
            const email = document.getElementById('user-email').value;
            const phone = document.getElementById('user-phone').value;

            // Validation checks
            const nameRegex = /^[a-zA-Z\s]{1,50}$/;
            if (!nameRegex.test(firstName)) {
                submitButton.disabled = false; // Re-enable button on validation error
                throw new Error("First Name must contain only letters and spaces, max 50 characters");
            }
            if (!nameRegex.test(lastName)) {
                submitButton.disabled = false; // Re-enable button on validation error
                throw new Error("Last Name must contain only letters and spaces, max 50 characters");
            }

            if (!password.match(/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/)) {
                submitButton.disabled = false; // Re-enable button on validation error
                throw new Error("Password must be at least 8 characters long and contain at least one uppercase letter, one lowercase letter, and one number");
            }
            if (password !== confirmPassword) {
                submitButton.disabled = false; // Re-enable button on validation error
                throw new Error("Passwords do not match!");
            }

            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                submitButton.disabled = false; // Re-enable button on validation error
                throw new Error("Please enter a valid email address");
            }

            // Append form data
            formData.append('first_name', firstName);
            formData.append('last_name', lastName);
            formData.append('email', email);
            formData.append('password', password);
            formData.append('phone', phone || '');
            formData.append('role', document.querySelector('input[name="edit-user-role"]:checked').value);
            formData.append('shipping_address', document.getElementById('user-default-shipping-address').value || '');
            formData.append('billing_address', document.getElementById('user-default-billing-address-id').value || '');

            // Show loading state
            errorContainer.innerHTML = 'Processing...';
            errorContainer.style.color = 'blue';

            fetch("dev.php", {
                method: "POST",
                body: formData
            })
            .then(async response => {
                const text = await response.text();
                console.log('Raw response:', text);
                
                try {
                    const data = JSON.parse(text);
                    if (!data.success) {
                        errorContainer.style.color = 'red';
                        submitButton.disabled = false; // Re-enable button on server error
                        throw new Error(data.message || 'Failed to create user');
                    }
                    
                    // Success handling
                    errorContainer.style.color = 'green';
                    errorContainer.innerHTML = 'User created successfully!';
                    setTimeout(() => {
                        document.getElementById('user-create-modal').style.display = "none";
                        userCreateForm.reset();
                        window.location.reload();
                    }, 1500);
                    
                } catch (e) {
                    submitButton.disabled = false; // Re-enable button on server error
                    throw new Error('Server error: ' + e.message);
                }
            })
            .catch(error => {
                console.error("Error:", error);
                errorContainer.style.color = 'red';
                errorContainer.innerHTML = `<p>${error.message}</p>`;
                submitButton.disabled = false; // Re-enable button on fetch error
            });

        } catch (error) {
            console.error("Validation Error:", error);
            errorContainer.style.color = 'red';
            errorContainer.innerHTML = `<p>${error.message}</p>`;
            submitButton.disabled = false; // Re-enable button on validation error
        }
    });

    // Edit User Modal Functions
    window.openEditUserModal = function(userData) {
        console.log('Opening edit modal with user data:', userData); // Debug
        
        const editModal = document.getElementById('user-edit-modal');
        const userEditOverlay = document.getElementById('user-edit-overlay');
        
        if (!userData || typeof userData !== 'object') {
            console.error('Invalid user data:', userData);
            return;
        }
        
        // Remove existing hidden input if present
        const existingHiddenInput = document.getElementById('edit-user-id');
        if (existingHiddenInput) {
            existingHiddenInput.remove();
        }
        
        // Populate form fields
        document.getElementById('edit-user-first-name').value = userData.first_name || '';
        document.getElementById('edit-user-last-name').value = userData.last_name || '';
        document.getElementById('edit-user-email').value = userData.email || '';
        document.getElementById('edit-user-phone').value = userData.phone || '';
        document.getElementById('edit-user-default-shipping-address').value = userData.default_shipping_address_id || '';
        document.getElementById('edit-user-default-billing-address-id').value = userData.default_billing_address_id || '';
        
        // Set role radio button
        const roleRadio = document.querySelector(`input[name="edit-user-role"][value="${userData.role}"]`);
        if (roleRadio) {
            roleRadio.checked = true;
        }
        
        // Add hidden input for user ID to the form
        const userEditForm = document.getElementById('user-edit-form');
        if (userEditForm) {
            const hiddenInput = document.createElement('input');
            hiddenInput.type = 'hidden';
            hiddenInput.id = 'edit-user-id';
            hiddenInput.name = 'user_id';
            hiddenInput.value = userData.user_id;
            userEditForm.appendChild(hiddenInput);
        } else {
            console.error('user-edit-form not found');
        }
        
        // Show the modal
        if (editModal) {
            editModal.style.display = 'block';
            editModal.classList.add('show');
            if (userEditOverlay) {
                userEditOverlay.classList.add('active');
            }
        } else {
            console.error('user-edit-modal not found');
        }
    };

    // Edit User Form Handler
    userEditForm.addEventListener('submit', function (e) {
    e.preventDefault();
    // Check if error container already exists, if not create it
    let errorContainer = this.querySelector('.error-message');
    if (!errorContainer) {
        errorContainer = document.createElement('div');
        errorContainer.className = 'error-message';
        errorContainer.style.color = 'red';
        errorContainer.style.margin = '10px 0';
        this.appendChild(errorContainer);
    }
    
    // Clear previous error messages
    errorContainer.innerHTML = '';
    
    const submitButton = e.target.querySelector('button[type="submit"]');
    submitButton.disabled = true;
    
    try {
        // Get form data
        const firstName = document.getElementById('edit-user-first-name').value;
        const lastName = document.getElementById('edit-user-last-name').value;
        const email = document.getElementById('edit-user-email').value;
        const password = document.getElementById('edit-user-password').value;
        const phone = document.getElementById('edit-user-phone').value;
        
        // IMPORTANT - Check role selection explicitly
        const roleRadios = document.querySelectorAll('input[name="edit-user-role"]');
        let selectedRole = null;
        let debugRoleInfo = "Available roles: ";
        
        // Log all roles for debugging
        roleRadios.forEach(radio => {
            debugRoleInfo += `${radio.value}(${radio.checked ? 'checked' : 'unchecked'}) `;
            if (radio.checked) {
                selectedRole = radio;
            }
        });
        console.log(debugRoleInfo);
        
        // Double-check with querySelector too to see if there's a discrepancy
        const queriedRole = document.querySelector('input[name="edit-user-role"]:checked');
        console.log("Role via querySelector:", queriedRole ? queriedRole.value : "none selected");
        
        // Use the role we found through manual checking
        if (!selectedRole) {
            throw new Error("Please select a role");
        }
        
        const role = selectedRole.value;
        console.log("Final selected role to be sent:", role);
        
        if (!['user', 'admin'].includes(role)) {
            throw new Error("Invalid role selected");
        }

        // Rest of validation code...
        const nameRegex = /^[a-zA-Z\s]{1,50}$/;
        if (!nameRegex.test(firstName)) {
            throw new Error("First Name must contain only letters and spaces, max 50 characters");
        }
        if (!nameRegex.test(lastName)) {
            throw new Error("Last Name must contain only letters and spaces, max 50 characters");
        }

        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email)) {
            throw new Error("Please enter a valid email address");
        }

        if (password) {
            if (!password.match(/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/)) {
                throw new Error("Password must be at least 8 characters long and contain at least one uppercase letter, one lowercase letter, and one number");
            }
        }

        const userId = document.getElementById('edit-user-id').value;
        if (!userId) {
            console.warn("User ID might be missing or empty:", userId);
        }

        // Create and log the entire form data for debugging
        const formData = new FormData();
        formData.append('edit_user', '1');
        formData.append('user_id', userId);
        formData.append('first_name', firstName);
        formData.append('last_name', lastName);
        formData.append('email', email);
        formData.append('role', role);
        
        if (password) {
            formData.append('password', password);
        }
        formData.append('phone', phone || '');

        const shippingAddress = document.getElementById('edit-user-default-shipping-address').value.trim();
        const billingAddress = document.getElementById('edit-user-default-billing-address-id').value.trim();
        
        if (shippingAddress) formData.append('shipping_address', shippingAddress);
        if (billingAddress) formData.append('billing_address', billingAddress);

        // Log ALL form data being sent
        console.log("---FORM DATA BEING SENT---");
        for (let pair of formData.entries()) {
            console.log(pair[0] + ': ' + pair[1]);
        }
        console.log("-------------------------");

        // Show loading state
        errorContainer.style.color = 'blue';
        errorContainer.innerHTML = 'Processing...';

        // Send the request with enhanced debugging
        fetch('dev.php', {
            method: 'POST',
            body: formData
        })
        .then(async response => {
            // Log entire response for debugging
            const text = await response.text();
            console.log("Raw server response:", text);
            
            try {
                const data = JSON.parse(text);
                console.log("Parsed response:", data);
                
                if (!data.success) {
                    throw new Error(data.message || 'Failed to update user');
                }
                
                errorContainer.style.color = 'green';
                errorContainer.innerHTML = 'User updated successfully!';
                
                // Log what was actually saved according to the server
                if (data.updated_data) {
                    console.log("Server confirms these fields were updated:", data.updated_data);
                }
                
                setTimeout(() => {
                    document.getElementById('user-edit-modal').style.display = 'none';
                    window.location.reload();
                }, 1500);
                
            } catch (e) {
                throw new Error('Server error: ' + e.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            errorContainer.style.color = 'red';
            errorContainer.innerHTML = `<p>${error.message}</p>`;
            submitButton.disabled = false;
        });

    } catch (error) {
        console.error("Validation Error:", error);
        errorContainer.style.color = 'red';
        errorContainer.innerHTML = `<p>${error.message}</p>`;
        submitButton.disabled = false;
    }
});

    // Search functionality
    function performEmailSearch() {
        const searchTerm = searchInput.value.trim();
        
        const formData = new FormData();
        formData.append('search_users', '1');
        formData.append('search_term', searchTerm);

        fetch('dev.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateUsersTable(data.users);
            } else {
                alert('Error searching users: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to search users. Please try again.');
        });
    }

    // Show All Users functionality
    function showAllUsers() {
        if (searchInput) {
            searchInput.value = '';
        }
        
        fetch('dev.php?action=get_all_users', {
            method: 'GET'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateUsersTable(data.users);
            } else {
                alert('Error fetching users: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to fetch users. Please try again.');
        });
    }

    function updateUsersTable(users) {
    if (!usersTable) return;

    usersTable.innerHTML = '';
    users.forEach(user => {
        // Create a new row
        const row = document.createElement('tr');
        
        // Debug log
        console.log('Processing user:', user);
        
        // Create a safe copy of the user object
        const safeUser = {
            user_id: user.user_id || '',
            email: user.email || '',
            phone: user.phone || '',
            first_name: user.first_name || '',
            last_name: user.last_name || '',
            role: user.role || '',
            default_shipping_address_id: user.default_shipping_address_id || '',
            default_billing_address_id: user.default_billing_address_id || ''
        };

        // Debug log
        console.log('Safe user object:', safeUser);

        row.innerHTML = `
            <td>#${escapeHtml(safeUser.user_id)}</td>
            <td>${escapeHtml(safeUser.email)}</td>
            <td>${escapeHtml(safeUser.phone)}</td>
            <td>${escapeHtml(safeUser.first_name)}</td>
            <td>${escapeHtml(safeUser.last_name)}</td>
            <td>${escapeHtml(safeUser.role)}</td>
            <td>${escapeHtml(safeUser.default_shipping_address_id)}</td>
            <td>${escapeHtml(safeUser.default_billing_address_id)}</td>
            <td>
                <button type="button" class="edit-btn" onclick='openEditUserModal(${JSON.stringify(safeUser)})'>Edit</button>
                <button type="button" class="delete-btn" onclick="openDeleteUserModal('${safeUser.user_id}')">Delete</button>
            </td>
        `;
        usersTable.appendChild(row);
    });
}

    function attachUserActionListeners() {
    const editButtons = document.querySelectorAll('.users-table .edit-btn');
    const deleteButtons = document.querySelectorAll('.users-table .delete-btn');

    editButtons.forEach(button => {
        button.addEventListener('click', function () {
            const userData = JSON.parse(this.getAttribute('data-user'));
            openEditUserModal(userData);
        });
    });

    deleteButtons.forEach(button => {
        button.addEventListener('click', function () {
            const userId = this.getAttribute('data-user-id');
            openDeleteUserModal(userId);
        });
    });
}

    // Helper function to escape HTML
    function escapeHtml(unsafe) {
        if (unsafe === null || unsafe === undefined) return '';
        return unsafe
            .toString()
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    // Add event listeners
    if (searchButton) {
        searchButton.addEventListener('click', performEmailSearch);
    }

    if (searchInput) {
        searchInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                performEmailSearch();
            }
        });
    }

    if (usersResetBtn) {
        usersResetBtn.addEventListener('click', showAllUsers);
    }
});
</script>