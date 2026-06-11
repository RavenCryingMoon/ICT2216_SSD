<?php
require_once 'session_manager.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PRISM - Password Reset Successful</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .success-container {
            max-width: 600px;
            margin: 100px auto;
            text-align: center;
            padding: 40px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .success-container h1 {
            color: #28a745;
            margin-bottom: 20px;
        }
        .success-container p {
            font-size: 1.1em;
            margin-bottom: 30px;
            color: #333;
        }
        .success-container .btn {
            display: inline-block;
            background-color: #007bff;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 4px;
        }
        .success-container .btn:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>
    <?php include 'inc/nav.php'; ?>
    <div class="success-container">
        <h1>Password Reset Successful!</h1>
        <p>Your password has been successfully reset. For security reasons, you have not been automatically logged in.</p>
        <p>Please log in with your new password to continue.</p>
        <a href="index.php" class="btn">Go to Login</a>
    </div>
</body>
</html>
