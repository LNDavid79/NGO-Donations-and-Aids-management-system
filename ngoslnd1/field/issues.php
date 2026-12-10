<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/field_functions.php';

// Check if user is logged in and is a field officer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'field_officer') {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$success = $error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['report_issue'])) {
        $issue_type = $_POST['issue_type'];
        $title = trim($_POST['title'] ?? 'Issue Report');
        $description = trim($_POST['description']);
        $location = trim($_POST['location']);
        $gps_location = $_POST['gps_location'] ?? null;
        
        // Handle file uploads
        $evidence_files = [];
        if (!empty($_FILES['evidence']['name'][0])) {
            $upload_dir = '../uploads/issues/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $allowed_types = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
            $max_files = 5;
            
            for ($i = 0; $i < min(count($_FILES['evidence']['name']), $max_files); $i++) {
                if ($_FILES['evidence']['error'][$i] === UPLOAD_ERR_OK) {
                    $file_type = $_FILES['evidence']['type'][$i];
                    if (in_array($file_type, $allowed_types)) {
                        $file_extension = pathinfo($_FILES['evidence']['name'][$i], PATHINFO_EXTENSION);
                        $new_filename = 'issue_' . time() . '_' . $i . '.' . $file_extension;
                        $file_path = $upload_dir . $new_filename;
                        
                        if (move_uploaded_file($_FILES['evidence']['tmp_name'][$i], $file_path)) {
                            $evidence_files[] = $file_path;
                        }
                    }
                }
            }
        }
        
        if ($description) {
            try {
                // Check if priority column exists, if not use basic insert
                $check_column = $pdo->query("SHOW COLUMNS FROM field_issues LIKE 'priority'");
                $has_priority = $check_column->rowCount() > 0;
                
                if ($has_priority) {
                    $priority = $_POST['priority'] ?? 'medium';
                    $stmt = $pdo->prepare("
                        INSERT INTO field_issues 
                        (field_officer_id, issue_type, priority, title, description, location, gps_location, evidence_files, status, created_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'open', NOW())
                    ");
                    $evidence_json = !empty($evidence_files) ? json_encode($evidence_files) : null;
                    $stmt->execute([$user_id, $issue_type, $priority, $title, $description, $location, $gps_location, $evidence_json]);
                } else {
                    // Use original schema without priority and title
                    $stmt = $pdo->prepare("
                        INSERT INTO field_issues 
                        (field_officer_id, issue_type, description, location, evidence, status, created_at) 
                        VALUES (?, ?, ?, ?, ?, 'open', NOW())
                    ");
                    $evidence_json = !empty($evidence_files) ? json_encode($evidence_files) : null;
                    $stmt->execute([$user_id, $issue_type, $description, $location, $evidence_json]);
                }
                
                // Log the activity if table exists
                try {
                    $log_stmt = $pdo->prepare("
                        INSERT INTO field_activity_log 
                        (field_agent_id, activity_type, description, created_at) 
                        VALUES (?, 'issue_report', ?, NOW())
                    ");
                    $log_stmt->execute([$user_id, "Reported issue: $title"]);
                } catch (Exception $e) {
                    // Activity log table doesn't exist yet, ignore
                }
                
                $success = 'Issue reported successfully!';
            } catch (Exception $e) {
                $error = 'Error reporting issue: ' . $e->getMessage();
            }
        } else {
            $error = 'Please provide a description.';
        }
    }
}

// Get issues
$stmt = $pdo->prepare("SELECT * FROM field_issues WHERE field_officer_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$issues = $stmt->fetchAll();

// Get issue statistics
$stats = [
    'open' => 0,
    'in_progress' => 0,
    'resolved' => 0,
    'closed' => 0
];

foreach ($issues as $issue) {
    if (isset($stats[$issue['status']])) {
        $stats[$issue['status']]++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Issues - Field Agent</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="css/field_agent.css" rel="stylesheet">
</head>
<body>
    <?php include 'field_sidebar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="bi bi-exclamation-triangle"></i> Issues & Reports</h2>
                <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#reportIssueModal">
                    <i class="bi bi-plus-circle"></i> Report Issue
                </button>
            </div>
            
            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($success); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Issue Statistics -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-danger text-white">
                        <div class="card-body">
                            <h5>Open Issues</h5>
                            <h3><?php echo $stats['open']; ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-warning text-white">
                        <div class="card-body">
                            <h5>In Progress</h5>
                            <h3><?php echo $stats['in_progress']; ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <h5>Resolved</h5>
                            <h3><?php echo $stats['resolved']; ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-secondary text-white">
                        <div class="card-body">
                            <h5>Closed</h5>
                            <h3><?php echo $stats['closed'] ?? 0; ?></h3>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Issues Table -->
            <div class="card">
                <div class="card-header">
                    <h5>Reported Issues</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Type</th>
                                    <th>Description</th>
                                    <th>Status</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($issues as $issue): ?>
                                <tr>
                                    <td><?php echo $issue['id']; ?></td>
                                    <td>
                                        <span class="badge bg-info">
                                            <?php echo ucfirst(str_replace('_', ' ', $issue['issue_type'])); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars(substr($issue['description'], 0, 100)) . (strlen($issue['description']) > 100 ? '...' : ''); ?></td>
                                    <td>
                                        <span class="badge bg-<?php 
                                            echo $issue['status'] === 'open' ? 'danger' : 
                                                ($issue['status'] === 'in_progress' ? 'warning' : 
                                                ($issue['status'] === 'resolved' ? 'success' : 'secondary')); 
                                        ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $issue['status'])); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($issue['created_at'])); ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary" onclick="viewIssue(<?php echo $issue['id']; ?>)">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Report Issue Modal -->
    <div class="modal fade" id="reportIssueModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Report New Issue</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Issue Type *</label>
                                    <select class="form-select" name="issue_type" required>
                                        <option value="">Select Type</option>
                                        <option value="shortage">Supply Shortage</option>
                                        <option value="delay">Distribution Delay</option>
                                        <option value="fraud">Suspected Fraud</option>
                                        <option value="security">Security Concern</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Priority</label>
                                    <select class="form-select" name="priority">
                                        <option value="low">Low</option>
                                        <option value="medium" selected>Medium</option>
                                        <option value="high">High</option>
                                        <option value="critical">Critical</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Title</label>
                            <input type="text" class="form-control" name="title" placeholder="Brief title for the issue">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description *</label>
                            <textarea class="form-control" name="description" rows="4" required placeholder="Detailed description of the issue..."></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Location</label>
                            <input type="text" class="form-control" name="location" placeholder="Where did this issue occur?">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">GPS Location</label>
                            <div class="input-group">
                                <input type="text" class="form-control" name="gps_location" id="issue_gps_location" placeholder="Click 'Get Location' to auto-fill">
                                <button type="button" class="btn btn-outline-secondary" onclick="getIssueLocation()">
                                    <i class="bi bi-geo-alt"></i> Get Location
                                </button>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Evidence Files (Max 5 files)</label>
                            <input type="file" class="form-control" name="evidence[]" multiple accept="image/*,.pdf">
                            <div class="form-text">Supported formats: JPG, PNG, WebP, PDF</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="report_issue" class="btn btn-danger">Report Issue</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function getIssueLocation() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(function(position) {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;
                    document.getElementById('issue_gps_location').value = lat + ',' + lng;
                }, function(error) {
                    alert('Error getting location: ' + error.message);
                });
            } else {
                alert('Geolocation is not supported by this browser.');
            }
        }

        function viewIssue(id) {
            // Implement view functionality
            alert('View issue details for ID: ' + id);
        }
    </script>
</body>
</html>
