<?php
session_start();
require_once "../config/database.php"; 

// Prevent page from being cached or accessed after logout
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$userId = $_SESSION['user_id'];
$userName = htmlspecialchars($_SESSION['user_name'] ?? 'Customer');

// --- 1. FETCH NOTIFICATION COUNT ---
$unreadCount = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$userId]);
    $unreadCount = $stmt->fetchColumn();
} catch (PDOException $e) {
    $unreadCount = 0;
}

// --- 2. FETCH NEXT UPCOMING APPOINTMENT ---
$nextAppt = null;
try {
    $stmt = $pdo->prepare("
        SELECT a.appointment_datetime, s.service_name, st.first_name, st.last_name, a.status
        FROM appointments a
        JOIN services s ON a.service_id = s.service_id
        LEFT JOIN staff st ON a.staff_id = st.staff_id
        WHERE a.user_id = ? 
        AND a.appointment_datetime >= NOW() 
        AND a.status IN ('pending', 'confirmed')
        ORDER BY a.appointment_datetime ASC 
        LIMIT 1
    ");
    $stmt->execute([$userId]);
    $nextAppt = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Fail silently
}

// --- 3. FETCH TOP 3 POPULAR SERVICES ---
$popularServices = [];
try {
    $stmt = $pdo->query("
        SELECT s.service_id, s.service_name, s.category, s.price, s.duration_minutes, s.image_path, COUNT(a.appointment_id) as booking_count
        FROM services s
        LEFT JOIN appointments a ON s.service_id = a.service_id AND a.status = 'completed'
        GROUP BY s.service_id
        ORDER BY booking_count DESC
        LIMIT 3
    ");
    $popularServices = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $popularServices = [];
}

// --- 4. FETCH NEW SERVICES (NEW SECTION) ---
$newServices = [];
try {
    // Orders by ID descending to get the most recently added ones
    $stmt = $pdo->query("
        SELECT * FROM services 
        ORDER BY service_id DESC 
        LIMIT 3
    ");
    $newServices = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $newServices = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/salonsystem/assets/css/customerpage.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <title>Customer Dashboard | Vika de Luxe</title>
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
            <div class="user-info">Hello, <?= $userName ?></div>
            <hr>
            <a href="/salonsystem/views/customerpage.php" class="active">Home</a>
            <a href="/salonsystem/views/users/customerservices.php">Services</a>
            <a href="/salonsystem/views/users/customerbookappointment.php">Book Appointment</a>
            <a href="/salonsystem/views/users/customermyappointments.php">My Appointments</a>
            <a href="/salonsystem/views/users/customerprofile.php">Profile</a>
            <a href="/salonsystem/views/users/customercontact.php">Contact</a>
            <a href="/salonsystem/views/users/customernotification.php">Notifications 
                <?php if($unreadCount > 0): ?>
                    <span style="background:red; color:white; padding:2px 6px; border-radius:50%; font-size:0.8rem; margin-left:5px;"><?= $unreadCount ?></span>
                <?php endif; ?>
            </a>
            <hr>
            <a href="../controllers/authController.php?a=logout" class="logout-link">Logout</a>
        </div>
    </div>

    <div class="home-page" id="main">
        <div class="dashboard-container">
            
            <div class="welcome-section">
                <h1>Hello, <?= $userName ?>! 👋</h1>
                <p>Welcome back to Vika de Luxe.</p>
            </div>

            <?php if ($unreadCount > 0): ?>
                <a href="/salonsystem/views/users/customernotification.php" class="notification-alert">
                    <div class="notif-icon">
                        <i class="fas fa-bell"></i>
                    </div>
                    <div class="notif-content">
                        <div class="notif-text">
                            You have <span class="notif-count"><?= $unreadCount ?></span> new notification<?= $unreadCount > 1 ? 's' : '' ?>.
                        </div>
                        <span class="notif-subtext">Click to view details</span>
                    </div>
                </a>
            <?php endif; ?>

            <?php if ($nextAppt): 
                $apptDateObj = new DateTime($nextAppt['appointment_datetime']);
                $nowObj = new DateTime();
                $interval = $nowObj->diff($apptDateObj);
                $days = $interval->days;
                $invert = $interval->invert; 

                if ($days == 0 && $invert == 0) {
                    $countdown = "Today";
                } elseif ($days == 1 && $invert == 0) {
                    $countdown = "Tomorrow";
                } else {
                    $countdown = "in " . $days . " days";
                }
            ?>
                <h3 style="margin-bottom:15px; color:#555; text-align:left;">Your Next Visit</h3>
                <div class="next-appt-card">
                    <div class="appt-details">
                        <h3><?= htmlspecialchars($nextAppt['service_name']) ?></h3>
                        <div class="appt-meta">
                            <i class="fas fa-user-circle"></i> with <?= htmlspecialchars($nextAppt['first_name'] . ' ' . $nextAppt['last_name']) ?>
                        </div>
                        <span class="appt-status status-<?= strtolower($nextAppt['status']) ?>">
                            <?= htmlspecialchars($nextAppt['status']) ?>
                        </span>
                    </div>
                    <div class="appt-time-box">
                        <span class="appt-day"><?= date('M d', strtotime($nextAppt['appointment_datetime'])) ?></span>
                        <span class="appt-hour"><?= date('h:i A', strtotime($nextAppt['appointment_datetime'])) ?></span>
                        <span class="appt-countdown"><?= $countdown ?></span>
                    </div>
                </div>
            <?php else: ?>
                <div style="background:white; padding:30px; border-radius:12px; text-align:center; box-shadow:0 5px 20px rgba(0,0,0,0.05); border:1px solid #ffe4e6; margin-bottom:30px;">
                    <h3 style="color:#ff4e97; margin-bottom:10px;">No Upcoming Appointments</h3>
                    <p style="color:#666; margin-bottom:20px;">Ready for a fresh look? Book your next session now.</p>
                    <a href="/salonsystem/views/users/customerbookappointment.php" style="background:linear-gradient(135deg, #ff4e97 0%, #ff8eb4 100%); color:white; padding:12px 25px; border-radius:25px; text-decoration:none; font-weight:bold; box-shadow: 0 4px 10px rgba(255, 78, 151, 0.3);">Book Appointment</a>
                </div>
            <?php endif; ?>

            <?php if (!empty($popularServices)): ?>
            <h3 style="margin-bottom:15px; color:#555; text-align:left;">Popular Treatments</h3>
            <div class="featured-grid">
                <?php foreach ($popularServices as $service): 
                    $imagePath = !empty($service['image_path']) ? $service['image_path'] : '/salonsystem/assets/img/image-1.jpg';
                ?>
                    <div class="featured-card">
                        <div class="featured-img-container">
                            <img src="<?= htmlspecialchars($imagePath) ?>" alt="<?= htmlspecialchars($service['service_name']) ?>" class="featured-img">
                            <div class="featured-price">₱<?= number_format($service['price'], 0) ?></div>
                        </div>
                        <div class="featured-content">
                            <h4><?= htmlspecialchars($service['service_name']) ?></h4>
                            <p><?= htmlspecialchars($service['category']) ?> • <?= $service['duration_minutes'] ?> mins</p>
                            <a href="/salonsystem/views/users/customerbookappointment.php?service_id=<?= $service['service_id'] ?>" class="book-btn-small">Book Now</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <?php if (!empty($newServices)): ?>
            <h3 style="margin-bottom:15px; margin-top:30px; color:#555; text-align:left;">New Services</h3>
            <div class="featured-grid">
                <?php foreach ($newServices as $service): 
                    $imagePath = !empty($service['image_path']) ? $service['image_path'] : '/salonsystem/assets/img/image-1.jpg';
                ?>
                    <div class="featured-card">
                        <div class="featured-img-container">
                            <img src="<?= htmlspecialchars($imagePath) ?>" alt="<?= htmlspecialchars($service['service_name']) ?>" class="featured-img">
                            <div class="featured-price">₱<?= number_format($service['price'], 0) ?></div>
                        </div>
                        <div class="featured-content">
                            <h4><?= htmlspecialchars($service['service_name']) ?></h4>
                            <p><?= htmlspecialchars($service['category']) ?> • <?= $service['duration_minutes'] ?> mins</p>
                            <a href="/salonsystem/views/users/customerbookappointment.php?service_id=<?= $service['service_id'] ?>" class="book-btn-small">Book Now</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            
        </div>
    </div>

    <script src="../assets/js/security.js"></script>
    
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