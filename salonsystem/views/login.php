<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header("Location: customerpage.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Vika de Luxe</title>
    <link href="https://fonts.googleapis.com/css?family=Quicksand:400,600,700&display=swap" rel="stylesheet">
    
    <!-- UPDATED LINE: Added ?v=... to force image load -->
    <link rel="stylesheet" href="/salonsystem/assets/css/login.css?v=<?php echo time(); ?>">
    
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar">
        <div class="brand">
            <img src="/salonsystem/assets/img/logo_salon-removebg-preview.png" alt="Logo" class="logo">
            <h1 class="name">Vika de Luxe</h1>
        </div>
        <div class="navbar-links">
            <a href="/salonsystem/views/index.php">Home</a>
        </div>
    </nav>

    <!-- Centered Login Container -->
    <div class="login-container">
        <form action="../controllers/authController.php?a=login" method="POST">
            <h2>Welcome Back</h2>
            
            <div class="input-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="Enter your email" required>
            </div>

            <div class="input-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Enter your password" required>
            </div>

            <button type="submit">Login</button>
            
            <p class="signup-link">Don't have an account? <a href="signup.php">Sign up here</a></p>
        </form>
    </div>

</body>
</html>