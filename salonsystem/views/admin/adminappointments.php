<?php
session_start();
// --- PREVENT BROWSER CACHING ---
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

require_once "../../config/database.php";

// Only allow admins
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: /salonsystem/views/login.php");
    exit;
}

$adminEmail = $_SESSION['email'] ?? 'Admin';

// Fetch filter inputs
$filter_date = $_GET['date'] ?? '';
$filter_staff = $_GET['staff'] ?? '';
// CHANGED: Using 'customer_search' string instead of 'customer' ID
$filter_customer_search = $_GET['customer_search'] ?? '';

// Fetch all staff for dropdown
$staff_stmt = $pdo->query("SELECT staff_id, first_name, last_name FROM staff ORDER BY first_name");
$staff_list = $staff_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch appointments with optional filters
$query = "SELECT a.appointment_id, a.appointment_datetime, a.status,
                 s.first_name AS staff_first, s.last_name AS staff_last,
                 u.first_name AS customer_first, u.last_name AS customer_last,
                 srv.service_name
          FROM appointments a
          JOIN staff s ON a.staff_id = s.staff_id
          JOIN users u ON a.user_id = u.user_id
          JOIN services srv ON a.service_id = srv.service_id
          WHERE 1=1";

$params = [];

if ($filter_date) {
    $query .= " AND DATE(a.appointment_datetime) = :date";
    $params['date'] = $filter_date;
}

if ($filter_staff) {
    $query .= " AND a.staff_id = :staff";
    $params['staff'] = $filter_staff;
}

// NEW: Search Logic (Case-insensitive matching for First OR Last Name)
if ($filter_customer_search) {
    $query .= " AND (u.first_name LIKE :search OR u.last_name LIKE :search)";
    $params['search'] = "%" . $filter_customer_search . "%";
}

$query .= " ORDER BY a.appointment_datetime DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin - Appointments</title>
<link rel="stylesheet" href="/salonsystem/assets/css/adminappointments.css?v=<?php echo time(); ?>">
<style>
    /* Styling for the new search input to match existing form */
    .filter-form input[type="text"] {
        padding: 12px 16px;
        border: 2px solid #ffe4e6;
        border-radius: 8px;
        font-size: 1rem;
        background: white;
        transition: all 0.3s ease;
        color: #555;
        min-width: 180px;
        flex: 1; /* Allows it to grow/shrink nicely */
    }
    .filter-form input[type="text"]:focus {
        outline: none;
        border-color: #ff4e97;
        box-shadow: 0 0 0 3px rgba(255, 78, 151, 0.1);
    }
</style>
</head>
<body>

<div class="top-navbar">
    <div class="brand">
        <span class="menu-btn" onclick="openNav()">&#9776;</span>
        <h1>Admin Dashboard</h1>
    </div>
</div>

<div id="mySidenav" class="sidenav">
    <a href="javascript:void(0)" class="closebtn" onclick="closeNav()">&times;</a>
    <div class="sidenav-content">
        <div class="user-info">Admin: <?php echo htmlspecialchars($adminEmail); ?></div>
        <hr>
        <a href="/salonsystem/views/admin/adminpage.php">Dashboard</a>
        <a href="/salonsystem/views/admin/adminmanagestaff.php">Manage Staff</a>
        <a href="/salonsystem/views/admin/adminmanagecustomers.php">Manage Customers</a>
        <a href="/salonsystem/views/admin/adminmanageservices.php">Manage Services</a>
        <a href="/salonsystem/views/admin/adminappointments.php" class="active">Appointments</a>
        <a href="/salonsystem/views/admin/adminreports.php">Reports</a>
        <hr>
        <a href="/salonsystem/controllers/authController.php?a=logout" class="logout-link">Logout</a>
    </div>
</div>

<div class="container">
    <main class="main-content">
        <nav class="navbar">
            <h1>Manage Appointments</h1>
        </nav>

        <section class="filters">
            <form method="get" class="filter-form">
                <input type="date" name="date" value="<?= htmlspecialchars($filter_date); ?>" title="Filter by Date">
                
                <select name="staff" title="Filter by Staff">
                    <option value="">All Staff</option>
                    <?php foreach ($staff_list as $staff): ?>
                        <option value="<?= $staff['staff_id']; ?>" <?= ($filter_staff == $staff['staff_id']) ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($staff['first_name'] . ' ' . $staff['last_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <input type="text" name="customer_search" 
                       value="<?= htmlspecialchars($filter_customer_search); ?>" 
                       placeholder="Search Customer Name..." 
                       title="Search by First or Last Name">

                <button type="submit">Filter</button>
            </form>
        </section>

        <section class="appointments-section">
            <h2>Appointments</h2>
            <div class="table-responsive">
                <table class="appointments-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Datetime</th>
                            <th>Staff</th>
                            <th>Customer</th>
                            <th>Service</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($appointments): ?>
                        <?php foreach ($appointments as $index => $appt): ?>
                            <tr>
                                <td><?= $index + 1; ?></td>
                                <td><?= htmlspecialchars($appt['appointment_datetime']); ?></td>
                                <td><?= htmlspecialchars($appt['staff_first'] . ' ' . $appt['staff_last']); ?></td>
                                <td><?= htmlspecialchars($appt['customer_first'] . ' ' . $appt['customer_last']); ?></td>
                                <td><?= htmlspecialchars($appt['service_name']); ?></td>
                                <td>
                                    <?php 
                                        $status = ucfirst(htmlspecialchars($appt['status'])); 
                                        $statusClass = '';
                                        if($status == 'Pending') $statusClass = 'status-pending';
                                        elseif($status == 'Confirmed') $statusClass = 'status-confirmed';
                                        elseif($status == 'Completed') $statusClass = 'status-completed';
                                        elseif($status == 'Cancelled') $statusClass = 'status-cancelled';
                                    ?>
                                    <span class="<?= $statusClass ?>"><?= $status ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6" style="text-align:center;">No appointments found.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>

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