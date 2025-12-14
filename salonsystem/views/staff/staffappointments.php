<?php
session_start();
require_once "../../config/database.php";

// Prevent caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

// Redirect if not staff
if (!isset($_SESSION['staff_id']) || $_SESSION['role'] !== 'staff') {
    header("Location: /salonsystem/views/login.php");
    exit;
}

$staff_id = $_SESSION['staff_id'];
$staffName = htmlspecialchars($_SESSION['staff_name']);
$errors = [];
$success = "";

// --- 1. FETCH COUNTS FOR NOTIFICATIONS & RED DOT ---
$unreadCount = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM staff_notifications WHERE staff_id = ? AND is_read = 0");
    $stmt->execute([$staff_id]);
    $unreadCount = $stmt->fetchColumn();
} catch (PDOException $e) { $unreadCount = 0; }

$pendingApptCount = 0;
try {
    $stmtPending = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE staff_id = ? AND status IN ('pending', 'cancellation_requested')");
    $stmtPending->execute([$staff_id]);
    $pendingApptCount = $stmtPending->fetchColumn();
} catch (PDOException $e) { $pendingApptCount = 0; }

// --- 2. HANDLE ACTIONS (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $appointment_id = $_POST['appointment_id'] ?? '';
    $action = $_POST['action'] ?? '';

    if ($appointment_id && $action) {
        try {
            // Fetch appointment details
            $stmt = $pdo->prepare("SELECT u.user_id, u.first_name, u.last_name, s.service_name, s.price, a.appointment_datetime 
                                   FROM appointments a 
                                   JOIN users u ON a.user_id = u.user_id
                                   JOIN services s ON a.service_id = s.service_id
                                   WHERE a.appointment_id = ? AND a.staff_id = ?");
            $stmt->execute([$appointment_id, $staff_id]);
            $apptDetails = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$apptDetails) throw new Exception("Appointment not found.");

            $serviceName = $apptDetails['service_name'];
            $servicePrice = $apptDetails['price'];
            $notifMessage = "";

            if ($action === 'complete') {
                $stmt = $pdo->prepare("UPDATE appointments SET status='completed' WHERE appointment_id = ?");
                $stmt->execute([$appointment_id]);
                $success = "Appointment marked as Completed.";
                $notifMessage = "Your appointment for $serviceName has been marked as Completed.";
                
                // Revenue
                $stmt_rev = $pdo->prepare("INSERT INTO revenue (appointment_id, amount) VALUES (?, ?)");
                $stmt_rev->execute([$appointment_id, $servicePrice]);

            } elseif ($action === 'confirm') {
                $stmt = $pdo->prepare("UPDATE appointments SET status='confirmed' WHERE appointment_id = ?");
                $stmt->execute([$appointment_id]);
                $success = "Appointment marked as Confirmed.";
                $notifMessage = "Your appointment for $serviceName has been Confirmed.";

            } elseif ($action === 'cancel') {
                $stmt = $pdo->prepare("UPDATE appointments SET status='cancelled' WHERE appointment_id = ?");
                $stmt->execute([$appointment_id]);
                $success = "Appointment canceled.";
                $notifMessage = "Your appointment for $serviceName has been Canceled by staff.";

            } elseif ($action === 'reschedule') {
                $new_datetime = $_POST['new_datetime'] ?? '';
                if ($new_datetime) {
                    $stmt = $pdo->prepare("UPDATE appointments SET appointment_datetime = ?, status='confirmed' WHERE appointment_id = ?");
                    $stmt->execute([$new_datetime, $appointment_id]);
                    $success = "Appointment rescheduled.";
                    $notifMessage = "Your appointment for $serviceName has been rescheduled to " . date('M d, h:i A', strtotime($new_datetime));
                } else {
                    $errors[] = "Please provide a new date.";
                }

            } elseif ($action === 'approve_cancel') {
                $stmt = $pdo->prepare("UPDATE appointments SET status='cancelled' WHERE appointment_id = ?");
                $stmt->execute([$appointment_id]);
                $success = "Cancellation request APPROVED.";
                $notifMessage = "Your cancellation request for $serviceName was APPROVED.";

            } elseif ($action === 'reject_cancel') {
                $stmt = $pdo->prepare("UPDATE appointments SET status='confirmed', cancel_reason = NULL WHERE appointment_id = ?");
                $stmt->execute([$appointment_id]);
                $success = "Cancellation request REJECTED.";
                $notifMessage = "Your cancellation request for $serviceName was REJECTED.";
            }

            // Notify User
            if ($notifMessage) {
                $stmt = $pdo->prepare("INSERT INTO notifications (user_id, message, type, is_read, created_at) VALUES (?, ?, 'Appointment', 0, NOW())");
                $stmt->execute([$apptDetails['user_id'], $notifMessage]);
            }
            
            header("Location: staffappointments.php");
            exit;

        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        } catch (Exception $e) {
            $errors[] = $e->getMessage();
        }
    }
}

