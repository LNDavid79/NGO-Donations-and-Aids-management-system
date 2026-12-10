<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/audit.php';

// Check if user is logged in and is a field officer
if ($_SESSION['role'] !== 'field_officer') {
    header('Location: ../login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $field_agent_id = $_SESSION['user_id'];
    $report_type = $_POST['report_type'];
    $report_title = $_POST['report_title'];
    $report_content = $_POST['report_content'];
    $report_location = $_POST['report_location'] ?? null;
    
    // Handle photo uploads
    $photos = [];
    if (isset($_FILES['report_photos']) && is_array($_FILES['report_photos']['name'])) {
        $upload_dir = '../uploads/reports/';
        
        // Create directory if it doesn't exist
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        for ($i = 0; $i < count($_FILES['report_photos']['name']); $i++) {
            if ($_FILES['report_photos']['error'][$i] === UPLOAD_ERR_OK) {
                $file_name = time() . '_' . $_FILES['report_photos']['name'][$i];
                $upload_path = $upload_dir . $file_name;
                
                if (move_uploaded_file($_FILES['report_photos']['tmp_name'][$i], $upload_path)) {
                    $photos[] = $file_name;
                }
            }
        }
    }
    
    try {
        // Begin transaction
        $pdo->beginTransaction();
        
        // Insert report record
        $stmt = $pdo->prepare("
            INSERT INTO field_reports (
                field_agent_id, report_type, title, content, location,
                photos, status, created_at
            ) VALUES (
                ?, ?, ?, ?, ?, ?, 'submitted', NOW()
            )
        ");
        
        $stmt->execute([
            $field_agent_id, $report_type, $report_title, $report_content, 
            $report_location, json_encode($photos)
        ]);
        
        $report_id = $pdo->lastInsertId();
        
        // Log the action
        logAction(
            $field_agent_id,
            'create',
            'field_reports',
            $report_id,
            null,
            json_encode([
                'report_type' => $report_type,
                'title' => $report_title
            ])
        );
        
        // Commit transaction
        $pdo->commit();
        
        // Set success message
        $_SESSION['success_message'] = "Report submitted successfully.";
        header('Location: dashboard.php');
        exit();
        
    } catch (PDOException $e) {
        // Rollback transaction on error
        $pdo->rollBack();
        $_SESSION['error_message'] = "Database error: " . $e->getMessage();
        header('Location: dashboard.php');
        exit();
    }
} else {
    // Not a POST request
    header('Location: dashboard.php');
    exit();
}
?>