<?php
// --- PREVENT BROWSER CACHING ---
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

require_once "../../config/database.php";

// Check session
session_start();
if (!isset($_SESSION['admin_id']) && !isset($_SESSION['role'])) {
    header("Location: /salonsystem/views/login.php");
    exit;
}

$adminEmail = $_SESSION['email'] ?? 'Admin'; // Fetch admin name for sidebar

// Function to fetch customers
function getCustomers($pdo, $search = '') {
    if (!empty($search)) {
        $query = "SELECT user_id, first_name, last_name, email, phone 
                  FROM users 
                  WHERE first_name LIKE :search OR last_name LIKE :search OR email LIKE :search
                  ORDER BY user_id ASC";
        $stmt = $pdo->prepare($query);
        $stmt->execute(['search' => "%$search%"]);
    } else {
        $query = "SELECT user_id, first_name, last_name, email, phone FROM users ORDER BY user_id ASC";
        $stmt = $pdo->query($query);
    }
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Function to fetch inquiries
function getInquiries($pdo) {
    $stmt = $pdo->query("SELECT inquiry_id, first_name, last_name, email, message, created_at FROM contact_inquiries ORDER BY created_at DESC");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get search term
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$customers = getCustomers($pdo, $search);
$inquiries = getInquiries($pdo);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin - Manage Customers</title>
<link rel="stylesheet" href="/salonsystem/assets/css/managecustomers.css?v=<?php echo time(); ?>">
<style>
    /* Inline styles for centered modal to ensure it overrides defaults */
    .modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
        display: none; /* Hidden by default */
        justify-content: center; /* Center horizontally */
        align-items: center; /* Center vertically */
        z-index: 10000;
        backdrop-filter: blur(3px);
    }

    .modal-box {
        background: white;
        padding: 30px;
        border-radius: 12px;
        width: 90%;
        max-width: 400px;
        text-align: center;
        box-shadow: 0 20px 50px rgba(0,0,0,0.3);
        border: 1px solid #ffe4e6;
        animation: popIn 0.3s ease-out;
        position: relative;
    }

    @keyframes popIn {
        from { transform: scale(0.8); opacity: 0; }
        to { transform: scale(1); opacity: 1; }
    }

    .modal-buttons {
        display: flex;
        justify-content: center;
        gap: 15px;
        margin-top: 20px;
    }

    .modal-btn {
        padding: 10px 24px;
        border-radius: 6px;
        font-size: 1rem;
        font-weight: 600;
        cursor: pointer;
        border: none;
        transition: transform 0.2s;
        text-decoration: none;
    }

    .modal-btn:hover {
        transform: translateY(-2px);
    }

    .btn-cancel { background: #f0f0f0; color: #333; }
    .btn-confirm { background: #dc3545; color: white; }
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
        <a href="/salonsystem/views/admin/adminmanagecustomers.php" class="active">Manage Customers</a>
        <a href="/salonsystem/views/admin/adminmanageservices.php">Manage Services</a>
        <a href="/salonsystem/views/admin/adminappointments.php">Appointments</a>
        <a href="/salonsystem/views/admin/adminreports.php">Reports</a>
        <hr>
        <a href="/salonsystem/controllers/authController.php?a=logout" class="logout-link">Logout</a>
    </div>
</div>

<div class="container">
    <main class="main-content">
        <h1>Manage Customers</h1>

        <section class="search-bar">
            <form action="" method="get">
                <input type="text" name="search" placeholder="Search customers..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit">Search</button>
            </form>
        </section>

        <section class="customers-section">
            <h2>Registered Customers</h2>
            <table class="customers-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($customers) > 0): ?>
                        <?php $count = 1; ?>
                        <?php foreach($customers as $customer): ?>
                            <tr>
                                <td><?= $count++; ?></td>
                                <td><?= htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']) ?></td>
                                <td><?= htmlspecialchars($customer['email']) ?></td>
                                <td><?= htmlspecialchars($customer['phone'] ?? '-') ?></td>
                                <td>
                                    <a href="editcustomer.php?id=<?= $customer['user_id'] ?>">Edit</a> |
                                    <a href="javascript:void(0)" onclick="openDeleteModal(<?= $customer['user_id'] ?>)">Remove</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="no-result">
                                <?= !empty($search) ? "Customer does not exist." : "No customers found." ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>

        <section class="inquiries-section">
            <h2>Customer Inquiries</h2>
            <table class="inquiries-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Message</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($inquiries) > 0): ?>
                        <?php $count = 1; ?>
                        <?php foreach($inquiries as $inquiry): ?>
                            <tr>
                                <td><?= $count++; ?></td>
                                <td><?= htmlspecialchars($inquiry['first_name'] . ' ' . $inquiry['last_name']) ?></td>
                                <td><?= htmlspecialchars($inquiry['email']) ?></td>
                                <td><?= htmlspecialchars($inquiry['message']) ?></td>
                                <td><?= htmlspecialchars($inquiry['created_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="5">No inquiries found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </section>
    </main>
</div>

<div id="deleteModal" class="modal-overlay">
    <div class="modal-box">
        <h3>Remove Customer</h3>
        <p>Are you sure you want to remove this user?</p>
        <div class="modal-buttons">
            <button class="modal-btn btn-cancel" onclick="closeDeleteModal()">Cancel</button>
            <a href="#" id="confirmDeleteBtn" class="modal-btn btn-confirm">Yes</a>
        </div>
    </div>
</div>

<script>
    // --- SIDEBAR LOGIC ---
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

    // --- DELETE MODAL LOGIC ---
    function openDeleteModal(userId) {
        const modal = document.getElementById('deleteModal');
        const confirmBtn = document.getElementById('confirmDeleteBtn');
        confirmBtn.href = "admindeletecustomer.php?id=" + userId;
        modal.style.display = 'flex';
    }

    function closeDeleteModal() {
        document.getElementById('deleteModal').style.display = 'none';
    }

    window.onclick = function(event) {
        const modal = document.getElementById('deleteModal');
        if (event.target == modal) {
            modal.style.display = "none";
        }
    }
</script>

</body>
</html>