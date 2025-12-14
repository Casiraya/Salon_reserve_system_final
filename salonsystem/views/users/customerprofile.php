<?php
session_start();
require_once "../../config/database.php";

// Logout Logic
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_unset();
    session_destroy();
    header("Location: /salonsystem/views/login.php");
    exit;
}

// Security Check
if (!isset($_SESSION['user_id'])) {
    header("Location: /salonsystem/views/login.php");
    exit;
}

$userId = $_SESSION['user_id'];
$userName = htmlspecialchars($_SESSION['user_name'] ?? 'Customer');
$msg = '';
$msgType = '';

// Handle Profile Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim($_POST['first_name']);
    $lastName = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone_number']);
    $newPass = $_POST['new_password'];
    $confirmPass = $_POST['confirm_password'];
    
    // Password Logic
    $passwordSql = "";
    $params = [$firstName, $lastName, $email, $phone];

    if (!empty($newPass)) {
        if ($newPass === $confirmPass) {
            $passwordSql = ", password = ?";
            $params[] = password_hash($newPass, PASSWORD_DEFAULT);
        } else {
            $msg = "Passwords do not match!";
            $msgType = "error";
        }
    }
    
    // Only proceed if no error
    if (empty($msg)) {
        $params[] = $userId;
        try {
            $sql = "UPDATE users SET first_name = ?, last_name = ?, email = ?, phone_number = ? $passwordSql WHERE user_id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            
            $_SESSION['user_name'] = $firstName;
            $userName = htmlspecialchars($firstName);
            
            $msg = "Profile updated successfully!";
            $msgType = "success";
        } catch (PDOException $e) {
            $msg = "Error updating profile: " . $e->getMessage();
            $msgType = "error";
        }
    }
}

// Fetch User Data
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching profile.");
}

// Safe variables
$safePhone = $user['phone_number'] ?? $user['phone'] ?? '';
$safeEmail = $user['email'] ?? '';
$safeFirst = $user['first_name'] ?? '';
$safeLast  = $user['last_name'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="/salonsystem/assets/css/customerprofile.css?v=<?php echo time(); ?>">
<title>My Profile | Vika de Luxe</title>
</head>
<body>
    <nav class="navbar">
        <div class="brand">
            <span class="menu-btn" onclick="openNav()">&#9776;</span>
            <img src="/salonsystem/assets/img/logo_salon-removebg-preview.png" alt="Logo" class="logo">
            <h1 class="name">Vika de Luxe</h1>
        </div>
    </nav>

    <div id="mySidenav" class="sidenav">
        <a href="javascript:void(0)" class="closebtn" onclick="closeNav()">&times;</a>
        
        <div class="sidenav-content">
            <div class="user-info">Hello, <?php echo $userName; ?></div>
            <hr>
            <a href="/salonsystem/views/customerpage.php">Home</a>
            <a href="/salonsystem/views/users/customerservices.php">Services</a>
            <a href="/salonsystem/views/users/customerbookappointment.php">Book Appointment</a>
            <a href="/salonsystem/views/users/customermyappointments.php">My Appointments</a>
            <a href="/salonsystem/views/users/customerprofile.php" class="active">Profile</a>
            <a href="/salonsystem/views/users/customercontact.php">Contact</a>
            <a href="/salonsystem/views/users/customernotification.php">Notifications</a>
            <hr>
            <a href="?action=logout" class="logout-link">Logout</a>
        </div>
    </div>

    <div class="page-container">
        <h1>My Profile</h1>

        <?php if ($msg): ?>
            <p class="message <?php echo $msgType; ?>"><?php echo htmlspecialchars($msg); ?></p>
        <?php endif; ?>

        <div class="card">
            <form method="POST">
                <div class="form-group">
                    <label>First Name</label>
                    <input type="text" name="first_name" value="<?php echo htmlspecialchars($safeFirst); ?>" required>
                </div>

                <div class="form-group">
                    <label>Last Name</label>
                    <input type="text" name="last_name" value="<?php echo htmlspecialchars($safeLast); ?>" required>
                </div>

                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($safeEmail); ?>" required>
                </div>

                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" name="phone_number" value="<?php echo htmlspecialchars($safePhone); ?>" required>
                </div>

                <hr class="form-divider">
                
                <h3 class="section-title">Change Password <small>(Leave blank to keep current)</small></h3>

                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="new_password" placeholder="Enter new password">
                </div>

                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" placeholder="Confirm new password">
                </div>

                <button type="submit" class="save-btn">Save Changes</button>
            </form>
        </div>
    </div>

    <script>
        function openNav() {
            var nav = document.getElementById("mySidenav");
            if (window.innerWidth <= 768) {
                nav.style.width = "100%";
            } else {
                nav.style.width = "280px";
            }
            nav.classList.add("active");
        }

        function closeNav() {
            var nav = document.getElementById("mySidenav");
            nav.style.width = "0";
            nav.classList.remove("active");
        }
    </script>
</body>
</html>