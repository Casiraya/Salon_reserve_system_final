<?php
session_start();
// Prevent caching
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

// Get service ID from URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("Invalid service ID.");
}

$service_id = $_GET['id'];

// Fetch the existing service data
try {
    $stmt = $pdo->prepare("SELECT * FROM services WHERE service_id = ?");
    $stmt->execute([$service_id]);
    $service = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$service) {
        die("Service not found.");
    }
} catch (PDOException $e) {
    die("Error fetching service: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Service | Admin</title>
    <link rel="stylesheet" href="/salonsystem/assets/css/editservice.css?v=<?php echo time(); ?>">
    <style>
        /* Small inline style for the image preview (kept from your original) */
        .current-image-box {
            margin-bottom: 20px;
            text-align: center;
            background: #fffafc;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #ffe4e6;
        }
        .current-img {
            max-width: 150px;
            height: auto;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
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
        <a href="/salonsystem/views/admin/adminmanageservices.php" class="active">Manage Services</a>
        <a href="/salonsystem/views/admin/adminappointments.php">Appointments</a>
        <a href="/salonsystem/views/admin/adminreports.php">Reports</a>
        <hr>
        <a href="/salonsystem/controllers/authController.php?a=logout" class="logout-link">Logout</a>
    </div>
</div>

<div class="container">
    <div class="dashboard-content">
        <h2>Edit Service</h2>

        <div class="card form-card">
            <form action="/salonsystem/controllers/serviceController.php?a=update" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="service_id" value="<?= htmlspecialchars($service['service_id']); ?>">

                <div class="current-image-box">
                    <label style="display:block; margin-bottom:10px;">Current Image</label>
                    <?php if (!empty($service['image_path'])): ?>
                        <img src="<?= htmlspecialchars($service['image_path']) ?>" alt="Current Image" class="current-img">
                    <?php else: ?>
                        <p style="color:#888; font-style:italic;">No image uploaded.</p>
                    <?php endif; ?>
                </div>

                <div>
                    <label for="image">Change Image (Optional):</label>
                    <input type="file" id="image" name="image" accept="image/*">
                    <small style="color:#666;">Leave blank to keep the current image.</small>
                </div>

                <div>
                    <label for="service_name">Service Name:</label>
                    <input type="text" id="service_name" name="service_name" 
                        value="<?= htmlspecialchars($service['service_name']); ?>" required>
                </div>

                <div>
                    <label for="category">Category:</label>
                    <select id="category" name="category" required>
                        <option value="Hair" <?= ($service['category'] == 'Hair') ? 'selected' : ''; ?>>Hair</option>
                        <option value="Nails" <?= ($service['category'] == 'Nails') ? 'selected' : ''; ?>>Nails</option>
                        <option value="Skin" <?= ($service['category'] == 'Skin') ? 'selected' : ''; ?>>Skin</option>
                    </select>
                </div>

                <div>
                    <label for="duration_minutes">Duration (minutes):</label>
                    <input type="number" id="duration_minutes" name="duration_minutes" 
                        value="<?= htmlspecialchars($service['duration_minutes']); ?>" required>
                </div>

                <div>
                    <label for="price">Price (₱):</label>
                    <input type="number" id="price" name="price" step="0.01" 
                        value="<?= htmlspecialchars($service['price']); ?>" required>
                </div>

                <div style="margin-top: 20px;">
                    <button type="submit">Update Service</button>
                    <a href="adminmanageservices.php" class="back-btn">Cancel</a>
                </div>
            </form>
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
</script>

</body>
</html>