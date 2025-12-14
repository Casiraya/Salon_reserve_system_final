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

$userId = (int)$_SESSION['user_id'];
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
// 4. HANDLE APPOINTMENT ACTIONS
// ==========================================

// --- HANDLE CANCELLATION REQUEST ---
if (isset($_POST['cancel_id'], $_POST['cancel_reason'])) {
    $cancelId = (int)$_POST['cancel_id'];
    $reason = trim($_POST['cancel_reason']);

    $stmtCheck = $pdo->prepare("SELECT status, staff_id FROM appointments WHERE appointment_id = ? AND user_id = ?");
    $stmtCheck->execute([$cancelId, $userId]);
    $appointment = $stmtCheck->fetch(PDO::FETCH_ASSOC);

    if ($appointment) {
        if (in_array(strtolower($appointment['status']), ['pending', 'confirmed'])) {
            $stmtUpdate = $pdo->prepare("UPDATE appointments SET status = 'cancellation_requested', cancel_reason = ? WHERE appointment_id = ? AND user_id = ?");
            $stmtUpdate->execute([$reason, $cancelId, $userId]);
            
            $successMsg = "Cancellation requested successfully. Waiting for staff approval.";

            if (!empty($appointment['staff_id'])) {
                $stmtNotif = $pdo->prepare("INSERT INTO staff_notifications (staff_id, message, created_at, is_read) VALUES (?, ?, NOW(), 0)");
                $notifMessage = "Cancellation Request (Appt #$cancelId). Reason: " . $reason;
                $stmtNotif->execute([$appointment['staff_id'], $notifMessage]);
            }
        } else {
            $errorMsg = "This appointment cannot be cancelled at this stage.";
        }
    } else {
        $errorMsg = "Appointment not found.";
    }
}

// --- HANDLE RESCHEDULE ---
if (isset($_POST['reschedule_id'], $_POST['new_datetime'])) {
    $rescheduleId = (int)$_POST['reschedule_id'];
    $newDatetime = $_POST['new_datetime'];

    $stmtCheck = $pdo->prepare("SELECT staff_id FROM appointments WHERE appointment_id = ? AND user_id = ?");
    $stmtCheck->execute([$rescheduleId, $userId]);
    $appointment = $stmtCheck->fetch(PDO::FETCH_ASSOC);

    if ($appointment) {
        $stmtUpdate = $pdo->prepare("UPDATE appointments SET appointment_datetime = ? WHERE appointment_id = ? AND user_id = ?");
        $stmtUpdate->execute([$newDatetime, $rescheduleId, $userId]);
        $successMsg = "Appointment rescheduled to " . date('M d, Y h:i A', strtotime($newDatetime)) . ". Waiting for staff confirmation.";

        if (!empty($appointment['staff_id'])) {
            $stmtNotif = $pdo->prepare("INSERT INTO staff_notifications (staff_id, message, created_at, is_read) VALUES (?, ?, NOW(), 0)");
            $notifMessage = "User rescheduled Appointment #$rescheduleId to " . date('M d, Y h:i A', strtotime($newDatetime));
            $stmtNotif->execute([$appointment['staff_id'], $notifMessage]);
        }
    } else {
        $errorMsg = "Appointment not found.";
    }
}

