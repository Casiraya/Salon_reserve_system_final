<?php
session_start();
require_once "../../config/database.php";

// Only allow admins
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: /salonsystem/views/login.php");
    exit;
}

$adminEmail = $_SESSION['email'] ?? 'Admin';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard</title>
<link rel="stylesheet" href="/salonsystem/assets/css/adminpage.css?v=<?php echo time(); ?>">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
    /* Styling for toggle buttons */
    .sales-toggle {
        padding: 8px 16px;
        margin: 0 5px;
        cursor: pointer;
        border: 1px solid #ff4e97;
        background: white;
        color: #ff4e97;
        border-radius: 20px;
        transition: 0.3s;
    }
    .sales-toggle.active {
        background: #ff4e97;
        color: white;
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
        <a href="/salonsystem/views/admin/adminpage.php" class="active">Dashboard</a>
        <a href="/salonsystem/views/admin/adminmanagestaff.php">Manage Staff</a>
        <a href="/salonsystem/views/admin/adminmanagecustomers.php">Manage Customers</a>
        <a href="/salonsystem/views/admin/adminmanageservices.php">Manage Services</a>
        <a href="/salonsystem/views/admin/adminappointments.php">Appointments</a>
        <a href="/salonsystem/views/admin/adminreports.php">Reports</a>
        <hr>
        <a href="/salonsystem/controllers/authController.php?a=logout" class="logout-link">Logout</a>
    </div>
</div>

<div class="container">
    <div class="dashboard-content">
        <div class="header-flex" style="display:flex; justify-content:space-between; align-items:center;">
            <h2>Overview</h2>
            <span id="live-indicator" style="color:#28a745; font-weight:bold; font-size:0.9rem;">● Live Updates Active</span>
        </div>

        <div class="stat-cards">
            <div class="card"><h3>Total Staff</h3><p id="kpi-staff">Loading...</p></div>
            <div class="card"><h3>Active Staff</h3><p id="kpi-active-staff">Loading...</p></div>
            <div class="card"><h3>Total Customers</h3><p id="kpi-customers">Loading...</p></div>
            <div class="card"><h3>Total Appointments</h3><p id="kpi-appointments">Loading...</p></div>
            <div class="card"><h3>Total Revenue</h3><p id="kpi-revenue">Loading...</p></div>
        </div>

        <div class="chart-section">
            <h2>Revenue Analytics (Last 7 Days)</h2>
            <canvas id="revenueChart"></canvas>
        </div>

        <div class="chart-section">
            <h2>Top Services</h2>
            <canvas id="serviceChart"></canvas>
        </div>

        <div class="chart-section">
            <h2>Staff Performance</h2>
            <canvas id="staffChart"></canvas>
        </div>

        <div class="chart-section">
            <h2>Sales Report</h2>
            <div style="text-align:center; margin-bottom:15px;">
                <button class="sales-toggle active" data-period="daily">Daily</button>
                <button class="sales-toggle" data-period="monthly">Monthly</button>
                <button class="sales-toggle" data-period="yearly">Yearly</button>
            </div>
            <canvas id="salesChart"></canvas>
        </div>

        <div class="upcoming-appointments">
            <h2>Upcoming Appointments</h2>
            <div class="table-card" id="upcoming-container">
                <p>Loading appointments...</p>
            </div>
        </div>
    </div>
</div>

<script>
    // --- SIDEBAR FUNCTIONS ---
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

    // --- DASHBOARD CHARTS & REAL-TIME LOGIC ---
    document.addEventListener("DOMContentLoaded", function() {
        
        // 1. Initialize Charts
        const ctxRev = document.getElementById('revenueChart').getContext('2d');
        let revenueChart = new Chart(ctxRev, {
            type: 'line',
            data: { labels: [], datasets: [{ label: 'Revenue (₱)', data: [], borderColor: '#ff4e97', backgroundColor: 'rgba(255, 78, 151, 0.2)', fill: true }] },
            options: { responsive: true }
        });

        const ctxServ = document.getElementById('serviceChart').getContext('2d');
        let serviceChart = new Chart(ctxServ, {
            type: 'bar',
            data: { labels: [], datasets: [{ label: 'Bookings', data: [], backgroundColor: '#36a2eb' }] },
            options: { responsive: true, indexAxis: 'y' }
        });

        const ctxStaff = document.getElementById('staffChart').getContext('2d');
        let staffChart = new Chart(ctxStaff, {
            type: 'bar',
            data: { labels: [], datasets: [{ label: 'Completed Appts', data: [], backgroundColor: '#ffce56' }] },
            options: { responsive: true }
        });

        const ctxSales = document.getElementById('salesChart').getContext('2d');
        let salesChart = new Chart(ctxSales, {
            type: 'line',
            data: { labels: [], datasets: [{ label: 'Sales Amount (₱)', data: [], borderColor: '#4bc0c0', fill: false }] },
            options: { responsive: true }
        });

        // 2. Sales Toggles Logic
        let currentSalesPeriod = 'daily'; 
        const toggles = document.querySelectorAll('.sales-toggle');
        toggles.forEach(btn => {
            btn.addEventListener('click', function() {
                toggles.forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                currentSalesPeriod = this.dataset.period;
                updateDashboard();
            });
        });

        // 3. Fetch Data Function
        function updateDashboard() {
            fetch('get_dashboard_data.php?period=' + currentSalesPeriod)
            .then(response => response.json())
            .then(data => {
                if(data.error) { console.error(data.error); return; }

                // KPI
                document.getElementById('kpi-staff').innerText = data.staffCount;
                document.getElementById('kpi-active-staff').innerText = data.activeStaffCount;
                document.getElementById('kpi-customers').innerText = data.customerCount;
                document.getElementById('kpi-appointments').innerText = data.appointmentCount;
                let formattedRev = new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(data.totalRevenue);
                document.getElementById('kpi-revenue').innerText = formattedRev;

                // Tables
                document.getElementById('upcoming-container').innerHTML = data.upcomingHtml;

                // Charts
                revenueChart.data.labels = data.revenueChart.map(item => item.label);
                revenueChart.data.datasets[0].data = data.revenueChart.map(item => item.amount);
                revenueChart.update();

                serviceChart.data.labels = data.serviceChart.map(item => item.service_name);
                serviceChart.data.datasets[0].data = data.serviceChart.map(item => item.bookings);
                serviceChart.update();

                staffChart.data.labels = data.staffChart.map(item => item.first_name + ' ' + item.last_name);
                staffChart.data.datasets[0].data = data.staffChart.map(item => item.completed_appointments);
                staffChart.update();

                salesChart.data.labels = data.salesChart.map(item => item.label);
                salesChart.data.datasets[0].data = data.salesChart.map(item => item.amount);
                salesChart.update();
            })
            .catch(error => console.error('Error fetching data:', error));
        }

        // 4. Run loop
        updateDashboard();
        setInterval(updateDashboard, 5000);
    });
</script>

</body>
</html>