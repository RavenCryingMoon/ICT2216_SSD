<div id="login-overlay" class="overlay"></div>

<div id="login-modal" class="modal">
  <button class="close-btn" id="close-login">&times;</button>

  <h2>Log in</h2>
  <p>Welcome back! Please enter your details.</p>

  <form action="login_process.php" method="POST" class="login-form">
    <label for="login-email">Email</label>
    <input type="email" id="login-email" name="email" required>

    <label for="login-password">Password</label>
    <input type="password" id="login-password" name="password" required>

    <button type="submit" class="login-submit">Login</button>
  </form>
</div>