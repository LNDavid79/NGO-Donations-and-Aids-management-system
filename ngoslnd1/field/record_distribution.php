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

// Get approved distributions pending delivery
try {
    $stmt = $pdo->prepare("
        SELECT d.id, d.title, d.description, d.status, d.scheduled_date, 
               COUNT(DISTINCT db.beneficiary_id) as beneficiary_count
        FROM distributions d
        LEFT JOIN distribution_beneficiaries db ON d.id = db.distribution_id
        WHERE d.field_officer_id = ? AND d.status = 'approved'
        GROUP BY d.id
        ORDER BY d.scheduled_date ASC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $pending_distributions = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF protection
    if (!isset($_POST['csrf_token']) || !verifyCsrfToken($_POST['csrf_token'])) {
        $error = "Invalid form submission.";
    } else {
        $distribution_id = $_POST['distribution_id'];
        $notes = trim($_POST['notes']);
        $latitude = $_POST['latitude'];
        $longitude = $_POST['longitude'];
        
        try {
            // Check if distribution exists and is approved
            $stmt = $pdo->prepare("
                SELECT * FROM distributions 
                WHERE id = ? AND field_officer_id = ? AND status = 'approved'
            ");
            $stmt->execute([$distribution_id, $_SESSION['user_id']]);
            $distribution = $stmt->fetch();
            
            if (!$distribution) {
                $error = "Invalid distribution selected.";
            } else {
                // Handle proof of delivery uploads
                $proof_files = [];
                
                if (!empty($_FILES['proof_files']['name'][0])) {
                    $allowed = ['jpg', 'jpeg', 'png', 'pdf'];
                    $upload_dir = '../uploads/distribution_proofs/';
                    
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    
                    foreach ($_FILES['proof_files']['name'] as $key => $filename) {
                        if ($_FILES['proof_files']['error'][$key] == 0) {
                            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                            
                            if (in_array($ext, $allowed)) {
                                $new_filename = uniqid() . '.' . $ext;
                                
                                if (move_uploaded_file($_FILES['proof_files']['tmp_name'][$key], $upload_dir . $new_filename)) {
                                    $proof_files[] = $upload_dir . $new_filename;
                                }
                            }
                        }
                    }
                }
                
                // Update distribution status
                $stmt = $pdo->prepare("
                    UPDATE distributions 
                    SET status = 'completed', 
                        completion_date = NOW(), 
                        completion_notes = ?, 
                        proof_files = ?,
                        latitude = ?,
                        longitude = ?
                    WHERE id = ?
                ");
                
                $stmt->execute([
                    $notes,
                    json_encode($proof_files),
                    $latitude,
                    $longitude,
                    $distribution_id
                ]);
                
                // Log the action
                $stmt = $pdo->prepare("
                    INSERT INTO audit_logs (
                        user_id, action, table_affected, record_id, old_values, new_values, ip_address, user_agent
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                $stmt->execute([
                    $_SESSION['user_id'],
                    'update',
                    'distributions',
                    $distribution_id,
                    json_encode(['status' => 'approved']),
                    json_encode([
                        'status' => 'completed',
                        'completion_date' => date('Y-m-d H:i:s'),
                        'proof_files_count' => count($proof_files)
                    ]),
                    $_SERVER['REMOTE_ADDR'],
                    $_SERVER['HTTP_USER_AGENT']
                ]);
                
                $success = "Distribution recorded as completed successfully.";
                
                // Refresh the list of pending distributions
                $stmt = $pdo->prepare("
                    SELECT d.id, d.title, d.description, d.status, d.scheduled_date, 
                           COUNT(DISTINCT db.beneficiary_id) as beneficiary_count
                    FROM distributions d
                    LEFT JOIN distribution_beneficiaries db ON d.id = db.distribution_id
                    WHERE d.field_officer_id = ? AND d.status = 'approved'
                    GROUP BY d.id
                    ORDER BY d.scheduled_date ASC
                ");
                $stmt->execute([$_SESSION['user_id']]);
                $pending_distributions = $stmt->fetchAll();
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Record Distribution</title>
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
                        <li class="breadcrumb-item"><a href="distributions.php">Distributions</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Record Distribution</li>
                    </ol>
                </nav>
                
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Record Aid Distribution</h1>
                </div>
                
                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?= $success ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?= $error ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
                
                <?php if (empty($pending_distributions)): ?>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        No approved distributions pending delivery. Please check back later or contact the admin.
                    </div>
                    <div class="d-grid gap-2 d-md-flex justify-content-md-start">
                        <a href="dashboard.php" class="btn btn-primary">
                            <i class="bi bi-arrow-left me-1"></i> Back to Dashboard
                        </a>
                    </div>
                <?php else: ?>
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-light">
                            <h5 class="mb-0">Approved Distributions Pending Delivery</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Title</th>
                                            <th>Description</th>
                                            <th>Scheduled Date</th>
                                            <th>Beneficiaries</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pending_distributions as $dist): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($dist['title']) ?></td>
                                                <td><?= htmlspecialchars(substr($dist['description'], 0, 50)) . (strlen($dist['description']) > 50 ? '...' : '') ?></td>
                                                <td><?= date('M d, Y', strtotime($dist['scheduled_date'])) ?></td>
                                                <td><?= $dist['beneficiary_count'] ?></td>
                                                <td>
                                                    <button type="button" class="btn btn-sm btn-primary" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#recordModal" 
                                                            data-id="<?= $dist['id'] ?>"
                                                            data-title="<?= htmlspecialchars($dist['title']) ?>">
                                                        Record Delivery
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <!-- Record Distribution Modal -->
                <div class="modal fade" id="recordModal" tabindex="-1" aria-labelledby="recordModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="recordModalLabel">Record Distribution</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <form method="POST" enctype="multipart/form-data" id="recordForm">
                                <div class="modal-body">
                                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                                    <input type="hidden" name="distribution_id" id="distribution_id">
                                    <input type="hidden" name="latitude" id="latitude">
                                    <input type="hidden" name="longitude" id="longitude">
                                    
                                    <div class="alert alert-info">
                                        <i class="bi bi-info-circle me-2"></i>
                                        You are recording the delivery of: <strong id="distribution_title"></strong>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="proof_files" class="form-label">Proof of Delivery (Photos/Documents) <span class="text-danger">*</span></label>
                                        <input type="file" class="form-control" id="proof_files" name="proof_files[]" multiple required>
                                        <div class="form-text">Upload photos of distribution, signed receipts, or other proof. Multiple files allowed.</div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="notes" class="form-label">Distribution Notes</label>
                                        <textarea class="form-control" id="notes" name="notes" rows="3" placeholder="Enter any notes about the distribution process, challenges faced, or feedback from beneficiaries"></textarea>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="confirmDelivery" required>
                                            <label class="form-check-label" for="confirmDelivery">
                                                I confirm that all items have been distributed to the intended beneficiaries.
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary">Submit Record</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Get current location
        function getLocation() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(showPosition, showError);
            } else {
                alert("Geolocation is not supported by this browser.");
            }
        }
        
        function showPosition(position) {
            document.getElementById("latitude").value = position.coords.latitude;
            document.getElementById("longitude").value = position.coords.longitude;
        }
        
        function showError(error) {
            switch(error.code) {
                case error.PERMISSION_DENIED:
                    console.log("User denied the request for Geolocation.");
                    break;
                case error.POSITION_UNAVAILABLE:
                    console.log("Location information is unavailable.");
                    break;
                case error.TIMEOUT:
                    console.log("The request to get user location timed out.");
                    break;
                case error.UNKNOWN_ERROR:
                    console.log("An unknown error occurred.");
                    break;
            }
        }
        
        // Get location when page loads
        window.onload = getLocation;
        
        // Set distribution ID and title in modal
        var recordModal = document.getElementById('recordModal');
        recordModal.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;
            var id = button.getAttribute('data-id');
            var title = button.getAttribute('data-title');
            
            var modalDistId = document.getElementById('distribution_id');
            var modalTitle = document.getElementById('distribution_title');
            
            modalDistId.value = id;
            modalTitle.textContent = title;
        });
        
        // Form validation
        document.getElementById('recordForm').addEventListener('submit', function(event) {
            var fileInput = document.getElementById('proof_files');
            var confirmCheck = document.getElementById('confirmDelivery');
            
            if (fileInput.files.length === 0 || !confirmCheck.checked) {
                event.preventDefault();
                alert('Please upload proof files and confirm the delivery.');
            }
        });
    </script>
</body>
</html>