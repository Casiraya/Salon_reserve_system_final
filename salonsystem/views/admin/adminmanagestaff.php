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

$staffList = [];
$specializations = [];

try {
    // Fetch all staff members
    $stmt = $pdo->query("
        SELECT s.staff_id, s.first_name, s.last_name, s.email, s.phone, s.status, 
               s.specialization_id, sp.specialization_name
        FROM staff s
        LEFT JOIN specializations sp ON s.specialization_id = sp.specialization_id
        ORDER BY s.staff_id DESC
    ");
    $staffList = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch all specializations
    $stmt = $pdo->query("SELECT specialization_id, specialization_name FROM specializations");
    $specializations = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Staff</title>
    <link rel="stylesheet" href="/salonsystem/assets/css/managestaff.css?v=<?php echo time(); ?>">
    <style>
        /* Styles specific to the delete/success modals */
        #deleteModal .modal-content, 
        #updateSuccessModal .modal-content, 
        #deleteSuccessModal .modal-content,
        #addSuccessModal .modal-content {
            text-align: center;
            max-width: 400px;
        }
        .modal-actions {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-top: 20px;
        }
        .btn-confirm-delete {
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            color: white;
            padding: 10px 24px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-cancel-delete {
            background: #e9ecef;
            color: #495057;
            padding: 10px 24px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
        }
        /* Success Modal Specifics */
        .success-icon {
            font-size: 3rem;
            color: #28a745;
            display: block;
            margin-bottom: 10px;
        }
        .btn-ok {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 10px 30px;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
        }
        .btn-ok:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.3);
        }
    </style>
</head>
<body>
<script src="/salonsystem/assets/js/security.js" defer></script>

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
        <a href="/salonsystem/views/admin/adminmanagestaff.php" class="active">Manage Staff</a>
        <a href="/salonsystem/views/admin/adminmanagecustomers.php">Manage Customers</a>
        <a href="/salonsystem/views/admin/adminmanageservices.php">Manage Services</a>
        <a href="/salonsystem/views/admin/adminappointments.php">Appointments</a>
        <a href="/salonsystem/views/admin/adminreports.php">Reports</a>
        <hr>
        <a href="/salonsystem/controllers/authController.php?a=logout" class="logout-link">Logout</a>
    </div>
</div>

