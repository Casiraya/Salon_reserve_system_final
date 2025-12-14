<?php
session_start();
require_once "../../config/database.php";

if (!isset($_SESSION['staff_id']) || $_SESSION['role'] !== 'staff') {
    header("Location: /salonsystem/views/login.php");
    exit;
}

$staff_id = $_SESSION['staff_id'];
$staffName = htmlspecialchars($_SESSION['staff_name']);
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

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
    $sql = "
        SELECT DISTINCT u.user_id, u.first_name, u.last_name, u.phone, u.email
        FROM appointments a
        JOIN users u ON a.user_id = u.user_id
        WHERE a.staff_id = :staff_id
    ";

    if (!empty($search)) {
        $sql .= " AND (u.first_name LIKE :search OR u.last_name LIKE :search)";
    }

    $sql .= " ORDER BY u.first_name, u.last_name";

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':staff_id', $staff_id);
    if (!empty($search)) {
        $stmt->bindValue(':search', "%$search%");
    }

    $stmt->execute();
    $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $customers = [];
    error_log("Staff customers fetch error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Staff Customers | Vika de Luxe</title>
<link rel="stylesheet" href="/salonsystem/assets/css/staffcustomers.css?v=<?php echo time(); ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<style>
    .search-container {
        margin-bottom: 20px;
        text-align: right;
    }
    .search-input {
        padding: 8px 12px;
        border: 1px solid #ddd;
        border-radius: 4px;
        font-size: 1rem;
        width: 250px;
    }
    .search-btn {
        padding: 8px 16px;
        background: #ff4e97;
        color: white;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-size: 1rem;
    }
    .search-btn:hover { background: #e04383; }
    .reset-btn {
        padding: 8px 16px;
        background: #ccc;
        color: #333;
        text-decoration: none;
        border-radius: 4px;
        font-size: 1rem;
        display: inline-block;
        margin-left: 5px;
    }
    .reset-btn:hover { background: #bbb; }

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
        
        <a href="/salonsystem/views/staff/staffcustomers.php" class="active">Customers</a>
        <a href="/salonsystem/views/staff/staffservices.php">Services</a>
        
        <hr>
        <a href="/salonsystem/controllers/authController.php?a=logout" class="logout-link">Logout</a>
    </div>
</div>

<div class="page-container">
    <h1>Customers who booked you, <?= $staffName ?></h1>

    <div class="search-container">
        <form method="GET" action="staffcustomers.php">
            <input type="text" name="search" class="search-input" placeholder="Search by name..." value="<?= htmlspecialchars($search) ?>">
            <button type="submit" class="search-btn">Search</button>
            <?php if (!empty($search)): ?>
                <a href="staffcustomers.php" class="reset-btn">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="card">
        <?php if (!empty($customers)): ?>
            <table>
                <thead>
                    <tr>
                        <th>First Name</th>
                        <th>Last Name</th>
                        <th>Phone</th>
                        <th>Email</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($customers as $c): ?>
                    <tr>
                        <td><?= htmlspecialchars($c['first_name']) ?></td>
                        <td><?= htmlspecialchars($c['last_name']) ?></td>
                        <td><?= htmlspecialchars($c['phone'] ?? '-') ?></td>
                        <td><?= htmlspecialchars($c['email']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No customers found matching your search.</p>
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