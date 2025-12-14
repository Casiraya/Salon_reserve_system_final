<?php
// editcustomer.php
require_once "../../config/database.php";
session_start(); // Ensure session is started for admin check

// Only allow admins
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: /salonsystem/views/login.php");
    exit;
}

$adminEmail = $_SESSION['email'] ?? 'Admin';

// Check if customer ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: adminmanagecustomers.php");
    exit();
}

$user_id = $_GET['id'];

// Fetch customer data
$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = :id");
$stmt->execute(['id' => $user_id]);
$customer = $stmt->fetch(PDO::FETCH_ASSOC);

// If customer not found, redirect back
if (!$customer) {
    header("Location: adminmanagecustomers.php");
    exit();
}

// Variable to control modal visibility
$showSuccessModal = false;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);

    // Basic validation
    $errors = [];
    if (empty($first_name)) $errors[] = "First name is required.";
    if (empty($last_name)) $errors[] = "Last name is required.";
    if (empty($email)) $errors[] = "Email is required.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Invalid email format.";

    if (empty($errors)) {
        // Update the customer in the database
        $updateStmt = $pdo->prepare("
            UPDATE users
            SET first_name = :first_name,
                last_name = :last_name,
                email = :email,
                phone = :phone
            WHERE user_id = :id
        ");
        
        if ($updateStmt->execute([
            'first_name' => $first_name,
            'last_name' => $last_name,
            'email' => $email,
            'phone' => $phone,
            'id' => $user_id
        ])) {
            // Set flag to show modal
            $showSuccessModal = true;
            
            // Refresh customer data to show updated info in form
            $customer['first_name'] = $first_name;
            $customer['last_name'] = $last_name;
            $customer['email'] = $email;
            $customer['phone'] = $phone;
        } else {
            $errors[] = "Failed to update customer.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Customer</title>
    <link rel="stylesheet" href="/salonsystem/assets/css/managecustomers.css?v=<?php echo time(); ?>">
    <style>
        /* Small override to ensure content doesn't hide behind burger if CSS isn't fully updated yet */
        .main-content {
            margin-left: 0;
            width: 100%;
            padding: 40px;
        }
        form {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }
        form input {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        form label {
            font-weight: 600;
            color: #555;
            display: block;
            margin-bottom: 5px;
        }
        
        /* Modal Styles */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: none; /* Hidden by default */
            justify-content: center;
            align-items: center;
            z-index: 10000;
        }
        
        .modal-box {
            background: white;
            padding: 30px;
            border-radius: 12px;
            width: 90%;
            max-width: 400px;
            text-align: center;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            animation: fadeIn 0.3s ease-out;
        }
        
        .modal-btn {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 10px 24px;
            border-radius: 6px;
            border: none;
            font-size: 1rem;
            font-weight: bold;
            cursor: pointer;
            margin-top: 20px;
        }
        
        .modal-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.3);
        }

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
        <section class="customers-section">
            <h2 style="text-align: center; margin-bottom: 20px; color: #ff4e97;">Edit Customer Details</h2>

            <?php if (!empty($errors)): ?>
                <div class="error-messages" style="background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin-bottom: 20px;">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="" method="post">
                <label for="first_name">First Name:</label>
                <input type="text" name="first_name" id="first_name" value="<?php echo htmlspecialchars($customer['first_name']); ?>" required>

                <label for="last_name">Last Name:</label>
                <input type="text" name="last_name" id="last_name" value="<?php echo htmlspecialchars($customer['last_name']); ?>" required>

                <label for="email">Email:</label>
                <input type="email" name="email" id="email" value="<?php echo htmlspecialchars($customer['email']); ?>" required>

                <label for="phone">Phone:</label>
                <input type="text" name="phone" id="phone" value="<?php echo htmlspecialchars($customer['phone']); ?>">

                <div style="margin-top:20px; display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-edit" style="background: #28a745; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">Update Customer</button>
                    <a href="adminmanagecustomers.php" class="btn btn-delete" style="background: #dc3545; color: white; text-decoration: none; padding: 10px 20px; border-radius: 5px;">Cancel</a>
                </div>
            </form>
        </section>
    </main>
</div>

<div id="successModal" class="modal-overlay">
    <div class="modal-box">
        <div style="font-size: 50px; color: #28a745; margin-bottom: 10px;">&#10004;</div>
        <h3 style="color: #28a745; margin-bottom: 10px;">Success!</h3>
        <p style="color: #555; font-size: 1.1rem;">Updated successfully.</p>
        <button class="modal-btn" onclick="redirectToCustomers()">OK</button>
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

    // --- SUCCESS MODAL REDIRECT LOGIC ---
    function redirectToCustomers() {
        window.location.href = "adminmanagecustomers.php";
    }

    // Trigger modal if PHP set the flag
    <?php if ($showSuccessModal): ?>
        document.addEventListener("DOMContentLoaded", function() {
            document.getElementById("successModal").style.display = "flex";
        });
    <?php endif; ?>
</script>

</body>
</html>