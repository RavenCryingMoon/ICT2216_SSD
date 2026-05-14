<div id="register-overlay" class="overlay"></div>

<div id="register-modal" class="modal">
    <button class="close-btn" id="close-register">&times;</button>

    <h2>Sign Up</h2>
    <p>Please fill in your details to create an account.</p>

    <form action="process_register.php" method="POST" class="register-form" id="register-form">
        <label for="register-email">Email</label>
        <input type="email" id="register-email" name="register-email" required>

        <label for="register-password">Password</label>
        <input type="password" id="register-password" name="register-password" required>

        <label for="confirm-register-password">Confirm Password</label>
        <input type="password" id="confirm-register-password" name="confirm-register-password" required>

        <label for="register-role">
            <input type="radio" name="register-role" id="admin" value="admin"required> Admin
            <input type="radio" name="register-role" id="user" value="user" required> User
        </label>

        <button type="submit" class="register-submit">Sign Up</button>
    </form>

</div>