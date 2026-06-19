<?php require_once __DIR__ . "/../csrf_helper.php"; ?>
<div id="register-overlay" class="overlay"></div>

<div id="register-modal" class="modal">
    <button class="close-btn" id="close-register">&times;</button>

    <h2>Sign Up</h2>
    <p>Please fill in your details to create an account.</p>

    <form action="process_register.php" method="POST" class="register-form" id="register-form">
        <?php echo getCsrfTokenField(); ?>
        <label for="register-fname">First Name</label>
        <input type="text" id="register-fname" name="register-fname" required>

        <label for="register-lname">Last Name</label>
        <input type="text" id="register-lname" name="register-lname" required>

        <label for="register-email">Email</label>
        <input type="email" id="register-email" name="register-email" required>

        <label for="register-password">Password</label>
        <input type="password" id="register-password" name="register-password" required>

        <label for="confirm-register-password">Confirm Password</label>
        <input type="password" id="confirm-register-password" name="confirm-register-password" required>

        <!-- Error Message Container -->
        <div id="register-errors"></div>

        <button type="submit" class="register-submit">Sign Up</button>
    </form>
</div>

<script>
document.getElementById('register-form').addEventListener('submit', function(event) {
    event.preventDefault(); // Prevent default form submission

    const fname = document.getElementById('register-fname').value;
    const lname = document.getElementById('register-lname').value;
    const email = document.getElementById('register-email').value;
    const password = document.getElementById('register-password').value;
    const confirmPassword = document.getElementById('confirm-register-password').value;

    try {
        // Name validation
        if (!/^[a-zA-Z\s]{1,50}$/.test(fname)) {
            throw new Error('First name must contain only letters and spaces, max 50 characters');
        }
        if (!/^[a-zA-Z\s]{1,50}$/.test(lname)) {
            throw new Error('Last name must contain only letters and spaces, max 50 characters');
        }

        // Email validation
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            throw new Error('Invalid email format');
        }

        // Password validation
        if (password.length < 8) {
            throw new Error('Password must be at least 8 characters long');
        }
        if (!/[A-Z]/.test(password) || !/[a-z]/.test(password) || !/[0-9]/.test(password)) {
            throw new Error('Password must contain at least one uppercase letter, one lowercase letter, and one number');
        }

        // Password confirmation
        if (password !== confirmPassword) {
            throw new Error('Passwords do not match');
        }

        const formData = new FormData(this); // Get form data

        fetch('process_register.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.text())  // Convert to text first
        .then(text => {
            console.log("Raw response:", text); // Debugging output
            return JSON.parse(text); // Try parsing JSON
        })
        .then(data => {
            console.log("Parsed JSON:", data); // Check JSON structure
            const errorContainer = document.getElementById('register-errors');

            if (data.success) {
                // Display interim success message
                errorContainer.innerHTML = `<p class='success_msg'>Registration successful! Logging you in...</p>`;

                // Automatically log the user in with the same credentials
                const loginData = new FormData();
                loginData.append('login-email', email);
                loginData.append('login-password', password);

                fetch('login_process.php', {
                    method: 'POST',
                    body: loginData
                })
                .then(response => response.text())
                .then(text => JSON.parse(text))
                .then(loginResult => {
                    if (loginResult.success === true) {
                        if (loginResult.require_2fa) {
                            window.location.href = 'verify_2fa.php';
                        } else if (loginResult.require_2fa_setup) {
                            window.location.href = 'setup_2fa.php';
                        } else {
                            window.location.href = window.postLoginRedirect || 'index.php';
                        }
                    } else {
                        // Login failed — fall back to showing the login modal
                        document.getElementById('register-modal').style.display = 'none';
                        document.getElementById('register-overlay').style.display = 'none';
                        document.getElementById('login-modal').style.display = 'block';
                    }
                })
                .catch(() => {
                    // Network / parse error — fall back to login modal
                    document.getElementById('register-modal').style.display = 'none';
                    document.getElementById('register-overlay').style.display = 'none';
                    document.getElementById('login-modal').style.display = 'block';
                });
            } else {
                // Display error message
                errorContainer.innerHTML = `<p class='err_msg'>${data.message}</p>`;
            }
        })
        .catch(error => {
            console.error("Fetch error:", error);
            document.getElementById('register-errors').innerHTML = "<p class='err_msg'>An error occurred. Please try again.</p>";
        });
    } catch (error) {
        document.getElementById('register-errors').innerHTML =
            `<p class='err_msg'>${error.message}</p>`;
        return false;
    }
});

// Close Register Modal
document.getElementById('close-register').addEventListener('click', function() {
    document.getElementById('register-modal').style.display = 'none';
    document.getElementById('register-overlay').style.display = 'none'; // Hide the overlay
});

// Open Register Modal (Ensure it can be reopened)
document.querySelectorAll('.register-btn').forEach(function(btn) {
    btn.addEventListener('click', function(e) {
        e.preventDefault();
        document.getElementById('register-modal').style.display = 'block';
        document.getElementById('register-overlay').style.display = 'block';
        document.getElementById('register-errors').innerHTML = '';
    });
});
</script>
