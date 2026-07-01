<div id="login-overlay" class="overlay"></div>

<div id="login-modal" class="modal">
    <button class="close-btn" id="close-login">&times;</button>

    <div id="login-container">
        <form id="login-form" class="login-form">
            <h2>Log in</h2>
            <p>Welcome back! Please enter your details.</p>
            <label for="login-email">Email</label>
            <input type="email" id="login-email" name="login-email" required maxlength="255">

            <label for="login-password">Password</label>
            <input type="password" id="login-password" name="login-password" required minlength="8" maxlength="128">

            <p><a href="#" id="forgot-password-link">Forgot Password?</a></p>
            <button type="submit" class="login-submit">Login</button>

            <div id="login-message"></div>
        </form>
    </div>

    <!-- Forgot Password Form -->
    <div id="forgot-password-container" style="display: none;">
        <h2>Forgot Password?</h2>
        <p>Please enter your email</p>
        <form id="forgot-password-form" class="login-form">
            <label for="forgot-email">Email</label>
            <input type="email" id="forgot-email" name="forgot-email" required maxlength="255">

            <button type="submit" class="forgot-submit">Reset Password</button>

            <p><a href="#" id="back-to-login">Back to Login</a></p>

            <div id="forgot-password-message"></div>
        </form>
    </div>

    <!-- Verification Form -->
    <div id="reset-2fa-container" style="display: none;">
        <h2>Verify Your Identity</h2>
        <p>Please enter the OTP sent to your Email. <br><br><a href="support.php" style="color:#007bff; text-decoration:none;">Lost access to your email? Contact Support</a></p>
        <form id="reset-2fa-form" class="login-form">
            <label for="reset-2fa-code">Email OTP Code</label>
            <input type="text" id="reset-2fa-code" name="code" required inputmode="numeric" pattern="[0-9]{6}" maxlength="6" title="Enter the 6-digit OTP code">

            <button type="submit" class="reset-submit">Verify Code</button>

            <div id="reset-2fa-message"></div>
        </form>
    </div>

    <!-- Password Reset Form -->
    <div id="reset-password-container" style="display: none;">
        <h2>Reset Password</h2>
        <p>Please enter your new password</p>
        <form id="reset-password-form" class="login-form">
            <input type="hidden" id="email" name="email" value="">

            <label for="new-password">New Password</label>
            <input type="password" id="new-password" name="new-password" required minlength="8" maxlength="128" title="At least 8 characters with uppercase, lowercase, and number">

            <label for="confirm-password">Confirm Password</label>
            <input type="password" id="confirm-password" name="confirm-password" required minlength="8" maxlength="128">

            <button type="submit" class="reset-submit">Reset Password</button>

            <div id="reset-password-message"></div>
        </form>
    </div>
</div>

<!-- Logout Confirmation Modal -->
<div id="logout-modal" class="modal">
    <button class="close-btn" id="close-logout-modal">&times;</button>
    <h2>Confirm Logout</h2>
    <p>Are you sure you want to logout?</p>
    <div class="modal-actions">
        <button class="cancel-btn" id="cancel-logout-btn">Cancel</button>
        <button class="create-btn" id="confirm-logout-btn">Logout</button>
    </div>
</div>
<div id="logout-overlay" class="overlay"></div>

