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

    <!-- Step 2: Email OTP verification (hidden until step 1 succeeds) -->
    <form class="register-form" id="register-verify-form" style="display:none;">
        <?php echo getCsrfTokenField(); ?>
        <p>We've sent a 6-digit verification code to your email. Enter it below to finish creating your account.</p>

        <label for="register-otp">Verification Code</label>
        <input type="text" id="register-otp" name="otp" inputmode="numeric" autocomplete="one-time-code"
               pattern="[0-9]*" maxlength="6" placeholder="000000" required>

        <div id="register-verify-message"></div>

        <button type="submit" class="register-submit">Verify &amp; Create Account</button>
    </form>
</div>

<script>
let pendingEmail = '';
let pendingPassword = '';

// Shared: auto-login using the just-registered credentials, mirroring the
// post-login redirect logic used elsewhere.
function autoLoginAfterRegister(email, password) {
    const loginData = new FormData();
    loginData.append('login-email', email);
    loginData.append('login-password', password);

    return fetch('login_process.php', { method: 'POST', body: loginData })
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
            document.getElementById('register-modal').style.display = 'none';
            document.getElementById('register-overlay').style.display = 'none';
            document.getElementById('login-modal').style.display = 'block';
        });
}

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
            const errorContainer = document.getElementById('register-errors');

            if (data.success) {
                // Step 1 succeeded: a verification code was emailed. Keep the
                // credentials so we can auto-login once the email is verified.
                pendingEmail = email;
                pendingPassword = password;

                document.getElementById('register-form').style.display = 'none';
                document.getElementById('register-verify-form').style.display = '';
                document.getElementById('register-verify-message').innerHTML =
                    `<p class='success_msg'>${data.message}</p>`;
                document.getElementById('register-otp').focus();
            } else {
                // Validation errors (do not reveal account existence)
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

// Step 2: verify the email OTP, then auto-login on success.
document.getElementById('register-verify-form').addEventListener('submit', function(event) {
    event.preventDefault();

    const messageContainer = document.getElementById('register-verify-message');
    const formData = new FormData(this);

    fetch('verify_register_otp.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(text => JSON.parse(text))
    .then(data => {
        if (data.success) {
            messageContainer.innerHTML =
                `<p class='success_msg'>${data.message} Logging you in...</p>`;
            autoLoginAfterRegister(pendingEmail, pendingPassword);
        } else {
            messageContainer.innerHTML = `<p class='err_msg'>${data.message}</p>`;
        }
    })
    .catch(error => {
        console.error("Verify error:", error);
        messageContainer.innerHTML = "<p class='err_msg'>An error occurred. Please try again.</p>";
    });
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

        // Reset to step 1 (sign-up form) in case a previous attempt was mid-verification.
        document.getElementById('register-form').style.display = '';
        document.getElementById('register-verify-form').style.display = 'none';
        document.getElementById('register-verify-message').innerHTML = '';
    });
});
</script>