// ==========================================
// 5. FETCH APPOINTMENTS
// ==========================================
try {
    $stmt = $pdo->prepare("
        SELECT a.appointment_id, a.appointment_datetime, a.status,
               s.service_name, s.duration_minutes, s.price,
               st.first_name AS staff_first, st.last_name AS staff_last
        FROM appointments a
        JOIN services s ON a.service_id = s.service_id
        LEFT JOIN staff st ON a.staff_id = st.staff_id
        WHERE a.user_id = ?
        ORDER BY a.appointment_datetime DESC
    ");
    $stmt->execute([$userId]);
    $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $appointments = [];
    $errorMsg = "Error fetching appointments: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="/salonsystem/assets/css/customermyappointments.css?v=<?php echo time(); ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<title>My Appointments | Vika de Luxe</title>
<style>
    /* --- NEW CARD STYLES --- */
    .appointment-list {
        display: flex;
        flex-direction: column;
        gap: 20px;
        margin-top: 20px;
    }

    .appt-card {
        background: white;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        border: 1px solid #ffe4e6;
        position: relative;
        transition: transform 0.2s;
    }

    .appt-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 20px rgba(255, 78, 151, 0.15);
    }

    .appt-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 15px;
        padding-bottom: 10px;
        border-bottom: 1px solid #f0f0f0;
    }

    .appt-service {
        font-size: 1.2rem;
        font-weight: 700;
        color: #333;
        margin: 0;
    }

    .appt-price {
        font-weight: 600;
        color: #ff4e97;
    }

    .appt-details p {
        margin: 8px 0;
        color: #555;
        font-size: 0.95rem;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .appt-details i {
        width: 20px;
        text-align: center;
        color: #ff4e97;
    }

    /* Status Badges */
    .status-badge {
        display: inline-block;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 0.8rem;
        font-weight: 700;
        text-transform: uppercase;
        margin-top: 5px;
    }
    .status-pending { background: #fff3cd; color: #856404; }
    .status-confirmed { background: #d4edda; color: #155724; }
    .status-completed { background: #d1ecf1; color: #0c5460; }
    .status-cancelled { background: #f8d7da; color: #721c24; }
    .status-cancellation_requested { background: #ffeeba; color: #856404; border: 1px solid #ffc107; }

    /* Action Buttons Footer */
    .appt-actions {
        display: flex;
        gap: 10px;
        margin-top: 15px;
        padding-top: 15px;
        border-top: 1px solid #f0f0f0;
    }

    .btn-action {
        flex: 1;
        padding: 10px;
        border-radius: 8px;
        border: none;
        font-weight: 600;
        cursor: pointer;
        text-align: center;
        transition: background 0.2s;
        font-size: 0.9rem;
    }

    .btn-reschedule {
        background-color: #e3f2fd;
        color: #0d47a1;
    }
    .btn-reschedule:hover { background-color: #bbdefb; }

    .btn-cancel {
        background-color: #ffebee;
        color: #c62828;
    }
    .btn-cancel:hover { background-color: #ffcdd2; }

    /* Modal Styles (Same as before) */
    .modal { display: none; position: fixed; z-index: 99999; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); align-items: center; justify-content: center; }
    .modal-content { background-color: white; padding: 30px; border-radius: 12px; width: 90%; max-width: 400px; text-align: center; box-shadow: 0 10px 25px rgba(0,0,0,0.2); }
    .modal h3 { margin-top: 0; color: #ff4e97; }
    .modal textarea, .modal input { width: 100%; padding: 10px; margin: 10px 0; border: 1px solid #ccc; border-radius: 6px; font-family: inherit; }
    .modal-btns { display: flex; gap: 10px; justify-content: center; margin-top: 15px; }
    .btn-confirm { background: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; }
    .btn-request { background: #dc3545; color: white; padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; }
    .btn-close { background: #6c757d; color: white; padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; }
    
    /* Messages */
    .message { padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; font-weight: 600; }
    .message.success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
    .message.error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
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
            <a href="/salonsystem/views/users/customerbookappointment.php">Book Appointment</a>
            
            <a href="/salonsystem/views/users/customermyappointments.php" class="active">My Appointments</a>
            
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
        <h1 style="text-align:center; color:#ff4e97; margin-bottom:30px;">My Appointments</h1>

        <?php if ($successMsg): ?>
            <div class="message success"><?= htmlspecialchars($successMsg) ?></div>
        <?php endif; ?>
        <?php if ($errorMsg): ?>
            <div class="message error"><?= htmlspecialchars($errorMsg) ?></div>
        <?php endif; ?>

        <div class="appointment-list">
            <?php if (empty($appointments)): ?>
                <div class="appt-card" style="text-align:center; color:#888; font-style:italic;">
                    <p>You have no appointments booked yet.</p>
                    <a href="/salonsystem/views/users/customerbookappointment.php" style="display:inline-block; margin-top:10px; color:#ff4e97; font-weight:bold; text-decoration:none;">Book Now &rarr;</a>
                </div>
            <?php else: ?>
                <?php foreach ($appointments as $appt): 
                    $status = strtolower($appt['status']);
                    $displayStatus = ucfirst(str_replace('_', ' ', $status));
                    // Handle special status display
                    if ($status == 'cancellation_requested') $displayStatus = 'Request Pending';
                ?>
                <div class="appt-card">
                    <div class="appt-header">
                        <div>
                            <h3 class="appt-service"><?= htmlspecialchars($appt['service_name']) ?></h3>
                            <span class="status-badge status-<?= $status ?>">
                                <?= $displayStatus ?>
                            </span>
                        </div>
                        <div class="appt-price">₱<?= number_format($appt['price'], 0) ?></div>
                    </div>

                    <div class="appt-details">
                        <p><i class="far fa-calendar-alt"></i> <?= date('F d, Y', strtotime($appt['appointment_datetime'])) ?></p>
                        <p><i class="far fa-clock"></i> <?= date('h:i A', strtotime($appt['appointment_datetime'])) ?> (<?= $appt['duration_minutes'] ?> mins)</p>
                        <p><i class="far fa-user"></i> <?= htmlspecialchars($appt['staff_first'] . ' ' . $appt['staff_last'] ?? 'Any Staff') ?></p>
                    </div>

                    <?php if (in_array($status, ['pending', 'confirmed'])): ?>
                    <div class="appt-actions">
                        <button onclick="openRescheduleModal(<?= $appt['appointment_id'] ?>)" class="btn-action btn-reschedule">
                            <i class="fas fa-calendar-day"></i> Reschedule
                        </button>
                        <button onclick="openCancelModal(<?= $appt['appointment_id'] ?>)" class="btn-action btn-cancel">
                            <i class="fas fa-times-circle"></i> Cancel
                        </button>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div id="rescheduleModal" class="modal">
        <div class="modal-content">
            <h3>Reschedule Appointment</h3>
            <p>Select a new date and time:</p>
            <form method="POST" action="customermyappointments.php">
                <input type="hidden" id="modal_reschedule_id" name="reschedule_id" value="">
                <input type="datetime-local" name="new_datetime" required>
                <div class="modal-btns">
                    <button type="submit" class="btn-confirm">Confirm</button>
                    <button type="button" class="btn-close" onclick="closeRescheduleModal()">Close</button>
                </div>
            </form>
        </div>
    </div>

    <div id="cancelModal" class="modal">
        <div class="modal-content">
            <h3 style="color: #dc3545;">Request Cancellation</h3>
            <p>Please tell us why you want to cancel:</p>
            <form method="POST" action="customermyappointments.php">
                <input type="hidden" id="modal_cancel_id" name="cancel_id" value="">
                <textarea name="cancel_reason" rows="3" placeholder="Type your reason here..." required></textarea>
                <div class="modal-btns">
                    <button type="submit" class="btn-request">Submit Request</button>
                    <button type="button" class="btn-close" onclick="closeCancelModal()">Go Back</button>
                </div>
            </form>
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

        // --- RESCHEDULE MODAL LOGIC ---
        function openRescheduleModal(id) {
            document.getElementById('modal_reschedule_id').value = id;
            document.getElementById('rescheduleModal').style.display = "flex";
        }
        function closeRescheduleModal() {
            document.getElementById('rescheduleModal').style.display = "none";
        }

        // --- CANCEL MODAL LOGIC ---
        function openCancelModal(id) {
            document.getElementById('modal_cancel_id').value = id;
            document.querySelector('textarea[name="cancel_reason"]').value = "";
            document.getElementById('cancelModal').style.display = "flex";
        }
        function closeCancelModal() {
            document.getElementById('cancelModal').style.display = "none";
        }

        // --- CLICK OUTSIDE TO CLOSE ---
        window.onclick = function(event) {
            if (event.target == document.getElementById("rescheduleModal")) closeRescheduleModal();
            if (event.target == document.getElementById("cancelModal")) closeCancelModal();
        }
    </script>
</body>
</html>