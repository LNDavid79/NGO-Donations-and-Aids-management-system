<?php
session_start();
require_once 'config.php';
require_once 'auth.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'] ?? 'user';
$response = ['success' => false, 'message' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_picture'])) {
    $file = $_FILES['profile_picture'];
    
    // Validate file
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $response['message'] = 'File upload error.';
        echo json_encode($response);
        exit();
    }
    
    // Check file type
    $allowed_types = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $file_type = mime_content_type($file['tmp_name']);
    
    if (!in_array($file_type, $allowed_types)) {
        $response['message'] = 'Invalid file type. Only JPEG, PNG, WebP, and GIF are allowed.';
        echo json_encode($response);
        exit();
    }
    
    // Check file size (max 5MB)
    if ($file['size'] > 5 * 1024 * 1024) {
        $response['message'] = 'File too large. Maximum size is 5MB.';
        echo json_encode($response);
        exit();
    }
    
    // Determine upload directory based on user role
    $role_directories = [
        'admin' => 'admins',
        'donor' => 'donors',
        'field_officer' => 'field_agents',
        'beneficiary' => 'beneficiaries',
        'volunteer' => 'volunteers'
    ];
    
    $role_dir = $role_directories[$user_role] ?? 'profiles';
    $upload_dir = '../uploads/' . $role_dir . '/';
    
    // Create upload directory if it doesn't exist
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Generate unique filename
    $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = $user_role . '_' . $user_id . '_' . time() . '.' . $file_extension;
    $upload_path = $upload_dir . $filename;
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
        try {
            // Get current profile picture to delete old one
            $stmt = $pdo->prepare("SELECT profile_picture FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $old_picture = $stmt->fetchColumn();
            
            // Update database with relative path
            $db_path = 'uploads/' . $role_dir . '/' . $filename;
            $stmt = $pdo->prepare("UPDATE users SET profile_picture = ? WHERE id = ?");
            $stmt->execute([$db_path, $user_id]);
            
            // Update session if needed
            $_SESSION['profile_picture'] = $db_path;
            
            // Delete old profile picture if it exists
            if ($old_picture && file_exists('../' . $old_picture)) {
                unlink('../' . $old_picture);
            }
            
            $response['success'] = true;
            $response['message'] = 'Profile picture updated successfully!';
            $response['image_url'] = SITE_URL . $db_path;
            
        } catch (PDOException $e) {
            $response['message'] = 'Database error: ' . $e->getMessage();
            // Delete uploaded file if database update failed
            if (file_exists($upload_path)) {
                unlink($upload_path);
            }
        }
    } else {
        $response['message'] = 'Failed to upload file.';
    }
} else {
    $response['message'] = 'No file uploaded.';
}

// Return JSON response for AJAX requests
if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
    header('Content-Type: application/json');
    echo json_encode($response);
} else {
    // Redirect back with message for regular form submissions
    $redirect_url = $_SERVER['HTTP_REFERER'] ?? '../profile.php';
    if ($response['success']) {
        header('Location: ' . $redirect_url . '?success=' . urlencode($response['message']));
    } else {
        header('Location: ' . $redirect_url . '?error=' . urlencode($response['message']));
    }
}
exit();