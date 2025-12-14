<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Email | Vika de Luxe</title>
    <link rel="stylesheet" href="/salonsystem/assets/css/login.css">
    <style>
        .timer { font-size: 0.9rem; color: #666; margin-top: 10px; text-align: center; }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="brand">
            <h1 class="name">Vika de Luxe</h1>
        </div>
    </nav>

    <div class="login-container">
        <form action="../controllers/userController.php?a=verify_otp" method="POST">
            <h2>Verify Email</h2>
            <p style="text-align:center; margin-bottom:20px;">
                We sent a 6-digit code to 
                <strong><?= htmlspecialchars($_SESSION['temp_email'] ?? 'your email') ?></strong>.
            </p>

            <div class="input-group">
                <label for="otp">Enter Verification Code</label>
                <input type="text" id="otp" name="otp" placeholder="123456" maxlength="6" required 
                       style="text-align:center; letter-spacing: 5px; font-size: 1.2rem;">
            </div>

            <button type="submit">Verify & Create Account</button>
            
            <div class="timer">Code expires in 5 minutes.</div>
            <p class="signup-link"><a href="signup.php">Start Over</a></p>
        </form>
    </div>
</body>
</html>