// ===== FETCH APPOINTMENTS =====
$search_customer = isset($_GET['search_customer']) ? trim($_GET['search_customer']) : '';
$search_service = isset($_GET['search_service']) ? trim($_GET['search_service']) : '';
$filter_date = isset($_GET['filter_date']) ? trim($_GET['filter_date']) : '';
$filter_status = isset($_GET['filter_status']) ? trim($_GET['filter_status']) : '';

$sql = "
    SELECT a.appointment_id, a.user_id, u.first_name, u.last_name, s.service_name, 
           a.status, a.appointment_datetime, a.cancel_reason
    FROM appointments a
    JOIN users u ON a.user_id = u.user_id
    JOIN services s ON a.service_id = s.service_id
    WHERE a.staff_id = :staff_id
";

$params = ['staff_id' => $staff_id];

if (!empty($search_customer)) {
    $sql .= " AND (u.first_name LIKE :customer OR u.last_name LIKE :customer)";
    $params['customer'] = "%$search_customer%";
}
if (!empty($search_service)) {
    $sql .= " AND s.service_name LIKE :service";
    $params['service'] = "%$search_service%";
}
if (!empty($filter_date)) {
    $sql .= " AND DATE(a.appointment_datetime) = :filter_date";
    $params['filter_date'] = $filter_date;
}
if (!empty($filter_status)) {
    if ($filter_status === 'active') {
        $sql .= " AND a.status IN ('pending', 'confirmed')";
    } else {
        $sql .= " AND a.status = :status";
        $params['status'] = strtolower($filter_status); 
    }
}

$sql .= " ORDER BY a.appointment_id DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $appointments = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Staff Appointments | Vika de Luxe</title>
<link rel="stylesheet" href="/salonsystem/assets/css/staffappointments.css?v=<?php echo time(); ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<style>
    .notif-badge {
        background-color: #dc3545;
        color: white;
        border-radius: 50%;
        padding: 2px 6px;
        font-size: 0.75rem;
        font-weight: bold;
        margin-left: 8px;
        vertical-align: middle;
        display: inline-block;
        min-width: 18px;
        text-align: center;
        line-height: 1.2;
    }
</style>
</head>
<body>

<nav class="navbar">
    <div class="brand">
        <span class="menu-btn" onclick="openNav()">&#9776;</span>
        <img src="/salonsystem/assets/img/logo_salon-removebg-preview.png" alt="Logo" class="logo">
        <h2 class="name">Staff Dashboard</h2>
    </div>
</nav>

<div id="mySidenav" class="sidenav">
    <a href="javascript:void(0)" class="closebtn" onclick="closeNav()">&times;</a>
    <div class="sidenav-content">
        <div class="user-info">Hello, <?= $staffName ?></div>
        <hr>
        <a href="/salonsystem/views/staff/staffpage.php">Dashboard</a>
        <a href="/salonsystem/views/staff/staffappointments.php" class="active">
            Appointments
            <?php if ($pendingApptCount > 0): ?>
                <span class="notif-badge"><?= $pendingApptCount ?></span>
            <?php endif; ?>
        </a>
        <a href="/salonsystem/views/staff/staffcustomers.php">Customers</a>
        <a href="/salonsystem/views/staff/staffservices.php">Services</a>
        <hr>
        <a href="/salonsystem/controllers/authController.php?a=logout" class="logout-link">Logout</a>
    </div>
</div>

