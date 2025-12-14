<?php
session_start();
require_once "../../config/database.php";

// Prevent caching headers
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

// Redirect if not staff
if (!isset($_SESSION['staff_id']) || $_SESSION['role'] !== 'staff') {
    header("Location: /salonsystem/views/login.php");
    exit;
}

$staff_id = $_SESSION['staff_id'];
$staffName = htmlspecialchars($_SESSION['staff_name']);

// (Unread count logic kept in case you need it later, but unused in sidebar now)
$unreadCount = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM staff_notifications WHERE staff_id = ? AND is_read = 0");
    $stmt->execute([$staff_id]);
    $unreadCount = $stmt->fetchColumn();
} catch (PDOException $e) {
    $unreadCount = 0;
}

// NEW: Count Pending Appointments for Red Dot
$pendingApptCount = 0;
try {
    $stmtPending = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE staff_id = ? AND status IN ('pending', 'cancellation_requested')");
    $stmtPending->execute([$staff_id]);
    $pendingApptCount = $stmtPending->fetchColumn();
} catch (PDOException $e) {
    $pendingApptCount = 0;
}

// ===== Handle status updates =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $appointment_id = $_POST['appointment_id'] ?? '';
    $action = $_POST['action'] ?? '';

    if ($appointment_id && $action) {
        try {
            if ($action === 'complete') {
                $stmt = $pdo->prepare("UPDATE appointments SET status='Completed' WHERE appointment_id = ? AND staff_id = ?");
                $stmt->execute([$appointment_id, $staff_id]);
            } elseif ($action === 'confirm') {
                $stmt = $pdo->prepare("UPDATE appointments SET status='Confirmed' WHERE appointment_id = ? AND staff_id = ?");
                $stmt->execute([$appointment_id, $staff_id]);
            } elseif ($action === 'cancel') {
                $stmt = $pdo->prepare("UPDATE appointments SET status='Canceled' WHERE appointment_id = ? AND staff_id = ?");
                $stmt->execute([$appointment_id, $staff_id]);
            }

            // Add a notification
            $msg = "Appointment ID $appointment_id updated: $action";
            $stmt = $pdo->prepare("INSERT INTO staff_notifications (staff_id, message) VALUES (?, ?)");
            $stmt->execute([$staff_id, $msg]);

        } catch (PDOException $e) {
            error_log("Appointment update error: " . $e->getMessage());
        }
    }
}