<script>
    document.addEventListener("DOMContentLoaded", function () {
        const loginForm = document.getElementById("login-form");
        const forgotPasswordContainer = document.getElementById("forgot-password-container");
        const resetPasswordContainer = document.getElementById("reset-password-container");
        const forgotPasswordLink = document.getElementById("forgot-password-link");
        const backToLogin = document.getElementById("back-to-login");

        function showFormError(containerId, message) {
            const messageContainer = document.getElementById(containerId);
            messageContainer.innerHTML = `<p>${message}</p>`;
            messageContainer.style.color = 'red';
        }

        function isStrongPassword(password) {
            return password.length >= 8 && /[A-Z]/.test(password) && /[a-z]/.test(password) && /[0-9]/.test(password);
        }

        document.getElementById('login-form').addEventListener('submit', function (event) {
            event.preventDefault();

            const email = document.getElementById('login-email').value.trim();
            const password = document.getElementById('login-password').value;

            if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                showFormError('login-message', 'Please enter a valid email address.');
                return;
            }
            if (!password || password.length < 8) {
                showFormError('login-message', 'Password must be at least 8 characters long.');
                return;
            }

            const formData = new FormData(this);

            fetch('login_process.php', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        if (data.require_2fa) {
                            window.location.href = 'verify_2fa.php';
                        } else if (data.require_2fa_setup) {
                            window.location.href = 'setup_2fa.php';
                        } else {
                            // Redirect based on role
                            if (data.role === 'admin') {
                                window.location.href = 'dev.php';
                            } else {
                                window.location.href = window.postLoginRedirect || 'index.php';
                            }
                        }
                    } else {
                        // Display error message
                        const messageContainer = document.getElementById('login-message');
                        if (data.locked) {
                            // Account locked: offer an inline link to the reset flow.
                            messageContainer.innerHTML =
                                `<p>${data.message} <a href="#" id="locked-reset-link">Reset your password</a></p>`;
                            messageContainer.style.color = 'red';
                            const lockedLink = document.getElementById('locked-reset-link');
                            if (lockedLink) {
                                lockedLink.addEventListener('click', function (e) {
                                    e.preventDefault();
                                    loginForm.style.display = 'none';
                                    forgotPasswordContainer.style.display = 'block';
                                });
                            }
                        } else {
                            messageContainer.innerHTML = `<p>${data.message}</p>`;
                            messageContainer.style.color = 'red';
                        }
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    const messageContainer = document.getElementById('login-message');
                    messageContainer.innerHTML = '<p>An error occurred. Please try again later.</p>';
                    messageContainer.style.color = 'red';
                });
        });

        // Show Forgot Password Form and Hide Login Form
        forgotPasswordLink.addEventListener("click", function (event) {
            event.preventDefault();
            loginForm.style.display = "none";
            forgotPasswordContainer.style.display = "block";
        });

        // Show Login Form and Hide Forgot Password Form
        backToLogin.addEventListener("click", function (event) {
            event.preventDefault();
            forgotPasswordContainer.style.display = "none";
            loginForm.style.display = "";
        });

        // Handle Forgot Password Form Submission
        document.getElementById('forgot-password-form').addEventListener('submit', function (event) {
            event.preventDefault();

            const email = document.getElementById('forgot-email').value.trim();
            if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                showFormError('forgot-password-message', 'Please enter a valid email address.');
                return;
            }

            const formData = new FormData(this);

            fetch('forgotPassword_process.php', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    const messageContainer = document.getElementById('forgot-password-message');
                    messageContainer.innerHTML = `<p>${data.message}</p>`;

                    if (data.success) {
                        messageContainer.style.color = "green";

                        // Set the email in the hidden input field of the reset password form
                        document.getElementById('email').value = document.getElementById('forgot-email').value;

                        // Switch to Verification Form
                        forgotPasswordContainer.style.display = "none";
                        document.getElementById('reset-2fa-container').style.display = "block";
                    } else {
                        messageContainer.style.color = "red";
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('forgot-password-message').innerHTML = "<p>An error occurred.</p>";
                });
        });

        // Handle Reset 2FA Form Submission
        document.getElementById('reset-2fa-form').addEventListener('submit', function (event) {
            event.preventDefault();

            const otp = document.getElementById('reset-2fa-code').value.trim();
            if (!/^\d{6}$/.test(otp)) {
                showFormError('reset-2fa-message', 'OTP must be exactly 6 digits.');
                return;
            }

            const formData = new FormData(this);

            fetch('verify_reset_2fa.php', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    const messageContainer = document.getElementById('reset-2fa-message');
                    messageContainer.innerHTML = `<p>${data.message}</p>`;

                    if (data.success) {
                        messageContainer.style.color = "green";
                        
                        // Switch to Reset Password Form
                        document.getElementById('reset-2fa-container').style.display = "none";
                        resetPasswordContainer.style.display = "block";
                    } else {
                        messageContainer.style.color = "red";
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('reset-2fa-message').innerHTML = "<p>An error occurred.</p>";
                });
        });

        // Handle Reset Password Form Submission
        document.getElementById('reset-password-form').addEventListener('submit', function (event) {
            event.preventDefault();

            const newPassword = document.getElementById('new-password').value;
            const confirmPassword = document.getElementById('confirm-password').value;
            if (!isStrongPassword(newPassword)) {
                showFormError('reset-password-message', 'Password must be at least 8 characters and include uppercase, lowercase, and a number.');
                return;
            }
            if (newPassword !== confirmPassword) {
                showFormError('reset-password-message', 'Passwords do not match.');
                return;
            }

            const formData = new FormData(this);

            fetch('resetPassword_process.php', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    const messageContainer = document.getElementById('reset-password-message');
                    messageContainer.innerHTML = `<p>${data.message}</p>`;

                    if (data.success) {
                        messageContainer.style.color = "green";
                        messageContainer.textContent = "Password reset successful! Redirecting...";
                        setTimeout(() => {
                            window.location.href = 'password_reset_success.php';
                        }, 2000);
                    } else {
                        messageContainer.style.color = "red";
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('reset-password-message').innerHTML = "<p>An error occurred.</p>";
                });
        });
    });
</script>
