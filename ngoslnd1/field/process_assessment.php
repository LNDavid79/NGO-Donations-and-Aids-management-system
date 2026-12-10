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
    $assessment_type = $_POST['assessment_type'];
    $location = $_POST['location'];
    $gps_location = $_POST['gps_location'] ?? null;
    $population = $_POST['population'];
    $needs = isset($_POST['needs']) ? $_POST['needs'] : [];
    $urgency = $_POST['urgency'];
    $description = $_POST['description'];
    
    // Determine status based on which button was clicked
    $status = isset($_POST['save_draft']) ? 'draft' : 'submitted';
    
    // Handle photo uploads
    $photos = [];
    if (isset($_FILES['photos']) && is_array($_FILES['photos']['name'])) {
        $upload_dir = '../uploads/assessments/';
        
        // Create directory if it doesn't exist
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        for ($i = 0; $i < count($_FILES['photos']['name']); $i++) {
            if ($_FILES['photos']['error'][$i] === UPLOAD_ERR_OK) {
                $file_name = time() . '_' . $_FILES['photos']['name'][$i];
                $upload_path = $upload_dir . $file_name;
                
                if (move_uploaded_file($_FILES['photos']['tmp_name'][$i], $upload_path)) {
                    $photos[] = $file_name;
                }
            }
        }
    }
    
    try {
        // Begin transaction
        $pdo->beginTransaction();
        
        // Insert assessment record
        $stmt = $pdo->prepare("
            INSERT INTO needs_assessments (
                field_agent_id, assessment_type, location, gps_location, population,
                needs, urgency, description, photos, status, created_at
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW()
            )
        ");
        
        $stmt->execute([
            $field_agent_id, $assessment_type, $location, $gps_location, $population,
            json_encode($needs), $urgency, $description, json_encode($photos), $status
        ]);
        
        $assessment_id = $pdo->lastInsertId();
        
        // Log the action
        logAction(
            $field_agent_id,
            'create',
            'needs_assessments',
            $assessment_id,
            null,
            json_encode([
                'assessment_type' => $assessment_type,
                'location' => $location,
                'status' => $status
            ])
        );
        
        // Commit transaction
        $pdo->commit();
        
        // Set success message
        if ($status === 'draft') {
            $_SESSION['success_message'] = "Assessment saved as draft.";
        } else {
            $_SESSION['success_message'] = "Assessment submitted successfully.";
        }
        
        header('Location: needs-assessment.php');
        exit();
        
    } catch (PDOException $e) {
        // Rollback transaction on error
        $pdo->rollBack();
        $_SESSION['error_message'] = "Database error: " . $e->getMessage();
        header('Location: needs-assessment.php');
        exit();
    }
} else {
    // Not a POST request
    header('Location: needs-assessment.php');
    exit();
}
?>