// ===== Fetch Today's Appointments =====
$today = date('Y-m-d');
$stmt = $pdo->prepare("
    SELECT a.appointment_id, a.user_id, u.first_name, u.last_name, s.service_name, a.status, a.appointment_datetime 
    FROM appointments a
    JOIN users u ON a.user_id = u.user_id
    JOIN services s ON a.service_id = s.service_id
    WHERE a.staff_id = ? AND DATE(a.appointment_datetime) = ? AND a.status IN ('Pending','Confirmed')
    ORDER BY a.appointment_datetime ASC
");
$stmt->execute([$staff_id, $today]);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ===== Quick Stats =====
$stmt = $pdo->prepare("
    SELECT 
        SUM(CASE WHEN status IN ('Pending','Confirmed') THEN 1 ELSE 0 END) AS total_active,
        SUM(CASE WHEN status='Completed' THEN 1 ELSE 0 END) AS completed,
        SUM(CASE WHEN status='Canceled' THEN 1 ELSE 0 END) AS canceled
    FROM appointments
    WHERE staff_id = ? AND DATE(appointment_datetime) = ?
");
$stmt->execute([$staff_id, $today]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// ===== Recent Notifications =====
$stmt = $pdo->prepare("SELECT * FROM staff_notifications WHERE staff_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->execute([$staff_id]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Staff Dashboard | Vika de Luxe</title>
<link rel="stylesheet" href="/salonsystem/assets/css/staffpage.css?v=<?php echo time(); ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<style>
    /* Styling for the Red Dot Counter */
    .notification-dot {
        background-color: #dc3545; /* Red */
        color: white;
        border-radius: 50%;
        padding: 4px 8px;
        font-size: 0.8rem;
        font-weight: bold;
        margin-left: auto; /* Pushes to right */
        min-width: 20px;
        text-align: center;
        line-height: 1;
        box-shadow: 0 2px 4px rgba(0,0,0,0.2);
    }
    
    /* Ensure Sidebar Links use Flexbox for positioning */
    .sidenav a {
        display: flex !important;
        justify-content: space-between;
        align-items: center;
    }
</style>
</head>
<body>

    <nav class="navbar">
        <div class="brand">
            <span class="menu-btn" onclick="openNav()">&#9776;</span>
            <img src="/salonsystem/assets/img/logo_salon-removebg-preview.png" alt="Logo" class="logo" style="height:48px; width:auto; margin-right:10px;">
            <h2 class="name" style="margin:0;">Staff Dashboard</h2>
        </div>
    </nav>

    <div id="mySidenav" class="sidenav">
        <a href="javascript:void(0)" class="closebtn" onclick="closeNav()">&times;</a>
        
        <div class="sidenav-content">
            <div class="user-info">Hello, <?= $staffName ?></div>
            <hr>
            <a href="/salonsystem/views/staff/staffpage.php" class="active">Dashboard</a>
            
            <a href="/salonsystem/views/staff/staffappointments.php">
                <span>Appointments</span>
                <?php if ($pendingApptCount > 0): ?>
                    <span class="notification-dot"><?= $pendingApptCount ?></span>
                <?php endif; ?>
            </a>
            
            <a href="/salonsystem/views/staff/staffcustomers.php">Customers</a>
            <a href="/salonsystem/views/staff/staffservices.php">Services</a>
            
            <hr>
            <a href="/salonsystem/controllers/authController.php?a=logout" class="logout-link">Logout</a>
        </div>
    </div>

    <section class="content">
        <div class="welcome-banner">
            <h1>Welcome back, <?= $staffName ?>!</h1>
            <p>Here’s what’s happening today.</p>
        </div>

        <div class="quick-stats">
            <div class="stat-card active-card">
                <div class="icon"><i class="fas fa-calendar-check"></i></div>
                <div class="stat-info">
                    <h3><?= $stats['total_active'] ?? 0 ?></h3>
                    <span>Upcoming</span>
                </div>
            </div>
            <div class="stat-card completed-card">
                <div class="icon"><i class="fas fa-check-circle"></i></div>
                <div class="stat-info">
                    <h3><?= $stats['completed'] ?? 0 ?></h3>
                    <span>Completed</span>
                </div>
            </div>
            <div class="stat-card canceled-card">
                <div class="icon"><i class="fas fa-times-circle"></i></div>
                <div class="stat-info">
                    <h3><?= $stats['canceled'] ?? 0 ?></h3>
                    <span>Canceled</span>
                </div>
            </div>
        </div>

        <div class="dashboard-grid">
            <div class="appointments-today card-container">
                <div class="card-header">
                    <h2>Today's Schedule</h2>
                    <span class="date-badge"><?= date("M d, Y") ?></span>
                </div>
                
                <?php if (!empty($appointments)): ?>
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Time</th>
                                <th>Customer</th>
                                <th>Service</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($appointments as $appt): ?>
                            <tr>
                                <td class="time-cell"><?= date('h:i A', strtotime($appt['appointment_datetime'])) ?></td>
                                <td class="customer-cell"><?= htmlspecialchars($appt['first_name'] . ' ' . $appt['last_name']) ?></td>
                                <td><?= htmlspecialchars($appt['service_name']) ?></td>
                                <td><span class="status-badge <?= strtolower($appt['status']) ?>"><?= htmlspecialchars($appt['status']) ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                    <div class="empty-state">
                        <p>No active appointments scheduled for today.</p>
                    </div>
                <?php endif; ?>
            </div>

            <div id="notifications" class="notifications card-container">
                <div class="card-header">
                    <h2>Recent Activity</h2>
                </div>
                <?php if (!empty($notifications)): ?>
                <ul class="notif-list">
                    <?php foreach ($notifications as $note): ?>
                        <li>
                            <div class="notif-icon">🔔</div>
                            <div class="notif-content">
                                <span class="message"><?= htmlspecialchars($note['message']) ?></span>
                                <span class="time"><?= date('M d, h:i A', strtotime($note['created_at'])) ?></span>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php else: ?>
                    <div class="empty-state">
                        <p>No recent notifications.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <script>
        function openNav() {
            var nav = document.getElementById("mySidenav");
            if (window.innerWidth <= 768) { nav.style.width = "100%"; } 
            else { nav.style.width = "280px"; }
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