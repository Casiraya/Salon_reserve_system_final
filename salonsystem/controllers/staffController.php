<?php
session_start();
require_once __DIR__ . "/../config/database.php"; // Correct relative path

// Only allow admins
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: /salonsystem/views/login.php");
    exit;
}

$action = $_GET['a'] ?? '';

switch ($action) {
    case 'add':
        addStaff($pdo);
        break;
    case 'edit':
        editStaff($pdo);
        break;
    case 'toggle':
        toggleStaffStatus($pdo);
        break;
    case 'delete':
        deleteStaff($pdo);
        break;
    default:
        die("Invalid action.");
}

/* ---------------------- ADD STAFF ---------------------- */
function addStaff($pdo)
{
    $first = trim($_POST['first_name']);
    $last = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $phone = trim($_POST['phone']);
    $specialization_id = $_POST['specialization_id'];

    // Check if email exists
    $stmt = $pdo->prepare("SELECT staff_id FROM staff WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) die("Email already exists.");

    $hashed = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("
        INSERT INTO staff (first_name, last_name, email, password, phone, specialization_id, status)
        VALUES (?, ?, ?, ?, ?, ?, 'active')
    ");
    $stmt->execute([$first, $last, $email, $hashed, $phone, $specialization_id]);

    header("Location: /salonsystem/views/admin/adminmanagestaff.php?added=1");
    exit;
}

/* ---------------------- EDIT STAFF ---------------------- */
function editStaff($pdo)
{
    $id = $_POST['staff_id'];
    $first = trim($_POST['first_name']);
    $last = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $specialization_id = $_POST['specialization_id'];
    $password = $_POST['password'];

    // Check if email is used by another staff
    $stmt = $pdo->prepare("SELECT staff_id FROM staff WHERE email = ? AND staff_id != ?");
    $stmt->execute([$email, $id]);
    if ($stmt->fetch()) die("Email already used by another staff.");

    if (!empty($password)) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("
            UPDATE staff 
            SET first_name=?, last_name=?, email=?, password=?, phone=?, specialization_id=? 
            WHERE staff_id=?
        ");
        $stmt->execute([$first, $last, $email, $hashed, $phone, $specialization_id, $id]);
    } else {
        $stmt = $pdo->prepare("
            UPDATE staff 
            SET first_name=?, last_name=?, email=?, phone=?, specialization_id=? 
            WHERE staff_id=?
        ");
        $stmt->execute([$first, $last, $email, $phone, $specialization_id, $id]);
    }

    header("Location: /salonsystem/views/admin/adminmanagestaff.php?edited=1");
    exit;
}

/* ---------------------- TOGGLE STATUS ---------------------- */
function toggleStaffStatus($pdo)
{
    $id = $_POST['staff_id'];

    $stmt = $pdo->prepare("SELECT status FROM staff WHERE staff_id=?");
    $stmt->execute([$id]);
    $staff = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$staff) die("Staff not found.");

    $newStatus = ($staff['status'] === 'active') ? 'inactive' : 'active';

    $stmt = $pdo->prepare("UPDATE staff SET status=? WHERE staff_id=?");
    $stmt->execute([$newStatus, $id]);

    echo json_encode(['status' => $newStatus]);
    exit;
}

/* ---------------------- DELETE STAFF ---------------------- */
function deleteStaff($pdo)
{
    $id = $_POST['staff_id'];

    $stmt = $pdo->prepare("DELETE FROM staff WHERE staff_id=?");
    $stmt->execute([$id]);

    echo json_encode(['deleted' => true]);
    exit;
}
?>
