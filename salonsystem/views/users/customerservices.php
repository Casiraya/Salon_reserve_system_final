<?php
session_start();
require_once "../../config/database.php";

// LOGOUT handler
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_unset();
    session_destroy();
    header("Location: /salonsystem/views/login.php");
    exit;
}

// ensure logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: /salonsystem/views/login.php");
    exit;
}

$userName = htmlspecialchars($_SESSION['user_name'] ?? 'Customer');

// --- FETCH NOTIFICATION COUNT ---
$unreadCount = 0;
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$_SESSION['user_id']]);
    $unreadCount = $stmt->fetchColumn();
} catch (PDOException $e) {
    $unreadCount = 0;
}

// Input from user
$searchService = trim($_GET['search_service'] ?? '');
$categoryFilter = trim($_GET['category_filter'] ?? '');

// Staff Filters
$searchStaff = trim($_GET['search_staff'] ?? '');
$staffStatus = trim($_GET['staff_status'] ?? '');
$specializationFilter = trim($_GET['specialization_filter'] ?? '');

// --- Build services query ---
$servicesQuery = "SELECT * FROM services WHERE 1=1";
$servicesParams = [];

if ($searchService !== '') {
    $servicesQuery .= " AND LOWER(service_name) LIKE ?";
    $servicesParams[] = '%' . strtolower($searchService) . '%';
}

if ($categoryFilter !== '') {
    $cf = strtolower($categoryFilter);
    if (in_array($cf, ['hair','hair care'])) $servicesParams[] = 'hair%';
    elseif (in_array($cf, ['nails','nail care'])) $servicesParams[] = 'nail%';
    elseif (in_array($cf, ['skin','skin care'])) $servicesParams[] = 'skin%';
    $servicesQuery .= " AND LOWER(category) LIKE ?";
}

$servicesQuery .= " ORDER BY service_name ASC";
$stmt = $pdo->prepare($servicesQuery);
$stmt->execute($servicesParams);
$services = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --- Fetch staff ---
$staffQuery = "SELECT s.staff_id, s.first_name, s.last_name, s.status, s.phone, sp.specialization_name
               FROM staff s
               LEFT JOIN specializations sp ON s.specialization_id = sp.specialization_id
               WHERE 1=1";
$staffParams = [];

if ($searchStaff !== '') {
    $staffQuery .= " AND (LOWER(s.first_name) LIKE ? OR LOWER(s.last_name) LIKE ?)";
    $staffParams[] = '%' . strtolower($searchStaff) . '%';
    $staffParams[] = '%' . strtolower($searchStaff) . '%';
}

if ($staffStatus !== '') {
    $staffQuery .= " AND s.status = ?";
    $staffParams[] = $staffStatus;
}

if ($specializationFilter !== '') {
    $staffQuery .= " AND sp.specialization_name LIKE ?";
    $staffParams[] = '%' . $specializationFilter . '%';
}

$staffQuery .= " ORDER BY s.first_name";
$stmt = $pdo->prepare($staffQuery);
$stmt->execute($staffParams);
$staff = $stmt->fetchAll(PDO::FETCH_ASSOC);

$bookUrl = "/salonsystem/views/users/customerbookappointment.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Services | Vika de Luxe</title>
<link rel="stylesheet" href="/salonsystem/assets/css/customerservices.css?v=<?php echo time(); ?>">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

