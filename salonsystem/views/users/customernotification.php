<?php
session_start();
require_once "../../config/database.php";

// 1. LOGOUT
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_unset();
    session_destroy();
    header("Location: /salonsystem/views/login.php");
    exit;
}

// 2. SECURITY
if (!isset($_SESSION['user_id'])) {
    header("Location: /salonsystem/views/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$userName = htmlspecialchars($_SESSION['user_name'] ?? 'Customer'); 

// 3. AJAX HANDLER
if (isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    // Mark Single Read
    if ($_POST['action'] === 'mark_read' && isset($_POST['id'])) {
        $notif_id = intval($_POST['id']);
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE notification_id = ? AND user_id = ?");
        $success = $stmt->execute([$notif_id, $user_id]);
        echo json_encode(['success' => $success]);
        exit;
    }

    // Mark All Read
    if ($_POST['action'] === 'mark_all_read') {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        $success = $stmt->execute([$user_id]);
        echo json_encode(['success' => $success]);
        exit;
    }
}

// 4. FETCH NOTIFICATION COUNT (RED DOT)
$unreadCount = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$user_id]);
    $unreadCount = $stmt->fetchColumn();
} catch (PDOException $e) {
    $unreadCount = 0;
}

// 5. FETCH NOTIFICATIONS
$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="/salonsystem/assets/css/customernotification.css?v=<?php echo time(); ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<title>Notifications | Vika de Luxe</title>
<style>
    /* --- FIXED HEADER STYLES --- */
    .notifications-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        padding: 0 5px; /* Slight padding alignment */
    }

    .page-title {
        font-size: 2rem;
        font-weight: 700;
        color: #ff4e97;
        margin: 0;
        font-family: Georgia, serif;
    }

    .btn-mark-all {
        background-color: #ff4e97;
        color: white;
        border: none;
        padding: 10px 18px;
        border-radius: 25px; /* Pill shape */
        cursor: pointer;
        font-weight: 600;
        font-size: 0.9rem;
        transition: all 0.3s ease;
        white-space: nowrap;
        box-shadow: 0 4px 10px rgba(255, 78, 151, 0.3);
    }

    .btn-mark-all:hover {
        background-color: #e04383;
        transform: translateY(-2px);
    }

    /* --- NEW NOTIFICATION CARD STYLES --- */
    .notification-list {
        display: flex;
        flex-direction: column;
        gap: 15px;
    }

    .notification-card {
        background: white;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        border: 1px solid #ffe4e6;
        display: flex;
        flex-direction: column;
        gap: 10px;
        transition: all 0.3s ease;
        position: relative;
    }

    /* Unread State: Pink border & slight background tint */
    .notification-card.unread {
        border-left: 6px solid #ff4e97;
        background-color: #fff9fc;
    }
    
    /* Read State: Grey border & faded */
    .notification-card.read {
        border-left: 6px solid #e0e0e0;
        opacity: 0.85;
    }

    .notif-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 5px;
    }

    .notif-type {
        font-size: 0.8rem;
        font-weight: 700;
        text-transform: uppercase;
        padding: 4px 10px;
        border-radius: 6px;
        letter-spacing: 0.5px;
    }
    
    /* Dynamic Type Colors */
    .type-appointment { background: #e3f2fd; color: #1565c0; }
    .type-promo { background: #fff3e0; color: #ef6c00; }
    .type-general { background: #f3e5f5; color: #7b1fa2; }

    .notif-date {
        font-size: 0.85rem;
        color: #888;
        display: flex;
        align-items: center;
        gap: 5px;
    }

    .notif-body {
        font-size: 1.05rem;
        color: #333;
        line-height: 1.5;
    }

    .notif-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 10px;
        padding-top: 12px;
        border-top: 1px solid #eee;
    }

    .status-text {
        font-size: 0.9rem;
        font-weight: 700;
    }
    .status-new { color: #ff4e97; }
    .status-read { color: #aaa; }

    /* "Mark as Read" Link Style */
    .btn-read-card {
        text-decoration: none;
        color: #ff4e97;
        font-weight: 600;
        font-size: 0.9rem;
        cursor: pointer;
        padding: 5px 10px;
        border-radius: 5px;
        transition: background 0.2s;
    }
    .btn-read-card:hover {
        background-color: #fff0f5;
    }

    /* Modal Styles */
    .modal { display: none; position: fixed; z-index: 99999; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); align-items: center; justify-content: center; animation: fadeIn 0.3s; }
    .modal-content { background-color: white; padding: 30px; border-radius: 15px; width: 90%; max-width: 400px; text-align: center; box-shadow: 0 10px 30px rgba(0,0,0,0.2); }
    .modal h3 { color: #ff4e97; margin-top: 0; margin-bottom: 15px; }
    .modal p { color: #666; margin-bottom: 25px; line-height: 1.5; }
    .modal-btns { display: flex; gap: 10px; justify-content: center; }
    .btn-confirm { background: #28a745; color: white; padding: 10px 24px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 1rem; }
    .btn-close { background: #6c757d; color: white; padding: 10px 24px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 1rem; }
    @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }

    /* Mobile Tweaks */
    @media (max-width: 480px) {
        .page-title { font-size: 1.6rem; }
        .btn-mark-all { padding: 8px 14px; font-size: 0.8rem; }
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
            <div class="user-info">Hello, <?php echo $userName; ?></div>
            <hr>
            <a href="/salonsystem/views/customerpage.php">Home</a>
            <a href="/salonsystem/views/users/customerservices.php">Services</a>
            <a href="/salonsystem/views/users/customerbookappointment.php">Book Appointment</a>
            <a href="/salonsystem/views/users/customermyappointments.php">My Appointments</a>
            <a href="/salonsystem/views/users/customerprofile.php">Profile</a>
            <a href="/salonsystem/views/users/customercontact.php">Contact</a>
            
            <a href="/salonsystem/views/users/customernotification.php" class="active">
                Notifications 
                <span id="sidebar-badge" style="background:red; color:white; padding:2px 6px; border-radius:50%; font-size:0.8rem; margin-left:5px; font-weight:bold; vertical-align: middle; display: <?php echo ($unreadCount > 0) ? 'inline-block' : 'none'; ?>;">
                    <?php echo $unreadCount; ?>
                </span>
            </a>
            
            <hr>
            <a href="?action=logout" class="logout-link">Logout</a>
        </div>
    </div>

    <div class="page-container">
        
        <div class="notifications-header">
            <h1 class="page-title">My Notifications</h1>
            <?php if ($unreadCount > 0): ?>
                <button onclick="openMarkAllModal()" class="btn-mark-all">Mark All as Read</button>
            <?php endif; ?>
        </div>

        <div class="notification-list">
            <?php if (empty($notifications)): ?>
                <div class="notification-card" style="text-align:center; padding: 40px; border-left: none;">
                    <p style="color:#888; font-style:italic; margin:0;">No notifications at the moment.</p>
                </div>
            <?php else: ?>
                <?php foreach ($notifications as $note): 
                    $cardClass = $note['is_read'] ? 'read' : 'unread';
                    $statusClass = $note['is_read'] ? 'status-read' : 'status-new';
                    $statusText = $note['is_read'] ? 'Read' : 'New';
                    // Generate specific class for type coloring
                    $typeClass = 'type-' . strtolower($note['type'] ?? 'general');
                ?>
                <div class="notification-card <?php echo $cardClass; ?>" id="card-<?php echo $note['notification_id']; ?>">
                    
                    <div class="notif-header">
                        <span class="notif-type <?php echo $typeClass; ?>">
                            <?php echo htmlspecialchars($note['type'] ?? 'General'); ?>
                        </span>
                        <span class="notif-date">
                            <i class="far fa-clock"></i> <?php echo date("M d, h:i A", strtotime($note['created_at'])); ?>
                        </span>
                    </div>
                    
                    <div class="notif-body">
                        <?php echo htmlspecialchars($note['message']); ?>
                    </div>

                    <div class="notif-footer">
                        <span class="status-text <?php echo $statusClass; ?>" id="status-<?php echo $note['notification_id']; ?>">
                            <?php echo $statusText; ?>
                        </span>
                        
                        <div id="action-<?php echo $note['notification_id']; ?>">
                            <?php if (!$note['is_read']): ?>
                                <a href="javascript:void(0)" onclick="markRead(<?php echo $note['notification_id']; ?>)" class="btn-read-card">
                                    <i class="fas fa-check"></i> Mark as Read
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div id="markAllModal" class="modal">
        <div class="modal-content">
            <h3>Mark All as Read</h3>
            <p>Are you sure you want to mark all notifications as read?</p>
            <div class="modal-btns">
                <button type="button" class="btn-confirm" onclick="submitMarkAll()">Yes, Mark All</button>
                <button type="button" class="btn-close" onclick="closeMarkAllModal()">Cancel</button>
            </div>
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

        // --- MARK ALL MODAL FUNCTIONS ---
        function openMarkAllModal() { document.getElementById('markAllModal').style.display = 'flex'; }
        function closeMarkAllModal() { document.getElementById('markAllModal').style.display = 'none'; }

        window.onclick = function(event) {
            var modal = document.getElementById('markAllModal');
            if (event.target == modal) { closeMarkAllModal(); }
        }

        // --- AJAX: SUBMIT MARK ALL ---
        function submitMarkAll() {
            const formData = new FormData();
            formData.append('action', 'mark_all_read');

            fetch('customernotification.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update all cards visually
                    document.querySelectorAll('.notification-card.unread').forEach(card => {
                        card.classList.remove('unread');
                        card.classList.add('read');
                        
                        // Update status text
                        const statusSpan = card.querySelector('.status-new');
                        if(statusSpan) {
                            statusSpan.className = 'status-text status-read';
                            statusSpan.textContent = 'Read';
                        }

                        // Remove action button
                        const actionDiv = card.querySelector('[id^="action-"]');
                        if(actionDiv) actionDiv.innerHTML = '';
                    });

                    // Hide main button and badge
                    const markAllBtn = document.querySelector('.btn-mark-all');
                    if(markAllBtn) markAllBtn.style.display = 'none';
                    
                    const badge = document.getElementById('sidebar-badge');
                    if(badge) badge.style.display = 'none';

                    closeMarkAllModal();
                }
            })
            .catch(error => console.error('Error:', error));
        }

        // --- AJAX: MARK SINGLE READ ---
        function markRead(id) {
            const formData = new FormData();
            formData.append('action', 'mark_read');
            formData.append('id', id);

            fetch('customernotification.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const card = document.getElementById('card-' + id);
                    if (card) {
                        card.classList.remove('unread');
                        card.classList.add('read');
                    }
                    
                    const statusSpan = document.getElementById('status-' + id);
                    if (statusSpan) {
                        statusSpan.className = 'status-text status-read';
                        statusSpan.textContent = 'Read';
                    }
                    
                    const actionDiv = document.getElementById('action-' + id);
                    if (actionDiv) actionDiv.innerHTML = '';

                    updateBadgeCount(-1);
                }
            })
            .catch(error => console.error('Error:', error));
        }

        function updateBadgeCount(change) {
            const badge = document.getElementById('sidebar-badge');
            if (badge) {
                let count = parseInt(badge.textContent) || 0;
                count += change;
                if (count <= 0) {
                    badge.style.display = 'none';
                    // Hide header button if count reaches 0
                    const markAllBtn = document.querySelector('.btn-mark-all');
                    if(markAllBtn) markAllBtn.style.display = 'none';
                } else {
                    badge.textContent = count;
                }
            }
        }
    </script>
</body>
</html>