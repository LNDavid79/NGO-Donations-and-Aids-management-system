<?php
session_start();
require '../includes/config.php';
require '../includes/auth.php';

// Check if user is logged in and is a field officer
if ($_SESSION['role'] !== 'field_officer') { 
    header('Location: ../login.php'); 
    exit(); 
}

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF protection
    if (!isset($_POST['csrf_token']) || !verifyCsrfToken($_POST['csrf_token'])) {
        $error = "Invalid form submission.";
    } else {
        // Collect form data
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        $priority = $_POST['priority'];
        $category = $_POST['category'];
        $latitude = $_POST['latitude'];
        $longitude = $_POST['longitude'];
        
        // Basic validation
        if (empty($title) || empty($description)) {
            $error = "Please fill in all required fields.";
        } else {
            try {
                // Handle file upload for evidence
                $evidence_files = [];
                
                if (!empty($_FILES['evidence_files']['name'][0])) {
                    $allowed = ['jpg', 'jpeg', 'png', 'pdf', 'mp4', 'mov'];
                    $upload_dir = '../uploads/issue_evidence/';
                    
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    
                    foreach ($_FILES['evidence_files']['name'] as $key => $filename) {
                        if ($_FILES['evidence_files']['error'][$key] == 0) {
                            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                            
                            if (in_array($ext, $allowed)) {
                                $new_filename = uniqid() . '.' . $ext;
                                
                                if (move_uploaded_file($_FILES['evidence_files']['tmp_name'][$key], $upload_dir . $new_filename)) {
                                    $evidence_files[] = $upload_dir . $new_filename;
                                }
                            }
                        }
                    }
                }
                
                // Insert issue data
                $stmt = $pdo->prepare("
                    INSERT INTO field_issues (
                        title, description, priority, category, evidence_files,
                        latitude, longitude, reported_by, status, created_at
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())
                ");
                
                $stmt->execute([
                    $title, $description, $priority, $category, json_encode($evidence_files),
                    $latitude, $longitude, $_SESSION['user_id']
                ]);
                
                // Log the action
                $stmt = $pdo->prepare("
                    INSERT INTO audit_logs (
                        user_id, action, table_affected, record_id, new_values, ip_address, user_agent
                    ) VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                
                $stmt->execute([
                    $_SESSION['user_id'],
                    'create',
                    'field_issues',
                    $pdo->lastInsertId(),
                    json_encode([
                        'title' => $title,
                        'priority' => $priority,
                        'category' => $category
                    ]),
                    $_SERVER['REMOTE_ADDR'],
                    $_SERVER['HTTP_USER_AGENT']
                ]);
                
                $success = "Issue reported successfully. Admin will review it shortly.";
            } catch (PDOException $e) {
                $error = "Database error: " . $e->getMessage();
            }
        }
    }
}

// Get recent issues reported by this field agent
try {
    $stmt = $pdo->prepare("
        SELECT id, title, priority, category, status, created_at
        FROM field_issues
        WHERE reported_by = ?
        ORDER BY created_at DESC
        LIMIT 5
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $recent_issues = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report Issue</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include 'field_sidebar.php'; ?>
            
            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="issues.php">Issues</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Report Issue</li>
                    </ol>
                </nav>