<div class="container">
    <div class="main-content">
        <h1>Manage Staff</h1>
        <button class="btn btn-add" onclick="openAddModal()">Add Staff</button>

        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Specialization</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($staffList)): ?>
                    <?php foreach ($staffList as $staff): ?>
                        <tr>
                            <td><?= htmlspecialchars($staff['first_name'] . " " . $staff['last_name']) ?></td>
                            <td><?= htmlspecialchars($staff['email']) ?></td>
                            <td><?= htmlspecialchars($staff['phone']) ?></td>
                            <td><?= htmlspecialchars($staff['specialization_name'] ?? 'N/A') ?></td>
                            <td><?= ucfirst($staff['status']) ?></td>
                            <td>
                                <button class="btn btn-edit"
                                    onclick="openEditModal(
                                        <?= $staff['staff_id'] ?>,
                                        '<?= addslashes($staff['first_name']) ?>',
                                        '<?= addslashes($staff['last_name']) ?>',
                                        '<?= addslashes($staff['email']) ?>',
                                        '<?= addslashes($staff['phone']) ?>',
                                        '<?= $staff['specialization_id'] ?? '' ?>'
                                    )">Edit</button>
                                <button class="btn btn-toggle" onclick="toggleStatus(<?= $staff['staff_id'] ?>)">Toggle</button>
                                <button class="btn btn-delete" onclick="confirmDelete(<?= $staff['staff_id'] ?>)">Delete</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="6" style="text-align:center;">No staff found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="modal" id="addModal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>Add Staff</h3>
                    <span class="close-modal" onclick="closeAddModal()">&times;</span>
                </div>
                <form id="addStaffForm" method="POST" action="/salonsystem/controllers/staffController.php?a=add">
                    <input type="text" name="first_name" placeholder="First Name" required>
                    <input type="text" name="last_name" placeholder="Last Name" required>
                    <input type="email" name="email" placeholder="Email" required>
                    <input type="password" name="password" placeholder="Password" required>
                    <input type="text" name="phone" placeholder="Phone" required>
                    <select name="specialization_id" required>
                        <option value="">Select Specialization</option>
                        <?php foreach($specializations as $spec): ?>
                            <option value="<?= $spec['specialization_id'] ?>"><?= htmlspecialchars($spec['specialization_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-add">Add Staff</button>
                </form>
            </div>
        </div>

        <div class="modal" id="editModal">
            <div class="modal-content">
                <div class="modal-header">
                    <h3>Edit Staff</h3>
                    <span class="close-modal" onclick="closeEditModal()">&times;</span>
                </div>
                <form id="editStaffForm" method="POST" action="/salonsystem/controllers/staffController.php?a=edit">
                    <input type="hidden" name="staff_id" id="editStaffId">
                    <input type="text" name="first_name" id="editFirstName" placeholder="First Name" required>
                    <input type="text" name="last_name" id="editLastName" placeholder="Last Name" required>
                    <input type="email" name="email" id="editEmail" placeholder="Email" required>
                    <input type="password" name="password" id="editPassword" placeholder="Password (leave blank to keep)">
                    <input type="text" name="phone" id="editPhone" placeholder="Phone" required>
                    <select name="specialization_id" id="editSpecialization" required>
                        <option value="">Select Specialization</option>
                        <?php foreach($specializations as $spec): ?>
                            <option value="<?= $spec['specialization_id'] ?>"><?= htmlspecialchars($spec['specialization_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-edit">Save Changes</button>
                </form>
            </div>
        </div>

        <div class="modal" id="addSuccessModal">
            <div class="modal-content">
                <div style="padding: 20px;">
                    <span class="success-icon">✓</span>
                    <h3>Staff Added Successfully</h3>
                    <div class="modal-actions">
                        <button class="btn-ok" onclick="closeAddSuccessModal()">OK</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal" id="updateSuccessModal">
            <div class="modal-content">
                <div style="padding: 20px;">
                    <span class="success-icon">✓</span>
                    <h3>Updated Successfully</h3>
                    <div class="modal-actions">
                        <button class="btn-ok" onclick="closeUpdateSuccessModal()">OK</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal" id="deleteModal">
            <div class="modal-content">
                <h3>Delete Staff Account</h3>
                <p>Are you sure you want to delete this account?</p>
                <div class="modal-actions">
                    <button class="btn-cancel-delete" onclick="closeDeleteModal()">Cancel</button>
                    <button class="btn-confirm-delete" id="confirmDeleteBtn">Yes, Delete</button>
                </div>
            </div>
        </div>

        <div class="modal" id="deleteSuccessModal">
            <div class="modal-content">
                <div style="padding: 20px;">
                    <span class="success-icon">✓</span>
                    <h3>Deleted Successfully</h3>
                    <div class="modal-actions">
                        <button class="btn-ok" onclick="closeDeleteSuccessModal()">OK</button>
                    </div>
                </div>
            </div>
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

    // --- MODAL LOGIC (ADD) ---
    function openAddModal() { document.getElementById('addModal').style.display = 'flex'; }
    function closeAddModal() { document.getElementById('addModal').style.display = 'none'; }

    // --- AJAX ADD SUBMISSION ---
    document.getElementById('addStaffForm').addEventListener('submit', function(e) {
        e.preventDefault(); 
        const form = this;
        const formData = new FormData(form);

        fetch(form.action, {
            method: 'POST',
            body: formData
        })
        .then(response => {
            // Check response if needed, but usually 200 OK means it processed
            closeAddModal();
            form.reset(); // Clear inputs
            document.getElementById('addSuccessModal').style.display = 'flex';
        })
        .catch(error => {
            console.error('Error:', error);
            alert("An error occurred during addition.");
        });
    });

    function closeAddSuccessModal() {
        document.getElementById('addSuccessModal').style.display = 'none';
        window.location.reload(); 
    }

    // --- MODAL LOGIC (EDIT) ---
    function openEditModal(id, first, last, email, phone, specId) {
        document.getElementById('editStaffId').value = id;
        document.getElementById('editFirstName').value = first;
        document.getElementById('editLastName').value = last;
        document.getElementById('editEmail').value = email;
        document.getElementById('editPhone').value = phone;
        document.getElementById('editSpecialization').value = specId;
        document.getElementById('editModal').style.display = 'flex';
    }
    function closeEditModal() { document.getElementById('editModal').style.display = 'none'; }

    // --- AJAX EDIT SUBMISSION ---
    document.getElementById('editStaffForm').addEventListener('submit', function(e) {
        e.preventDefault(); 
        const form = this;
        const formData = new FormData(form);

        fetch(form.action, {
            method: 'POST',
            body: formData
        })
        .then(response => {
            closeEditModal();
            document.getElementById('updateSuccessModal').style.display = 'flex';
        })
        .catch(error => {
            console.error('Error:', error);
            alert("An error occurred during update.");
        });
    });

    function closeUpdateSuccessModal() {
        document.getElementById('updateSuccessModal').style.display = 'none';
        window.location.reload(); 
    }

    // --- TOGGLE LOGIC ---
    function toggleStatus(id) {
        fetch("/salonsystem/controllers/staffController.php?a=toggle", {
            method: "POST",
            headers: {"Content-Type": "application/x-www-form-urlencoded"},
            body: "staff_id=" + id
        }).then(() => location.reload());
    }

    // --- DELETE LOGIC ---
    let staffIdToDelete = null;

    function confirmDelete(id) {
        staffIdToDelete = id;
        document.getElementById('deleteModal').style.display = 'flex';
    }

    function closeDeleteModal() {
        staffIdToDelete = null;
        document.getElementById('deleteModal').style.display = 'none';
    }

    document.getElementById('confirmDeleteBtn').addEventListener('click', function() {
        if (!staffIdToDelete) return;

        fetch("/salonsystem/controllers/staffController.php?a=delete", {
            method: "POST",
            headers: {"Content-Type": "application/x-www-form-urlencoded"},
            body: "staff_id=" + staffIdToDelete
        })
        .then(response => response.json())
        .then(data => {
            if (data.deleted) {
                closeDeleteModal();
                document.getElementById('deleteSuccessModal').style.display = 'flex';
            } else {
                alert("Error deleting staff member.");
                closeDeleteModal();
            }
        })
        .catch(error => {
            console.error('Error:', error);
            // Fallback success if JSON response is malformed but action worked
            closeDeleteModal();
            document.getElementById('deleteSuccessModal').style.display = 'flex';
        });
    });

    function closeDeleteSuccessModal() {
        document.getElementById('deleteSuccessModal').style.display = 'none';
        window.location.reload();
    }
    
    // Close modals on outside click
    window.onclick = function(event) {
        if (event.target == document.getElementById('addModal')) closeAddModal();
        if (event.target == document.getElementById('editModal')) closeEditModal();
        if (event.target == document.getElementById('deleteModal')) closeDeleteModal();
        if (event.target == document.getElementById('updateSuccessModal')) closeUpdateSuccessModal();
        if (event.target == document.getElementById('deleteSuccessModal')) closeDeleteSuccessModal();
        if (event.target == document.getElementById('addSuccessModal')) closeAddSuccessModal();
    }
</script>

</body>
</html>