<?php
session_start();
require_once "../config/database.php";

$action = isset($_GET['a']) ? $_GET['a'] : null;

if (!$action) {
    die("Invalid action.");
}

// --- HELPER FUNCTION FOR IMAGE UPLOAD ---
function uploadImage($file) {
    if (isset($file) && $file['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../assets/img/services/';
        
        // Create directory if it doesn't exist
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        // Generate unique filename to prevent overwriting
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid('svc_', true) . "." . $ext;
        $targetPath = $uploadDir . $filename;

        // Move file
        if (move_uploaded_file($file['tmp_name'], $targetPath)) {
            // Return path relative to the website root (for database)
            return '/salonsystem/assets/img/services/' . $filename;
        }
    }
    return null; // No file uploaded or error
}

try {
    switch ($action) {
        // ==========================
        // ADD NEW SERVICE
        // ==========================
        case 'add':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $service_name = $_POST['service_name'] ?? '';
                $category = $_POST['category'] ?? '';
                $duration_minutes = $_POST['duration_minutes'] ?? '';
                $price = $_POST['price'] ?? '';

                if (empty($service_name) || empty($category) || empty($duration_minutes) || empty($price)) {
                    $_SESSION['error'] = "All fields are required.";
                    header("Location: /salonsystem/views/admin/adminmanageservices.php");
                    exit;
                }

                // Handle Image Upload
                $imagePath = null;
                if (isset($_FILES['image'])) {
                    $imagePath = uploadImage($_FILES['image']);
                }

                // Default image if none uploaded (Optional)
                if (!$imagePath) {
                    $imagePath = '/salonsystem/assets/img/logo_salon-removebg-preview.png'; 
                }

                $stmt = $pdo->prepare("INSERT INTO services (service_name, category, duration_minutes, price, image_path) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$service_name, $category, $duration_minutes, $price, $imagePath]);

                $_SESSION['success'] = "Service added successfully.";
                header("Location: /salonsystem/views/admin/adminmanageservices.php");
                exit;
            }
            break;

        // ==========================
        // UPDATE SERVICE
        // ==========================
        case 'update':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $service_id = $_POST['service_id'] ?? null;
                $service_name = $_POST['service_name'] ?? '';
                $category = $_POST['category'] ?? '';
                $duration_minutes = $_POST['duration_minutes'] ?? '';
                $price = $_POST['price'] ?? '';

                if (!$service_id) {
                    die("Invalid service ID.");
                }

                // Check if a new image was uploaded
                $newImage = null;
                if (isset($_FILES['image']) && $_FILES['image']['size'] > 0) {
                    $newImage = uploadImage($_FILES['image']);
                }

                // Dynamic SQL construction
                $sql = "UPDATE services SET service_name = ?, category = ?, duration_minutes = ?, price = ?";
                $params = [$service_name, $category, $duration_minutes, $price];

                // Only update image column if a new one was uploaded
                if ($newImage) {
                    $sql .= ", image_path = ?";
                    $params[] = $newImage;
                }

                $sql .= " WHERE service_id = ?";
                $params[] = $service_id;

                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);

                $_SESSION['success'] = "Service updated successfully.";
                header("Location: /salonsystem/views/admin/adminmanageservices.php");
                exit;
            }
            break;

        // ==========================
        // DELETE SERVICE
        // ==========================
        case 'delete':
            if (isset($_GET['id'])) {
                $service_id = $_GET['id'];
                
                // Optional: Delete physical file logic could go here
                
                $stmt = $pdo->prepare("DELETE FROM services WHERE service_id = ?");
                $stmt->execute([$service_id]);

                $_SESSION['success'] = "Service deleted successfully.";
                header("Location: /salonsystem/views/admin/adminmanageservices.php");
                exit;
            } else {
                $_SESSION['error'] = "Missing service ID.";
                header("Location: /salonsystem/views/admin/adminmanageservices.php");
                exit;
            }
            break;

        default:
            die("Unknown action.");
    }
} catch (PDOException $e) {
    $_SESSION['error'] = "Database error: " . $e->getMessage();
    header("Location: /salonsystem/views/admin/adminmanageservices.php");
    exit;
}
?>