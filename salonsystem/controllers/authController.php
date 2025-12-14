<?php
session_start();
require_once "../config/database.php";

$action = $_GET['a'] ?? '';

if ($action === 'register') {
    registerUser($pdo);
} elseif ($action === 'login') {
    loginUser($pdo);
} elseif ($action === 'logout') {
    logoutUser();
} else {
    die("Invalid action.");
}

/* ---------------------- REGISTER ---------------------- */
function registerUser($pdo) {
    $first = trim($_POST['first_name']);
    $last = trim($_POST['last_name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $pass = $_POST['password'];
    $rpass = $_POST['rpassword'];

    if ($pass !== $rpass) {
        die("Passwords do not match.");
    }

    $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        die("Email already registered.");
    }

    $hashed = password_hash($pass, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, phone, email, password) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$first, $last, $phone, $email, $hashed]);

    echo "Registration successful.";
}

/* ---------------------- LOGIN ---------------------- */
function loginUser($pdo) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // ----------------- Check Admin -----------------
    $stmt = $pdo->prepare("SELECT admin_id, email, password FROM admins WHERE email = ?");
    $stmt->execute([$email]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($admin && password_verify($password, $admin['password'])) {
        session_regenerate_id(true);
        $_SESSION['role'] = 'admin';
        $_SESSION['admin_id'] = $admin['admin_id'];
        $_SESSION['email'] = $admin['email'];

        header("Location: /salonsystem/views/admin/adminpage.php");
        exit;
    }

    // ----------------- Check Staff -----------------
    $stmt = $pdo->prepare("SELECT staff_id, email, password, first_name, last_name, status FROM staff WHERE email = ?");
    $stmt->execute([$email]);
    $staff = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($staff && password_verify($password, $staff['password'])) {
        if ($staff['status'] !== 'active') {
            header("Location: /salonsystem/views/login.php?error=" . urlencode("Account inactive. Contact admin."));
            exit;
        }

        session_regenerate_id(true);
        $_SESSION['role'] = 'staff';
        $_SESSION['staff_id'] = $staff['staff_id'];
        $_SESSION['staff_name'] = $staff['first_name'] . " " . $staff['last_name'];

        header("Location: /salonsystem/views/staff/staffpage.php");
        exit;
    }

    // ----------------- Check Customer -----------------
    $stmt = $pdo->prepare("SELECT user_id, first_name, last_name, password FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['role'] = 'customer';
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['user_name'] = $user['first_name'] . " " . $user['last_name'];

        header("Location: /salonsystem/views/customerpage.php");
        exit;
    }

    // If no match
    header("Location: /salonsystem/views/login.php?error=" . urlencode("Invalid email or password."));
    exit;
}

/* ---------------------- LOGOUT ---------------------- */
function logoutUser() {
    // 1. Unset all session values
    $_SESSION = array();

    // 2. Delete the session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }

    // 3. Destroy the session
    session_destroy();

    // 4. Force browser to not cache this page or the previous page
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    header("Cache-Control: post-check=0, pre-check=0", false);
    header("Pragma: no-cache");
    header("Expires: Sat, 26 Jul 1997 05:00:00 GMT"); // Date in the past

    // 5. Redirect to login
    header("Location: /salonsystem/views/login.php");
    exit;
}
?>