<div class="page-container">
    <h1>Appointments</h1>

    <?php if(!empty($errors)): ?>
        <div class="error-message">
            <?php foreach($errors as $err) echo $err . "<br>"; ?>
        </div>
    <?php endif; ?>

    <?php if($success): ?>
        <div class="success-message"><?= $success ?></div>
    <?php endif; ?>

    <div class="filter-section">
        <form method="GET" class="filter-form">
            <div class="filter-group">
                <label for="search_customer">Customer Name</label>
                <input type="text" name="search_customer" id="search_customer" placeholder="e.g. John" value="<?= htmlspecialchars($search_customer) ?>">
            </div>
            <div class="filter-group">
                <label for="search_service">Service</label>
                <input type="text" name="search_service" id="search_service" placeholder="e.g. Haircut" value="<?= htmlspecialchars($search_service) ?>">
            </div>
            <div class="filter-group">
                <label for="filter_date">Date</label>
                <input type="date" name="filter_date" id="filter_date" value="<?= htmlspecialchars($filter_date) ?>">
            </div>
            <div class="filter-group">
                <label for="filter_status">Status</label>
                <select name="filter_status" id="filter_status">
                    <option value="">All Statuses</option>
                    <option value="active" <?= $filter_status === 'active' ? 'selected' : '' ?>>Active (Pending/Confirmed)</option>
                    <option value="completed" <?= $filter_status === 'completed' ? 'selected' : '' ?>>Completed</option>
                    <option value="cancelled" <?= $filter_status === 'cancelled' ? 'selected' : '' ?>>Canceled</option>
                    <option value="cancellation_requested" <?= $filter_status === 'cancellation_requested' ? 'selected' : '' ?>>Requests</option>
                </select>
            </div>
            <button type="submit" class="btn-filter">Search</button>
            <a href="staffappointments.php" class="btn-reset">Reset</a>
        </form>
    </div>

    <?php if (!empty($appointments)): ?>
        <table border="1" cellspacing="0" cellpadding="5">
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Service</th>
                    <th>Date & Time</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($appointments as $appt): ?>
                <?php $status = strtolower($appt['status']); ?>
                <tr>
                    <td><?= htmlspecialchars($appt['first_name'] . ' ' . $appt['last_name']) ?></td>
                    <td><?= htmlspecialchars($appt['service_name']) ?></td>
                    <td><?= date('M d, Y h:i A', strtotime($appt['appointment_datetime'])) ?></td>
                    <td>
                        <?php if($status == 'cancellation_requested'): ?>
                            <span class="status cancellation_requested" style="color:#e67e22; font-weight:bold;">Request Pending</span>
                        <?php else: ?>
                            <span class="status <?= $status ?>"><?= ucfirst($appt['status']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if($status === 'cancellation_requested'): ?>
                            <button class="btn-view-req" onclick="openReqModal(
                                <?= $appt['appointment_id'] ?>, 
                                '<?= htmlspecialchars($appt['first_name'] . ' ' . $appt['last_name']) ?>', 
                                '<?= htmlspecialchars(addslashes($appt['cancel_reason'])) ?>'
                            )">
                                <i class="fa fa-exclamation-circle"></i> View Request
                            </button>

                        <?php elseif($status === 'pending'): ?>
                            <div class="action-container">
                                <button onclick="toggleDropdown(this)" class="btn-action">
                                    Action <i class="fa fa-caret-down"></i>
                                </button>
                                <div class="dropdown-content">
                                    <form method="POST">
                                        <input type="hidden" name="appointment_id" value="<?= $appt['appointment_id'] ?>">
                                        <button type="submit" name="action" value="confirm" class="action-complete">
                                            <i class="fa fa-check"></i> Confirm
                                        </button>
                                    </form>
                                    <button type="button" class="action-cancel" onclick="openStaffCancelModal(<?= $appt['appointment_id'] ?>)">
                                        <i class="fa fa-times"></i> Cancel
                                    </button>
                                </div>
                            </div>

                        <?php elseif($status === 'confirmed'): ?>
                            <div class="action-container">
                                <button onclick="toggleDropdown(this)" class="btn-action">
                                    Action <i class="fa fa-caret-down"></i>
                                </button>
                                <div class="dropdown-content">
                                    <button type="button" class="action-complete" onclick="openConfirmCompleteModal(<?= $appt['appointment_id'] ?>)">
                                        <i class="fa fa-check-circle"></i> Mark Completed
                                    </button>
                                    <button type="button" class="action-reschedule" onclick="openRescheduleModal(<?= $appt['appointment_id'] ?>)">
                                        <i class="fa fa-calendar"></i> Reschedule
                                    </button>
                                    <button type="button" class="action-cancel" onclick="openStaffCancelModal(<?= $appt['appointment_id'] ?>)">
                                        <i class="fa fa-times"></i> Cancel
                                    </button>
                                </div>
                            </div>
                        <?php else: ?>
                            <span style="color:#888;">-</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p style="text-align:center; padding:20px;">No appointments found.</p>
    <?php endif; ?>
