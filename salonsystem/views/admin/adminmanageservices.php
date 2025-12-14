<?php
session_start();
// --- PREVENT BROWSER CACHING ---
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

require_once "../../config/database.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: /salonsystem/views/login.php");
    exit;
}

$adminEmail = $_SESSION['email'] ?? 'Admin';

$search = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';

$query = "SELECT * FROM services WHERE 1=1";
$params = [];

if ($search) {
    $query .= " AND service_name LIKE :search";
    $params['search'] = "%$search%";
}
if ($category_filter) {
    $query .= " AND category = :category";
    $params['category'] = $category_filter;
}

$query .= " ORDER BY category, service_name";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$services = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Services | Admin</title>
    <link rel="stylesheet" href="/salonsystem/assets/css/managestaff.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="/salonsystem/assets/css/manageservices.css?v=<?php echo time(); ?>">
    <style>
        .service-thumb {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 5px;
            border: 1px solid #ddd;
        }
        /* Modal Styles */
        .modal-overlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0, 0, 0, 0.5); display: none;
            justify-content: center; align-items: center; z-index: 10000;
        }
        .modal-box {
            background: white; padding: 30px; border-radius: 12px;
            width: 90%; max-width: 400px; text-align: center;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            animation: fadeIn 0.3s ease-out;
        }
        .modal-buttons { display: flex; justify-content: center; gap: 15px; margin-top: 20px; }
        .modal-btn { padding: 10px 24px; border-radius: 6px; cursor: pointer; border: none; font-weight: bold; color: white; text-decoration: none; font-size: 1rem; }
        .btn-cancel { background: #6c757d; }
        .btn-confirm { background: #dc3545; }
        .btn-ok { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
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
    <div class="dashboard-content" style="width: 100%;">
        <h2>Manage Services</h2>

        <?php if(isset($_SESSION['error'])): ?>
            <p class="flash-error"><?= $_SESSION['error']; unset($_SESSION['error']); ?></p>
        <?php endif; ?>

        <div class="card form-card">
            <h3>Add New Service</h3>
            <form action="/salonsystem/controllers/serviceController.php?a=add" method="POST" enctype="multipart/form-data">
                <div>
                    <label for="service_name">Service Name:</label>
                    <input type="text" id="service_name" name="service_name" required>
                </div>
                
                <div>
                    <label for="category">Category:</label>
                    <select id="category" name="category" required>
                        <option value="Hair">Hair</option>
                        <option value="Nails">Nails</option>
                        <option value="Skin">Skin</option>
                    </select>
                </div>
                
                <div>
                    <label for="duration_minutes">Duration (minutes):</label>
                    <input type="number" id="duration_minutes" name="duration_minutes" required>
                </div>
                
                <div>
                    <label for="price">Price (₱):</label>
                    <input type="number" id="price" name="price" step="0.01" required>
                </div>

                <div>
                    <label for="image">Service Image:</label>
                    <input type="file" id="image" name="image" accept="image/*">
                </div>

                <button type="submit">Add Service</button>
            </form>
        </div>

        <div class="card">
            <h3>Existing Services</h3>
            <table>
                <thead>
                    <tr>
                        <th>Image</th> <th>Name</th>
                        <th>Category</th>
                        <th>Duration</th>
                        <th>Price</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($services)): ?>
                        <?php foreach ($services as $service): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($service['image_path'])): ?>
                                        <img src="<?= htmlspecialchars($service['image_path']) ?>" class="service-thumb" alt="Service">
                                    <?php else: ?>
                                        <span style="color:#ccc; font-size:0.8rem;">No Image</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($service['service_name']); ?></td>
                                <td><?= htmlspecialchars($service['category']); ?></td>
                                <td><?= htmlspecialchars($service['duration_minutes']); ?> mins</td>
                                <td>₱<?= htmlspecialchars(number_format($service['price'], 2)); ?></td>
                                <td>
                                    <a href="editservice.php?id=<?= $service['service_id']; ?>">Edit</a>
                                    |
                                    <a href="javascript:void(0)" onclick="openDeleteModal(<?= $service['service_id']; ?>)">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="6">No services found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div id="deleteModal" class="modal-overlay">
    <div class="modal-box">
        <h3 style="color: #dc3545;">Delete Service</h3>
        <p>Are you sure you want to delete this service?</p>
        <div class="modal-buttons">
            <button class="modal-btn btn-cancel" onclick="closeDeleteModal()">Cancel</button>
            <a href="#" id="confirmDeleteBtn" class="modal-btn btn-confirm">Yes</a>
        </div>
    </div>
</div>

<div id="successModal" class="modal-overlay">
    <div class="modal-box">
        <div style="font-size: 50px; color: #28a745; margin-bottom: 10px;">&#10004;</div>
        <h3 style="color: #28a745; margin-bottom: 10px;">Success!</h3>
        <p id="successMessage" style="color: #555; font-size: 1.1rem;">Service added successfully.</p>
        <div class="modal-buttons">
            <button class="modal-btn btn-ok" onclick="closeSuccessModal()">OK</button>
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
    function openDeleteModal(serviceId) {
        document.getElementById('confirmDeleteBtn').href = "/salonsystem/controllers/serviceController.php?a=delete&id=" + serviceId;
        document.getElementById('deleteModal').style.display = 'flex';
    }
    function closeDeleteModal() {
        document.getElementById('deleteModal').style.display = 'none';
    }

    // --- SUCCESS MODAL LOGIC ---
    function closeSuccessModal() {
        document.getElementById('successModal').style.display = 'none';
    }

    // Close modals if clicking outside content
    window.onclick = function(event) {
        if (event.target == document.getElementById('deleteModal')) closeDeleteModal();
        if (event.target == document.getElementById('successModal')) closeSuccessModal();
    }
</script>

<?php if(isset($_SESSION['success'])): ?>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        var msg = "<?= htmlspecialchars($_SESSION['success']); ?>";
        // Update message text in case it varies (e.g., Updated vs Added)
        document.getElementById('successMessage').textContent = msg;
        document.getElementById('successModal').style.display = 'flex';
    });
</script>
<?php unset($_SESSION['success']); ?>
<?php endif; ?>

</body>
</html>