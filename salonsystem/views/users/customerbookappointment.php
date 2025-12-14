<?php
session_start();
require_once "../../config/database.php";

// ==========================================
// 1. LOGOUT LOGIC
// ==========================================
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_unset();
    session_destroy();
    header("Location: /salonsystem/views/login.php");
    exit;
}

// ==========================================
// 2. SECURITY CHECK
// ==========================================
if (!isset($_SESSION['user_id'])) {
    header("Location: /salonsystem/views/login.php");
    exit;
}

$userId = $_SESSION['user_id'];
$userName = htmlspecialchars($_SESSION['user_name'] ?? 'Customer'); 
$successMsg = '';
$errorMsg = '';

// ==========================================
// 3. FETCH NOTIFICATION COUNT
// ==========================================
$unreadCount = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$userId]);
    $unreadCount = $stmt->fetchColumn();
} catch (PDOException $e) {
    $unreadCount = 0;
}

// ==========================================
// 4. HANDLE APPOINTMENT BOOKING (WITH CONFLICT CHECK)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $serviceId = $_POST['service_id'] ?? null;
    $staffId = $_POST['staff_id'] ?? null;
    $datetime = $_POST['appointment_datetime'] ?? null;

    if (!$serviceId || !$staffId || !$datetime) {
        $errorMsg = "All fields are required!";
    } else {
        try {
            // --- STEP A: Get Service Duration ---
            $stmtDuration = $pdo->prepare("SELECT duration_minutes FROM services WHERE service_id = ?");
            $stmtDuration->execute([$serviceId]);
            $duration = $stmtDuration->fetchColumn();

            if (!$duration) {
                $errorMsg = "Invalid service selected.";
            } else {
                // --- STEP B: Calculate Start & End Times ---
                $requestedStart = $datetime; 
                $requestedEnd = date('Y-m-d H:i:s', strtotime("+$duration minutes", strtotime($requestedStart)));

                // --- STEP C: Check for Conflicts ---
                $checkSql = "
                    SELECT COUNT(*) 
                    FROM appointments a
                    JOIN services s ON a.service_id = s.service_id
                    WHERE a.staff_id = :staff_id
                    AND a.status IN ('pending', 'confirmed') 
                    AND (
                        a.appointment_datetime < :req_end 
                        AND 
                        DATE_ADD(a.appointment_datetime, INTERVAL s.duration_minutes MINUTE) > :req_start
                    )
                ";

                $stmtCheck = $pdo->prepare($checkSql);
                $stmtCheck->execute([
                    'staff_id'  => $staffId,
                    'req_end'   => $requestedEnd,
                    'req_start' => $requestedStart
                ]);

                $isBooked = $stmtCheck->fetchColumn();

                if ($isBooked > 0) {
                    $errorMsg = "Sorry, this staff member is already booked for that time slot. Please choose a different time.";
                } else {
                    // --- STEP D: Insert Appointment ---
                    $stmt = $pdo->prepare("INSERT INTO appointments (user_id, service_id, staff_id, appointment_datetime, status, created_at) VALUES (?, ?, ?, ?, 'pending', NOW())");
                    $stmt->execute([$userId, $serviceId, $staffId, $datetime]);
                    $successMsg = "Appointment booked successfully!";
                }
            }
        } catch (PDOException $e) {
            $errorMsg = "Error booking appointment: " . $e->getMessage();
        }
    }
}

// ==========================================
// 5. DROPDOWN LOGIC (SERVICE & STAFF)
// ==========================================
$selectedServiceId = $_GET['service_id'] ?? '';
$selectedStaffId = $_GET['staff_id'] ?? '';

$selectedServiceName = '';
$selectedStaffName = '';
$selectedCategory = '';

$categoryToSpecOptions = [
    'Hair' => ['Hair','Hair Care'],
    'Hair Care' => ['Hair','Hair Care'],
    'Skin' => ['Skin','Skin Care'],
    'Skin Care' => ['Skin','Skin Care'],
    'Nails' => ['Nails','Nail Care'],
    'Nail Care' => ['Nails','Nail Care']
];

$services = $pdo->query("SELECT * FROM services ORDER BY service_name")->fetchAll(PDO::FETCH_ASSOC);

