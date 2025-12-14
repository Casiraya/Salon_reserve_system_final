<?php
session_start();
require_once "../../config/database.php";

// Logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_unset(); session_destroy(); header("Location: /salonsystem/views/login.php"); exit;
}
// Security
if (!isset($_SESSION['user_id'])) { header("Location: /salonsystem/views/login.php"); exit; }

$userId = $_SESSION['user_id'];
$userName = htmlspecialchars($_SESSION['user_name'] ?? 'Customer');
$msg = '';
$msgType = '';

// --- 1. NOTIFICATION COUNT (RED DOT) ---
$unreadCount = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$userId]);
    $unreadCount = $stmt->fetchColumn();
} catch (PDOException $e) { $unreadCount = 0; }

// --- 2. HANDLE FORM (NO SUBJECT) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $message = trim($_POST['message']);
    
    if (!empty($message)) {
        // Here you would typically insert the message into a 'messages' table or send an email
        $msg = "Message sent successfully!";
        $msgType = "success";
    } else {
        $msg = "Please enter a message.";
        $msgType = "error";
    }
}

// Fetch User Data
try {
    $stmt = $pdo->prepare("SELECT first_name, last_name, email FROM users WHERE user_id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) { $user = []; }

$fName = $user['first_name'] ?? '';
$lName = $user['last_name'] ?? '';
$email = $user['email'] ?? '';

// --- 3. FETCH STAFF LIST ---
$staffList = [];
try {
    // We still fetch email in query just in case, but won't display it below
    $stmtStaff = $pdo->prepare("
        SELECT s.first_name, s.last_name, s.email, s.phone, sp.specialization_name 
        FROM staff s 
        LEFT JOIN specializations sp ON s.specialization_id = sp.specialization_id
        WHERE s.status = 'active'
        ORDER BY s.first_name ASC
    ");
    $stmtStaff->execute();
    $staffList = $stmtStaff->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $staffList = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="/salonsystem/assets/css/customercontact.css?v=<?php echo time(); ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<title>Contact Us | Vika de Luxe</title>
<style>
    /* --- NEW CARD STYLES (Matches Services Page) --- */
    .grid-container {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 20px;
        margin-top: 20px;
    }

    .staff-card {
        background: white;
        border-radius: 12px;
        padding: 20px;
        border: 1px solid #ffe4e6;
        box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        display: flex;
        flex-direction: column;
    }

    .staff-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 20px rgba(255, 78, 151, 0.15);
        border-color: #ffb6d5;
    }

    .staff-header {
        display: flex;
        align-items: center;
        margin-bottom: 15px;
        border-bottom: 1px solid #f0f0f0;
        padding-bottom: 10px;
        gap: 15px;
    }

    .staff-avatar {
        width: 50px; height: 50px;
        background: #fff0f5;
        color: #ff4e97;
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.5rem;
    }

    .staff-info h3 {
        margin: 0; font-size: 1.1rem; color: #333; font-weight: 700;
    }

    .staff-role {
        font-size: 0.9rem; color: #777; margin-top: 2px;
    }

    .staff-body p {
        margin: 8px 0; font-size: 0.95rem; color: #555;
        display: flex; align-items: center; gap: 10px;
        word-break: break-all;
    }

    .staff-body i { width: 20px; text-align: center; color: #ff4e97; }

    .no-items {
        text-align: center; padding: 20px; background: white; 
        border-radius: 10px; color: #777; border: 1px solid #eee;
    }
</style>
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
            <a href="/salonsystem/views/users/customerprofile.php">Profile</a>
            
            <a href="/salonsystem/views/users/customercontact.php" class="active">Contact</a>
            
            <a href="/salonsystem/views/users/customernotification.php">
                Notifications 
                <?php if ($unreadCount > 0): ?>
                    <span style="background:red; color:white; padding:2px 6px; border-radius:50%; font-size:0.8rem; margin-left:5px; font-weight:bold; vertical-align: middle;"><?php echo $unreadCount; ?></span>
                <?php endif; ?>
            </a>
            
            <hr>
            <a href="?action=logout" class="logout-link">Logout</a>
        </div>
    </div>

    <div class="page-container">
        <h1>Contact Us</h1>

        <?php if ($msg): ?>
            <p class="message <?php echo $msgType; ?>"><?php echo htmlspecialchars($msg); ?></p>
        <?php endif; ?>

        <div class="card">
            <form method="POST">
                <div class="form-group">
                    <label>First Name:</label>
                    <input type="text" value="<?php echo htmlspecialchars($fName); ?>" readonly>
                </div>

                <div class="form-group">
                    <label>Last Name:</label>
                    <input type="text" value="<?php echo htmlspecialchars($lName); ?>" readonly>
                </div>

                <div class="form-group">
                    <label>Email:</label>
                    <input type="email" value="<?php echo htmlspecialchars($email); ?>" readonly>
                </div>

                <div class="form-group">
                    <label>Message:</label>
                    <textarea name="message" rows="5" required></textarea>
                </div>

                <button type="submit" class="send-btn">Send Message</button>
            </form>
        </div>

        <div class="staff-section">
            <h2>Our Staff</h2>
            
            <?php if (!empty($staffList)): ?>
                <div class="grid-container">
                    <?php foreach ($staffList as $staff): ?>
                        <div class="staff-card">
                            <div class="staff-header">
                                <div class="staff-avatar">
                                    <i class="fas fa-user"></i>
                                </div>
                                <div class="staff-info">
                                    <h3><?php echo htmlspecialchars($staff['first_name'] . ' ' . $staff['last_name']); ?></h3>
                                    <div class="staff-role">
                                        <?php echo htmlspecialchars($staff['specialization_name'] ?? 'Staff Member'); ?>
                                    </div>
                                </div>
                            </div>

                            <div class="staff-body">
                                <p><i class="fas fa-phone-alt"></i> <?php echo htmlspecialchars($staff['phone'] ?? 'N/A'); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="no-items">
                    <p style="color: #666; font-style: italic;">No staff information available at the moment.</p>
                </div>
            <?php endif; ?>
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