</div>

<div id="rescheduleModal" class="modal">
    <div class="modal-content">
        <h3>Reschedule Appointment</h3>
        <p>Select a new date and time for this appointment:</p>
        <form method="POST">
            <input type="hidden" id="reschedule_appt_id" name="appointment_id" value="">
            <input type="datetime-local" name="new_datetime" required>
            <div class="modal-btns">
                <button type="submit" name="action" value="reschedule" class="btn-confirm">Save Change</button>
                <button type="button" class="btn-close" onclick="closeRescheduleModal()">Close</button>
            </div>
        </form>
    </div>
</div>

<div id="staffCancelModal" class="modal">
    <div class="modal-content">
        <h3 style="color:#dc3545;">Confirm Cancellation</h3>
        <p>Are you sure you want to cancel this appointment?</p>
        <p style="font-size:0.9rem; color:#666;">This action cannot be undone.</p>
        <form method="POST">
            <input type="hidden" id="cancel_appt_id" name="appointment_id" value="">
            <div class="modal-btns">
                <button type="submit" name="action" value="cancel" class="btn-danger">Yes, Cancel It</button>
                <button type="button" class="btn-close" onclick="closeStaffCancelModal()">No, Keep It</button>
            </div>
        </form>
    </div>
</div>

<div id="reqModal" class="modal">
    <div class="modal-content">
        <h3 style="color:#e67e22;">Cancellation Request</h3>
        <p><strong>Customer:</strong> <span id="req_customer"></span></p>
        <div class="reason-box" id="req_reason"></div>
        
        <form method="POST" id="reqActionForm">
            <input type="hidden" name="appointment_id" id="req_appt_id" value="">
            <input type="hidden" name="action" id="req_action_input" value="">
        </form>

        <div class="modal-btns">
            <button type="button" class="btn-confirm" onclick="confirmApprove()">Approve</button>
            <button type="button" class="btn-danger" onclick="confirmReject()">Reject</button>
            <button type="button" class="btn-close" onclick="closeReqModal()">Close</button>
        </div>
    </div>
</div>

<div id="confirmCompleteModal" class="modal">
    <div class="modal-content">
        <h3 style="color:#28a745;">Complete Appointment</h3>
        <p>Mark this appointment as completed?</p>
        <form method="POST">
            <input type="hidden" id="complete_appt_id" name="appointment_id" value="">
            <div class="modal-btns">
                <button type="submit" name="action" value="complete" class="btn-confirm" style="background:#28a745;">Yes</button>
                <button type="button" class="btn-close" onclick="closeConfirmCompleteModal()">No</button>
            </div>
        </form>
    </div>
</div>

<div id="confirmApproveModal" class="modal">
    <div class="modal-content">
        <h3 style="color:#28a745;">Confirm Approval</h3>
        <p>Are you sure you want to <strong>APPROVE</strong> this cancellation request?</p>
        <div class="modal-btns">
            <button type="button" class="btn-confirm" onclick="submitReqAction('approve_cancel')">Yes, Approve</button>
            <button type="button" class="btn-close" onclick="closeConfirmApproveModal()">No</button>
        </div>
    </div>
</div>