if ($selectedServiceId) {
    $stmt = $pdo->prepare("SELECT service_name, category FROM services WHERE service_id = ?");
    $stmt->execute([$selectedServiceId]);
    $service = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($service) {
        $selectedServiceName = $service['service_name'] . " (" . $service['category'] . ")";
        $selectedCategory = $service['category'];
    }
}

$filteredStaff = [];
if ($selectedCategory) {
    $staffCategories = $categoryToSpecOptions[$selectedCategory] ?? [$selectedCategory];
    $placeholders = implode(',', array_fill(0, count($staffCategories), '?'));

    $stmt = $pdo->prepare("
        SELECT s.staff_id, s.first_name, s.last_name, sp.specialization_name
        FROM staff s
        LEFT JOIN specializations sp ON s.specialization_id = sp.specialization_id
        WHERE s.status = 'active'
          AND sp.specialization_name IN ($placeholders)
        ORDER BY s.first_name
    ");
    $stmt->execute($staffCategories);
    $filteredStaff = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

if ($selectedStaffId) {
    $stmt = $pdo->prepare("
        SELECT s.first_name, s.last_name, sp.specialization_name
        FROM staff s
        LEFT JOIN specializations sp ON s.specialization_id = sp.specialization_id
        WHERE s.staff_id = ?
    ");
    $stmt->execute([$selectedStaffId]);
    $staff = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($staff) {
        $selectedStaffName = $staff['first_name'] . " " . $staff['last_name'] . " (" . $staff['specialization_name'] . ")";
    }
}

$resetUrl = "/salonsystem/views/users/customerbookappointment.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="/salonsystem/assets/css/customerbookappointment.css?v=<?php echo time(); ?>">
<title>Book Appointment | Vika de Luxe</title>
<style>
    /* Modal Styles */
    .modal-overlay {
        position: fixed; top: 0; left: 0; width: 100%; height: 100%;
        background: rgba(0,0,0,0.5); display: none;
        justify-content: center; align-items: center; z-index: 2000;
    }
    .modal-box {
        background: white; padding: 30px; border-radius: 12px;
        width: 90%; max-width: 400px; text-align: center;
        box-shadow: 0 10px 25px rgba(0,0,0,0.2);
    }
    .modal-icon-error { font-size: 3rem; color: #dc3545; display: block; margin-bottom: 10px; }
    .modal-icon-success { font-size: 3rem; color: #28a745; display: block; margin-bottom: 10px; }
    .modal-btn {
        background: linear-gradient(135deg, #ff4e97 0%, #ff8eb4 100%);
        color: white; border: none; padding: 10px 24px;
        border-radius: 6px; font-weight: bold; cursor: pointer;
        margin-top: 15px;
    }

    /* --- FIX: Custom Style for Reset Button --- */
    /* This replaces the nested <button> to remove double borders */
    .btn-reset {
        display: inline-block;
        padding: 12px 24px;
        background-color: #f8f9fa; /* Light grey/white for contrast */
        color: #555;
        text-decoration: none;
        border-radius: 5px;
        font-weight: bold;
        border: 1px solid #ddd;
        text-align: center;
        margin-left: 10px;
        font-size: 1rem; /* Matches form font size */
        cursor: pointer;
        transition: background 0.2s, transform 0.1s;
    }
    .btn-reset:hover {
        background-color: #e2e6ea;
        transform: translateY(-1px);
        color: #333;
    }
    /* Ensure the main Book button aligns well */
    button[type="submit"] {
        cursor: pointer;
        /* Assuming global CSS handles the gradient/style */
    }
</style>
</head>
<body>
    <nav class="navbar">
        <div class="brand">
            <span class="menu-btn" onclick="openNav()">&#9776;</span>
            <img src="/salonsystem/assets/img/logo_salon-removebg-preview.png" alt="Logo" class="logo">
            <h1 class="name">Vika de Luxe</h1>
        </div>
    </nav>

    <div id="mySidenav" class="sidenav">
        <a href="javascript:void(0)" class="closebtn" onclick="closeNav()">&times;</a>
        
        <div class="sidenav-content">
            <div class="user-info">Hello, <?= $userName ?></div>
            <hr>
            <a href="/salonsystem/views/customerpage.php">Home</a>
            <a href="/salonsystem/views/users/customerservices.php">Services</a>
            
            <a href="/salonsystem/views/users/customerbookappointment.php" class="active">Book Appointment</a>
            
            <a href="/salonsystem/views/users/customermyappointments.php">My Appointments</a>
            <a href="/salonsystem/views/users/customerprofile.php">Profile</a>
            <a href="/salonsystem/views/users/customercontact.php">Contact</a>
            
            <a href="/salonsystem/views/users/customernotification.php">
                Notifications
                <?php if ($unreadCount > 0): ?>
                    <span style="background:red; color:white; padding:2px 6px; border-radius:50%; font-size:0.8rem; margin-left:5px; font-weight:bold; vertical-align: middle;"><?= $unreadCount ?></span>
                <?php endif; ?>
            </a>
            
            <hr>
            <a href="?action=logout" class="logout-link">Logout</a>
        </div>
    </div>

    <div class="page-container">
        <h1>Book a New Appointment</h1>

        <form method="POST">
            <label>Selected Service:</label>
            <?php if ($selectedServiceId): ?>
                <strong><?= htmlspecialchars($selectedServiceName) ?></strong>
                <input type="hidden" name="service_id" value="<?= $selectedServiceId ?>">
                <a href="/salonsystem/views/users/customerservices.php">Change Service</a>
            <?php else: ?>
                <a href="/salonsystem/views/users/customerservices.php">Select Service</a>
            <?php endif; ?>

            <br><br>

            <label>Selected Staff:</label>
            <?php if ($selectedStaffId): ?>
                <strong><?= htmlspecialchars($selectedStaffName) ?></strong>
                <input type="hidden" name="staff_id" value="<?= $selectedStaffId ?>">
                <a href="<?= $resetUrl ?>?service_id=<?= $selectedServiceId ?>">Change Staff</a>
            <?php elseif ($selectedServiceId): ?>
                <?php if (!empty($filteredStaff)): ?>
                    <ul>
                        <?php foreach ($filteredStaff as $s): ?>
                            <li>
                                <a href="<?= $resetUrl ?>?service_id=<?= $selectedServiceId ?>&staff_id=<?= $s['staff_id'] ?>">
                                    <?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name'] . ' (' . $s['specialization_name'] . ')') ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p>No staff available for this service yet.</p>
                <?php endif; ?>
            <?php else: ?>
                <p>Select a service first to choose staff.</p>
            <?php endif; ?>

            <br>

            <label for="appointment_datetime">Select Date & Time:</label>
            <input type="datetime-local" name="appointment_datetime" id="appointment_datetime" required>

            <br><br>

            <button type="submit">Book Appointment</button>
            
            <a href="<?= $resetUrl ?>" class="btn-reset">Reset</a>
        </form>
    </div>

    <div id="errorModal" class="modal-overlay">
        <div class="modal-box">
            <span class="modal-icon-error">⚠</span>
            <h3 style="color:#dc3545; margin:0 0 10px 0;">Booking Failed</h3>
            <p id="errorText" style="color:#555; font-size:1.1rem;"><?= htmlspecialchars($errorMsg) ?></p>
            <button class="modal-btn" onclick="closeErrorModal()">OK</button>
        </div>
    </div>

    <div id="successModal" class="modal-overlay">
        <div class="modal-box">
            <span class="modal-icon-success">✓</span>
            <h3 style="color:#28a745; margin:0 0 10px 0;">Success!</h3>
            <p style="color:#555; font-size:1.1rem;"><?= htmlspecialchars($successMsg) ?></p>
            <button class="modal-btn" onclick="closeSuccessModal()">OK</button>
        </div>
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

        function closeErrorModal() {
            document.getElementById('errorModal').style.display = 'none';
        }
        function closeSuccessModal() {
            document.getElementById('successModal').style.display = 'none';
            window.location.href = "/salonsystem/views/users/customermyappointments.php";
        }
    </script>

    <?php if ($errorMsg): ?>
    <script>document.getElementById('errorModal').style.display = 'flex';</script>
    <?php endif; ?>

    <?php if ($successMsg): ?>
    <script>document.getElementById('successModal').style.display = 'flex';</script>
    <?php endif; ?>

</body>
</html>