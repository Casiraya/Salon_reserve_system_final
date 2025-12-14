<?php
session_start();
require_once "../../config/database.php";

// ===== SECURE PAGE =====
// Only allow access if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header("Location: /salonsystem/views/login.php");
    exit;
}

// ===== CHECK USER ID =====
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $userId = (int)$_GET['id'];

    try {
        // ===== DELETE USER =====
        $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt->execute([$userId]);

        if ($stmt->rowCount()) {
            $msg = "Customer removed successfully.";
        } else {
            $msg = "Customer not found or already removed.";
        }

    } catch (PDOException $e) {
        $msg = "Error deleting customer: " . $e->getMessage();
    }

} else {
    $msg = "Invalid customer ID.";
}

// ===== REDIRECT BACK =====
header("Location: adminmanagecustomers.php?msg=" . urlencode($msg));
exit;
