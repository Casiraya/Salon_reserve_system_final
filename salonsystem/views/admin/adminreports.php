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

// Fetch filter for sales report
$sales_filter = $_GET['sales_filter'] ?? 'daily';

// Fetch sales report logic
$sales_query = "";
switch ($sales_filter) {
    case 'weekly':
        $sales_query = "SELECT YEAR(appointment_datetime) as year, WEEK(appointment_datetime) as week, COUNT(*) AS total_appointments, SUM(srv.price) AS total_sales
                        FROM appointments a
                        JOIN services srv ON a.service_id = srv.service_id
                        WHERE a.status = 'Completed'
                        GROUP BY year, week
                        ORDER BY year DESC, week DESC";
        break;
    case 'monthly':
        $sales_query = "SELECT YEAR(appointment_datetime) as year, MONTH(appointment_datetime) as month, COUNT(*) AS total_appointments, SUM(srv.price) AS total_sales
                        FROM appointments a
                        JOIN services srv ON a.service_id = srv.service_id
                        WHERE a.status = 'Completed'
                        GROUP BY year, month
                        ORDER BY year DESC, month DESC";
        break;
    case 'yearly': 
        $sales_query = "SELECT YEAR(appointment_datetime) as year, COUNT(*) AS total_appointments, SUM(srv.price) AS total_sales
                        FROM appointments a
                        JOIN services srv ON a.service_id = srv.service_id
                        WHERE a.status = 'Completed'
                        GROUP BY year
                        ORDER BY year DESC";
        break;
    default: // daily
        $sales_query = "SELECT DATE(appointment_datetime) AS day, COUNT(*) AS total_appointments, SUM(srv.price) AS total_sales
                        FROM appointments a
                        JOIN services srv ON a.service_id = srv.service_id
                        WHERE a.status = 'Completed'
                        GROUP BY day
                        ORDER BY day DESC";
}

$sales_stmt = $pdo->query($sales_query);
$sales_data = $sales_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch service popularity
$service_query = "SELECT srv.service_name, COUNT(*) AS bookings
                  FROM appointments a
                  JOIN services srv ON a.service_id = srv.service_id
                  WHERE a.status = 'Completed'
                  GROUP BY srv.service_name
                  ORDER BY bookings DESC";
$service_stmt = $pdo->query($service_query);
$service_data = $service_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch staff performance
$staff_query = "SELECT s.first_name, s.last_name, COUNT(*) AS completed_appointments
                FROM appointments a
                JOIN staff s ON a.staff_id = s.staff_id
                WHERE a.status = 'Completed'
                GROUP BY s.staff_id
                ORDER BY completed_appointments DESC";
$staff_stmt = $pdo->query($staff_query);
$staff_data = $staff_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Reports</title>
    <link rel="stylesheet" href="/salonsystem/assets/css/adminreports.css?v=<?php echo time(); ?>">
    <script src="/salonsystem/assets/js/adminreport.js" defer></script>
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
        <a href="/salonsystem/views/admin/adminappointments.php">Appointments</a>
        <a href="/salonsystem/views/admin/adminreports.php" class="active">Reports</a>
        <hr>
        <a href="/salonsystem/controllers/authController.php?a=logout" class="logout-link">Logout</a>
    </div>
</div>

<div class="container">
    <main class="main-content">
        <nav class="navbar">
            <h1>Business Reports</h1>
        </nav>

        <section class="report-section" id="sales-report-section">
            <div class="section-header" style="display: flex; justify-content: space-between; align-items: center;">
                <h2>Sales Report</h2>
                <button class="print-btn btn-small" onclick="printSection('sales-report-section')">🖨️ Print Sales</button>
            </div>

            <form method="get" class="filter-form no-print">
                <label>View by: 
                    <select name="sales_filter" onchange="this.form.submit()">
                        <option value="daily" <?= ($sales_filter == 'daily') ? 'selected' : ''; ?>>Daily</option>
                        <option value="weekly" <?= ($sales_filter == 'weekly') ? 'selected' : ''; ?>>Weekly</option>
                        <option value="monthly" <?= ($sales_filter == 'monthly') ? 'selected' : ''; ?>>Monthly</option>
                        <option value="yearly" <?= ($sales_filter == 'yearly') ? 'selected' : ''; ?>>Yearly</option>
                    </select>
                </label>
            </form>

            <div class="table-responsive">
                <table class="report-table">
                    <thead>
                        <tr>
                            <?php if ($sales_filter == 'daily'): ?>
                                <th>Date</th>
                            <?php elseif ($sales_filter == 'weekly'): ?>
                                <th>Year</th><th>Week</th>
                            <?php elseif ($sales_filter == 'monthly'): ?>
                                <th>Year</th><th>Month</th>
                            <?php else: ?>
                                <th>Year</th>
                            <?php endif; ?>
                            <th>Total Appointments</th>
                            <th>Total Sales</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($sales_data): ?>
                            <?php foreach ($sales_data as $row): ?>
                                <tr>
                                    <?php if ($sales_filter == 'daily'): ?>
                                        <td><?= htmlspecialchars($row['day']); ?></td>
                                    <?php elseif ($sales_filter == 'weekly'): ?>
                                        <td><?= $row['year']; ?></td><td><?= $row['week']; ?></td>
                                    <?php elseif ($sales_filter == 'monthly'): ?>
                                        <td><?= $row['year']; ?></td><td><?= $row['month']; ?></td>
                                    <?php else: ?>
                                        <td><?= $row['year']; ?></td>
                                    <?php endif; ?>
                                    <td><?= $row['total_appointments']; ?></td>
                                    <td>₱<?= number_format($row['total_sales'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="4">No sales data available.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            </section>

        <section class="report-section" id="service-popularity-section">
            <div class="section-header" style="display: flex; justify-content: space-between; align-items: center;">
                <h2>Service Popularity</h2>
                <button class="print-btn btn-small" onclick="printSection('service-popularity-section')">🖨️ Print Services</button>
            </div>

            <div class="table-responsive">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Service Name</th>
                            <th>Number of Bookings</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($service_data): ?>
                            <?php foreach ($service_data as $row): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['service_name']); ?></td>
                                    <td><?= $row['bookings']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="2">No data available.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            </section>

        <section class="report-section" id="staff-performance-section">
            <div class="section-header" style="display: flex; justify-content: space-between; align-items: center;">
                <h2>Staff Performance</h2>
                <button class="print-btn btn-small" onclick="printSection('staff-performance-section')">🖨️ Print Staff</button>
            </div>

            <div class="table-responsive">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Staff Name</th>
                            <th>Completed Appointments</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($staff_data): ?>
                            <?php foreach ($staff_data as $row): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></td>
                                    <td><?= $row['completed_appointments']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="2">No data available.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            </section>

        <div style="text-align: center; margin-top: 40px; margin-bottom: 20px;">
            <button class="print-btn" onclick="window.print()">🖨️ Print All Reports</button>
        </div>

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