<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/salonsystem/assets/css/signup.css?v=<?php echo time(); ?>">
    <title>Sign Up | Vika de Luxe</title>
</head>
<body>
    
    <nav class="navbar">
        <div class="brand">
            <img src="/salonsystem/assets/img/logo_salon-removebg-preview.png" alt="Logo" class="logo">
            <h1 class="name">Vika de Luxe</h1>
        </div>
        <div class="navbar-links">
            <a href="/salonsystem/views/index.php">Home</a>
        </div>
    </nav>

    <div class="signup-container">
        <form action="../controllers/userController.php?a=register" method="POST" class="signup-form">
            <h2>Sign Up</h2>

            <div class="form-group">
                <label for="first-name">First Name</label>
                <input type="text" id="first-name" name="first_name" placeholder="Enter First name" required>
            </div>

            <div class="form-group">
                <label for="last-name">Last Name</label>
                <input type="text" id="last-name" name="last_name" placeholder="Enter Last name" required>
            </div>

            <div class="form-group">
                <label for="phone">Phone</label>
                <input type="tel" id="phone" name="phone" pattern="[0-9]{10,15}" placeholder="Enter number" required>
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="email@gmail.com" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="*******" required>
            </div>

            <div class="form-group">
                <label for="rpassword">Repeat Password</label>
                <input type="password" id="rpassword" name="confirm_password" placeholder="*******" required>
            </div>

            <button type="submit" class="btn-signup">Sign Up</button>
            
            <p class="login-link">Already have an account? <a href="login.php">Login here</a></p>
        </form>
    </div>

</body>
</html>