<div id="confirmRejectModal" class="modal">
    <div class="modal-content">
        <h3 style="color:#dc3545;">Confirm Rejection</h3>
        <p>Are you sure you want to <strong>REJECT</strong> this cancellation request?</p>
        <div class="modal-btns">
            <button type="button" class="btn-danger" onclick="submitReqAction('reject_cancel')">Yes, Reject</button>
            <button type="button" class="btn-close" onclick="closeConfirmRejectModal()">No</button>
        </div>
    </div>
</div>

<script>
    function openNav() {
        var nav = document.getElementById("mySidenav");
        nav.style.width = (window.innerWidth <= 768) ? "100%" : "280px";
        nav.classList.add("active");
    }
    function closeNav() {
        var nav = document.getElementById("mySidenav");
        nav.style.width = "0";
        nav.classList.remove("active");
    }
    function toggleDropdown(btn) {
        var dropdowns = document.getElementsByClassName("dropdown-content");
        for (var i = 0; i < dropdowns.length; i++) {
            if (dropdowns[i] !== btn.nextElementSibling) {
                dropdowns[i].classList.remove('show');
            }
        }
        btn.nextElementSibling.classList.toggle("show");
    }
    
    // --- BASIC MODALS ---
    function openRescheduleModal(id) {
        document.getElementById('reschedule_appt_id').value = id;
        document.getElementById('rescheduleModal').style.display = "flex";
    }
    function closeRescheduleModal() {
        document.getElementById('rescheduleModal').style.display = "none";
    }
    function openStaffCancelModal(id) {
        document.getElementById('cancel_appt_id').value = id;
        document.getElementById('staffCancelModal').style.display = "flex";
    }
    function closeStaffCancelModal() {
        document.getElementById('staffCancelModal').style.display = "none";
    }
    function openConfirmCompleteModal(id) {
        document.getElementById('complete_appt_id').value = id;
        document.getElementById('confirmCompleteModal').style.display = 'flex';
    }
    function closeConfirmCompleteModal() {
        document.getElementById('confirmCompleteModal').style.display = 'none';
    }

    // --- REQUEST MODAL LOGIC ---
    function openReqModal(id, customerName, reason) {
        document.getElementById('req_appt_id').value = id;
        document.getElementById('req_customer').textContent = customerName;
        document.getElementById('req_reason').textContent = reason ? reason : "No reason provided.";
        document.getElementById('reqModal').style.display = 'flex';
    }
    function closeReqModal() {
        document.getElementById('reqModal').style.display = 'none';
    }

    // --- NEW CONFIRMATION LOGIC FOR REQUESTS ---
    function confirmApprove() {
        document.getElementById('reqModal').style.display = 'none';
        document.getElementById('confirmApproveModal').style.display = 'flex';
    }
    function closeConfirmApproveModal() {
        document.getElementById('confirmApproveModal').style.display = 'none';
        document.getElementById('reqModal').style.display = 'flex'; 
    }

    function confirmReject() {
        document.getElementById('reqModal').style.display = 'none';
        document.getElementById('confirmRejectModal').style.display = 'flex';
    }
    function closeConfirmRejectModal() {
        document.getElementById('confirmRejectModal').style.display = 'none';
        document.getElementById('reqModal').style.display = 'flex'; 
    }

    function submitReqAction(actionType) {
        document.getElementById('req_action_input').value = actionType;
        document.getElementById('reqActionForm').submit();
    }

    window.onclick = function(event) {
        if (!event.target.matches('.btn-action') && !event.target.matches('.btn-action *')) {
            var dropdowns = document.getElementsByClassName("dropdown-content");
            for (var i = 0; i < dropdowns.length; i++) {
                if (dropdowns[i].classList.contains('show')) {
                    dropdowns[i].classList.remove('show');
                }
            }
        }
        if (event.target == document.getElementById("rescheduleModal")) closeRescheduleModal();
        if (event.target == document.getElementById("staffCancelModal")) closeStaffCancelModal();
        if (event.target == document.getElementById("reqModal")) closeReqModal();
        if (event.target == document.getElementById("confirmCompleteModal")) closeConfirmCompleteModal();
        if (event.target == document.getElementById("confirmApproveModal")) closeConfirmApproveModal();
        if (event.target == document.getElementById("confirmRejectModal")) closeConfirmRejectModal();
    }
</script>
</body>
</html>