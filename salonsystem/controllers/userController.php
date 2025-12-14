<?php
session_start(); // Start session to handle any potential session logic
require_once "../config/database.php";
require_once "../models/UserModel.php";

$userModel = new UserModel($pdo);
$action = $_GET['a'] ?? '';

// === REGISTER ACTION ===
if ($action === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = $_POST['first_name'];
    $last_name  = $_POST['last_name'];
    $email      = $_POST['email'];
    $phone      = $_POST['phone'];
    $password   = $_POST['password'];
    $confirm    = $_POST['confirm_password'];

    // Check passwords match
    if ($password !== $confirm) {
        echo "<script>alert('Passwords do not match!'); window.history.back();</script>";
        exit;
    }

    // Check if email exists
    if ($userModel->getUserByEmail($email)) {
        echo "<script>alert('Email already registered!'); window.history.back();</script>";
        exit;
    }

    // Hash and save
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $userModel->register($first_name, $last_name, $email, $phone, $hashedPassword);

    echo "<script>alert('Registration successful! Please login now.'); window.location='../views/login.php';</script>";
    exit;
}

// === NEW: SUBMIT INQUIRY ACTION (Homepage) ===
elseif ($action === 'submit_inquiry' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name  = trim($_POST['last_name']);
    $email      = trim($_POST['email']);
    $message    = trim($_POST['message']);

    if (!empty($first_name) && !empty($last_name) && !empty($email) && !empty($message)) {
        try {
            // Determine user_id if logged in, otherwise NULL
            $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;

            $stmt = $pdo->prepare("
                INSERT INTO contact_inquiries (first_name, last_name, email, message, user_id, created_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$first_name, $last_name, $email, $message, $user_id]);

            // Redirect back to homepage with success flag
            header("Location: ../views/index.php?inquiry=success#contact-us");
            exit;

        } catch (PDOException $e) {
            die("Error sending message: " . $e->getMessage());
        }
    } else {
        echo "<script>alert('Please fill in all fields.'); window.history.back();</script>";
        exit;
    }
}
?>