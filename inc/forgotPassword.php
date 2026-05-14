<div id="login-overlay" class="overlay"></div>

<div id="login-modal" class="modal">
  <button class="close-btn" id="close-login">&times;</button>

  <h2>Reset Password</h2>
  <p>Please enter your email</p>

  <form id="forgotPassword-form" class="login-form">
    <label for="forgotPassword-email">Email</label>
    <input type="email" id="forgotPassword-email" name="forgotPassword-email" required>

    <button type="submit" class="forgotPassword-submit">Change Password</button>

    <!-- Message container (Displays JSON response) -->
    <div id="login-message"></div>
  </form>
</div>

<script>
document.getElementById('forgotPassword-form').addEventListener('submit', function(event) {
    event.preventDefault();
    
    const messageContainer = document.getElementById('login-message');
    const email = document.getElementById('forgotPassword-email').value;
    
    try {
        // Client-side email validation
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email)) {
            throw new Error('Please enter a valid email address');
        }

        const formData = new FormData(this);
        formData.append('forgot-email', email);

        fetch('../resetPassword_process.php', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            messageContainer.innerHTML = `<p>${data.message}</p>`;
            messageContainer.style.color = data.success ? "green" : "red";
            
            if (data.success) {
                this.reset();
                setTimeout(() => {
                    document.getElementById('login-modal').style.display = 'none';
                }, 2000);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            messageContainer.innerHTML = "<p>An error occurred. Please try again later.</p>";
            messageContainer.style.color = "red";
        });

    } catch (error) {
        messageContainer.innerHTML = `<p>${error.message}</p>`;
        messageContainer.style.color = "red";
    }
});
</script>