<style>
    /* --- CARD GRID LAYOUT (Shared) --- */
    .grid-container {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 25px;
        margin-top: 20px;
        margin-bottom: 40px;
    }

    /* --- SERVICE CARD STYLES --- */
    .service-card {
        background: white;
        border-radius: 15px;
        overflow: hidden;
        box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        border: 1px solid #ffe4e6;
        display: flex;
        flex-direction: column;
    }
    .service-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(255, 78, 151, 0.15);
    }
    .card-img-container {
        height: 180px;
        width: 100%;
        position: relative;
        overflow: hidden;
        background-color: #fff0f5;
    }
    .card-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.5s ease;
    }
    .service-card:hover .card-img { transform: scale(1.05); }
    .card-price {
        position: absolute; bottom: 10px; right: 10px;
        background: rgba(255, 255, 255, 0.95);
        color: #ff4e97; font-weight: bold;
        padding: 5px 12px; border-radius: 20px; font-size: 0.95rem;
        box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }
    .card-content {
        padding: 20px;
        display: flex; flex-direction: column; flex-grow: 1; text-align: left;
    }
    .card-content h3 {
        margin: 0 0 5px 0; color: #333; font-size: 1.2rem; font-weight: 700;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    .card-meta {
        color: #777; font-size: 0.9rem; margin-bottom: 15px; flex-grow: 1;
    }
    .btn-book-card {
        background: linear-gradient(135deg, #ff4e97 0%, #ff8eb4 100%);
        color: white; text-align: center; padding: 10px; border-radius: 8px;
        text-decoration: none; font-weight: 600; transition: opacity 0.2s;
        border: none; display: block;
    }
    .btn-book-card:hover { opacity: 0.9; color: white; transform: translateY(-1px); }
    .no-img-placeholder {
        display: flex; align-items: center; justify-content: center;
        height: 100%; color: #aaa; font-weight: 500; background: #fff0f5;
    }

    /* --- STAFF CARD STYLES (NEW) --- */
    .staff-card {
        background: white;
        border-radius: 12px;
        padding: 20px;
        border: 1px solid #ffe4e6;
        box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        display: flex;
        flex-direction: column;
        position: relative;
    }
    .staff-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 20px rgba(255, 78, 151, 0.15);
        border-color: #ffb6d5;
    }
    .staff-header {
        display: flex;
        align-items: center;
        margin-bottom: 15px;
        border-bottom: 1px solid #f0f0f0;
        padding-bottom: 10px;
        gap: 15px;
    }
    .staff-avatar {
        width: 50px; height: 50px;
        background: #fff0f5;
        color: #ff4e97;
        border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.5rem;
    }
    .staff-info h3 {
        margin: 0; font-size: 1.1rem; color: #333; font-weight: 700;
    }
    .staff-role {
        font-size: 0.9rem; color: #777; margin-top: 2px;
    }
    .staff-body p {
        margin: 8px 0; font-size: 0.95rem; color: #555;
        display: flex; align-items: center; gap: 10px;
    }
    .staff-body i { width: 20px; text-align: center; color: #ff4e97; }
    
    /* Status Badge */
    .status-badge {
        position: absolute; top: 15px; right: 15px;
        font-size: 0.75rem; font-weight: 700;
        padding: 4px 10px; border-radius: 20px;
        text-transform: uppercase;
    }
    .status-active { background-color: #d4edda; color: #155724; }
    .status-inactive { background-color: #f8d7da; color: #721c24; }

    /* No items found container */
    .no-items {
        grid-column: 1 / -1; /* Span full width */
        text-align: center; padding: 30px;
        background: white; border-radius: 10px;
        color: #777; border: 1px solid #eee;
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
            <a href="/salonsystem/views/users/customerservices.php" class="active">Services</a>
            <a href="/salonsystem/views/users/customerbookappointment.php">Book Appointment</a>
            <a href="/salonsystem/views/users/customermyappointments.php">My Appointments</a>
            <a href="/salonsystem/views/users/customerprofile.php">Profile</a>
            <a href="/salonsystem/views/users/customercontact.php">Contact</a>
            
            <a href="/salonsystem/views/users/customernotification.php">
                Notifications 
                <?php if ($unreadCount > 0): ?>
                    <span class="notif-badge"><?php echo $unreadCount; ?></span>
                <?php endif; ?>
            </a>
            
            <hr>
            <a href="?action=logout" class="logout-link">Logout</a>
        </div>
    </div>

    <div class="page-container">
        <h1>Available Services</h1>
        <form method="GET" class="filter-form" action="customerservices.php">
            <input type="text" name="search_service" placeholder="Search service..." value="<?= htmlspecialchars($searchService) ?>">
            <select name="category_filter">
                <option value="">All Categories</option>
                <option value="hair" <?= strtolower($categoryFilter) === 'hair' ? 'selected' : '' ?>>Hair Care</option>
                <option value="nails" <?= strtolower($categoryFilter) === 'nails' ? 'selected' : '' ?>>Nail Care</option>
                <option value="skin" <?= strtolower($categoryFilter) === 'skin' ? 'selected' : '' ?>>Skin Care</option>
            </select>
            <button type="submit">Filter</button>
            <a href="customerservices.php" class="reset-btn">Reset</a>
        </form>

        <div class="grid-container">
            <?php if (!empty($services)): ?>
                <?php foreach ($services as $s): ?>
                    <div class="service-card">
                        <div class="card-img-container">
                            <?php 
                                $dbImage = $s['image_path'] ?? ''; 
                                if (!empty($dbImage)) {
                                    $cleanFilename = basename($dbImage);
                                    $finalPath = "/salonsystem/assets/img/services/" . $cleanFilename;
                                    $cacheBuster = "?v=" . time();
                                    
                                    echo '<img src="' . htmlspecialchars($finalPath . $cacheBuster) . '" 
                                          alt="' . htmlspecialchars($s['service_name']) . '" 
                                          class="card-img"
                                          onerror="this.style.display=\'none\'; this.nextElementSibling.style.display=\'flex\';">';
                                    echo '<div class="no-img-placeholder" style="display:none;">No Image</div>';
                                } else {
                                    echo '<div class="no-img-placeholder">No Image</div>';
                                }
                            ?>
                            <div class="card-price">₱<?= number_format($s['price'], 0) ?></div>
                        </div>
                        
                        <div class="card-content">
                            <h3><?= htmlspecialchars($s['service_name']) ?></h3>
                            <div class="card-meta">
                                <?= htmlspecialchars($s['category'] ?? 'General') ?> • <?= htmlspecialchars($s['duration_minutes']) ?> mins
                            </div>
                            <a href="<?= $bookUrl ?>?service_id=<?= $s['service_id'] ?>" class="btn-book-card">Book Now</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-items">No services found matching your filters.</div>
            <?php endif; ?>
        </div>

        <h1>Available Staff</h1>
        <form method="GET" class="filter-form" action="customerservices.php">
            <input type="text" name="search_staff" placeholder="Search staff..." value="<?= htmlspecialchars($searchStaff) ?>">
            
            <select name="staff_status">
                <option value="">All Status</option>
                <option value="active" <?= strtolower($staffStatus) === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= strtolower($staffStatus) === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>

            <select name="specialization_filter">
                <option value="">All Specializations</option>
                <option value="Hair" <?= stripos($specializationFilter, 'Hair') !== false ? 'selected' : '' ?>>Hair Specialist</option>
                <option value="Nail" <?= stripos($specializationFilter, 'Nail') !== false ? 'selected' : '' ?>>Nail Specialist</option>
                <option value="Skin" <?= stripos($specializationFilter, 'Skin') !== false ? 'selected' : '' ?>>Skin Specialist</option>
            </select>

            <button type="submit">Filter</button>
            <a href="customerservices.php" class="reset-btn">Reset</a>
        </form>

        <div class="grid-container">
            <?php if (!empty($staff)): ?>
                <?php foreach ($staff as $st): ?>
                    <div class="staff-card">
                        <span class="status-badge status-<?= htmlspecialchars($st['status'] ?? 'inactive') ?>">
                            <?= htmlspecialchars($st['status'] ?? 'inactive') ?>
                        </span>

                        <div class="staff-header">
                            <div class="staff-avatar">
                                <i class="fas fa-user"></i>
                            </div>
                            <div class="staff-info">
                                <h3><?= htmlspecialchars($st['first_name'] . ' ' . $st['last_name']) ?></h3>
                                <div class="staff-role"><?= htmlspecialchars($st['specialization_name'] ?? 'General Staff') ?></div>
                            </div>
                        </div>

                        <div class="staff-body">
                            <p><i class="fas fa-phone-alt"></i> <?= htmlspecialchars($st['phone'] ?? 'No contact info') ?></p>
                            <p><i class="fas fa-star"></i> Top Specialist</p>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-items">No staff available matching your filters.</div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        /* ================= SIDEBAR LOGIC ================= */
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

        /* ================= SCROLL POSITION KEEPER ================= */
        document.addEventListener("DOMContentLoaded", function() {
            var scrollPos = sessionStorage.getItem("scrollPos");
            if (scrollPos) {
                window.scrollTo(0, scrollPos);
                sessionStorage.removeItem("scrollPos");
            }
        });

        document.querySelectorAll("form").forEach(form => {
            form.addEventListener("submit", function() {
                sessionStorage.setItem("scrollPos", window.scrollY);
            });
        });

        document.querySelectorAll(".reset-btn").forEach(btn => {
            btn.addEventListener("click", function() {
                sessionStorage.setItem("scrollPos", window.scrollY);
            });
        });
    </script>
</body>
</html>