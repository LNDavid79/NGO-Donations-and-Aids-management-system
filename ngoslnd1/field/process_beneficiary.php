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
    $name = $_POST['name'];
    $id_number = $_POST['id_number'] ?? null;
    $gender = $_POST['gender'];
    $age = $_POST['age'];
    $family_size = $_POST['family_size'];
    $location = $_POST['location'];
    $needs = $_POST['needs'];
    $gps_location = $_POST['gps_location'] ?? null;
    
    // Handle photo upload
    $photo_path = null;
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/beneficiaries/';
        
        // Create directory if it doesn't exist
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_name = time() . '_' . $_FILES['photo']['name'];
        $upload_path = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['photo']['tmp_name'], $upload_path)) {
            $photo_path = $file_name;
        }
    }
    
    try {
        // Begin transaction
        $pdo->beginTransaction();
        
        // Insert beneficiary record
        $stmt = $pdo->prepare("
            INSERT INTO beneficiaries (
                field_agent_id, name, id_number, gender, age, family_size, 
                location, needs, photo, gps_location, status, created_at
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW()
            )
        ");
        
        $stmt->execute([
            $field_agent_id, $name, $id_number, $gender, $age, $family_size,
            $location, json_encode($needs), $photo_path, $gps_location
        ]);
        
        $beneficiary_id = $pdo->lastInsertId();
        
        // Log the action
        logAction(
            $field_agent_id,
            'create',
            'beneficiaries',
            $beneficiary_id,
            null,
            json_encode([
                'name' => $name,
                'location' => $location,
                'status' => 'pending'
            ])
        );
        
        // Commit transaction
        $pdo->commit();
        
        // Set success message
        $_SESSION['success_message'] = "Beneficiary information submitted successfully and is pending approval.";
        header('Location: beneficiaries.php');
        exit();
        
    } catch (PDOException $e) {
        // Rollback transaction on error
        $pdo->rollBack();
        $_SESSION['error_message'] = "Database error: " . $e->getMessage();
        header('Location: beneficiaries.php');
        exit();
    }
} else {
    // Not a POST request
    header('Location: beneficiaries.php');
    exit();
}
?>