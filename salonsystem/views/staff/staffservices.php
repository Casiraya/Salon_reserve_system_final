<?php
session_start();
require_once "../../config/database.php";

if (!isset($_SESSION['staff_id']) || $_SESSION['role'] !== 'staff') {
    header("Location: /salonsystem/views/login.php");
    exit;
}

$staff_id = $_SESSION['staff_id'];
$staffName = htmlspecialchars($_SESSION['staff_name']);

// --- NEW: Count Pending Appointments for Red Dot ---
$pendingApptCount = 0;
try {
    $stmtPending = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE staff_id = ? AND status IN ('pending', 'cancellation_requested')");
    $stmtPending->execute([$staff_id]);
    $pendingApptCount = $stmtPending->fetchColumn();
} catch (PDOException $e) {
    $pendingApptCount = 0;
}

try {
    $stmt = $pdo->prepare("
        SELECT service_id, service_name, category, duration_minutes, price
        FROM services
        ORDER BY category, service_name
    ");
    $stmt->execute();
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $services = [];
    error_log("Error fetching services: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Staff Services | Vika de Luxe</title>
<link rel="stylesheet" href="/salonsystem/assets/css/staffservices.css?v=<?php echo time(); ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<style>
    /* --- ADDED FOR RED DOT NOTIFICATION --- */
    .notification-dot {
        background-color: #dc3545; /* Red */
        color: white;
        border-radius: 50%;
        padding: 4px 8px;
        font-size: 0.8rem;
        font-weight: bold;
        margin-left: auto; /* Pushes to the right */
        min-width: 20px;
        text-align: center;
        line-height: 1;
        box-shadow: 0 2px 4px rgba(0,0,0,0.2);
    }

    /* Ensure Sidebar Links use Flexbox */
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
        <img src="/salonsystem/assets/img/logo_salon-removebg-preview.png" alt="Logo" class="logo">
        <h2 class="name">Staff Dashboard</h2>
    </div>
</nav>

<div id="mySidenav" class="sidenav">
    <a href="javascript:void(0)" class="closebtn" onclick="closeNav()">&times;</a>
    
    <div class="sidenav-content">
        <div class="user-info">Hello, <?= $staffName ?></div>
        <hr>
        <a href="/salonsystem/views/staff/staffpage.php">Dashboard</a>
        
        <a href="/salonsystem/views/staff/staffappointments.php">
            <span>Appointments</span>
            <?php if ($pendingApptCount > 0): ?>
                <span class="notification-dot"><?= $pendingApptCount ?></span>
            <?php endif; ?>
        </a>
        
        <a href="/salonsystem/views/staff/staffcustomers.php">Customers</a>
        <a href="/salonsystem/views/staff/staffservices.php" class="active">Services</a>
        
        <hr>
        <a href="/salonsystem/controllers/authController.php?a=logout" class="logout-link">Logout</a>
    </div>
</div>

<div class="page-container">
    <h1>Available Salon Services</h1>

    <?php if (!empty($services)): ?>
        <table>
            <thead>
                <tr>
                    <th>Service Name</th>
                    <th>Category</th>
                    <th>Duration (mins)</th>
                    <th>Price (₱)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($services as $s): ?>
                <tr>
                    <td><?= htmlspecialchars($s['service_name']) ?></td>
                    <td><?= htmlspecialchars($s['category'] ?? 'General') ?></td>
                    <td><?= htmlspecialchars($s['duration_minutes']) ?></td>
                    <td>₱<?= number_format($s['price'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No services available at the moment.</p>
    <?php endif; ?>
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