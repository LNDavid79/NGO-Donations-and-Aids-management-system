<?php
session_start();

// Check if user is logged in and is a field agent
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'field_officer') {
    header("Location: ../login.php");
    exit();
}

require '../includes/config.php';

$field_agent_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle distribution actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['record_distribution'])) {
        $distribution_code = 'DIST_' . date('YmdHis') . '_' . rand(1000, 9999);
        $distribution_type = trim($_POST['item_type']);
        $distribution_date = trim($_POST['distribution_date']);
        $location = trim($_POST['location']);
        $region = trim($_POST['region']);
        $total_items = intval($_POST['quantity']);
        $notes = trim($_POST['notes']);
        $beneficiary_id = intval($_POST['beneficiary_id']);

        // File upload handling for distribution proof
        $proof_filename = null;
        
        if (isset($_FILES['distribution_proof']) && $_FILES['distribution_proof']['error'] === UPLOAD_ERR_OK) {
            $proof_file = $_FILES['distribution_proof'];
            $file_extension = pathinfo($proof_file['name'], PATHINFO_EXTENSION);
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'pdf', 'mp4', 'avi', 'mov'];
            
            if (in_array(strtolower($file_extension), $allowed_extensions)) {
                $proof_filename = 'proof_' . $distribution_code . '_' . time() . '.' . $file_extension;
                $upload_path = '../uploads/distribution_proofs/' . $proof_filename;
                
                if (!is_dir('../uploads/distribution_proofs/')) {
                    mkdir('../uploads/distribution_proofs/', 0755, true);
                }
                
                if (!move_uploaded_file($proof_file['tmp_name'], $upload_path)) {
                    $error = "Failed to upload distribution proof file.";
                }
            } else {
                $error = "Invalid file type. Allowed: JPG, PNG, PDF, MP4, AVI, MOV";
            }
        } else {
            $error = "Distribution proof is required. Please upload a photo or video.";
        }

        if (!$error) {
            try {
                // Start transaction
                $pdo->beginTransaction();

                // First, create the distribution record WITH PROOF
                $stmt = $pdo->prepare("
                    INSERT INTO distributions (
                        distribution_code, distribution_type, distribution_date, 
                        location, region, total_items, notes, created_by, status, proof_document
                    ) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending_approval', ?)
                ");
                $stmt->execute([
                    $distribution_code, 
                    $distribution_type, 
                    $distribution_date, 
                    $location, 
                    $region, 
                    $total_items, 
                    $notes, 
                    $field_agent_id,
                    $proof_filename
                ]);
                
                $distribution_id = $pdo->lastInsertId();
                
                // Then, create beneficiary distribution record
                $items_received = json_encode([
                    [
                        'name' => ucfirst($distribution_type) . ' Items',
                        'quantity' => $total_items,
                        'value' => 0
                    ]
                ]);
                
                $stmt = $pdo->prepare("
                    INSERT INTO beneficiary_distributions (
                        beneficiary_id, distribution_id, items_received, 
                        total_value_received, status, notes
                    ) 
                    VALUES (?, ?, ?, ?, 'pending', ?)
                ");
                $stmt->execute([
                    $beneficiary_id, 
                    $distribution_id, 
                    $items_received, 
                    0,
                    $notes
                ]);
                
                // Get beneficiary name for notification
                $beneficiary_stmt = $pdo->prepare("SELECT name FROM beneficiaries WHERE id = ?");
                $beneficiary_stmt->execute([$beneficiary_id]);
                $beneficiary = $beneficiary_stmt->fetch();
                $beneficiary_name = $beneficiary ? $beneficiary['name'] : 'Unknown Beneficiary';
                
                // Notify all admins about pending approval
                $admin_stmt = $pdo->prepare("SELECT id FROM users WHERE role = 'admin'");
                $admin_stmt->execute();
                $admins = $admin_stmt->fetchAll();
                
                foreach ($admins as $admin) {
                    $notification_stmt = $pdo->prepare("
                        INSERT INTO notifications (
                            title, message, type, sender_id, recipient_id, recipient_role
                        ) VALUES (?, ?, ?, ?, ?, 'admin')
                    ");
                    $notification_stmt->execute([
                        'Distribution Pending Approval',
                        'Field agent ' . htmlspecialchars($_SESSION['name']) . ' submitted distribution #' . $distribution_code . 
                        ' to ' . htmlspecialchars($beneficiary_name) . '. ' . $total_items . ' ' . $distribution_type . 
                        ' items distributed at ' . htmlspecialchars($location) . '. Proof document: ' . $proof_filename,
                        'warning',
                        $field_agent_id,
                        $admin['id']
                    ]);
                }
                
                // Also notify the field agent that their submission was received
                $agent_notification_stmt = $pdo->prepare("
                    INSERT INTO notifications (
                        title, message, type, sender_id, recipient_id, recipient_role
                    ) VALUES (?, ?, ?, ?, ?, 'field_officer')
                ");
                $agent_notification_stmt->execute([
                    'Distribution Submitted Successfully',
                    'Your distribution #' . $distribution_code . ' has been submitted for admin approval. ' .
                    'Proof file: ' . $proof_filename,
                    'success',
                    $field_agent_id,
                    $field_agent_id
                ]);

                $pdo->commit();
                
                $success = "Distribution recorded successfully! Waiting for admin approval.";
            } catch (PDOException $e) {
                $pdo->rollBack();
                $error = "Error recording distribution: " . $e->getMessage();
            }
        }
    }
}

// Get distributions for this field agent
try {
    $stmt = $pdo->prepare("
        SELECT 
            d.*,
            b.name as beneficiary_name,
            b.location as beneficiary_location
        FROM distributions d
        LEFT JOIN beneficiary_distributions bd ON d.id = bd.distribution_id
        LEFT JOIN beneficiaries b ON bd.beneficiary_id = b.id
        WHERE d.created_by = ?
        ORDER BY d.distribution_date DESC, d.created_at DESC
    ");
    $stmt->execute([$field_agent_id]);
    $distributions = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Error fetching distributions: " . $e->getMessage();
    $distributions = [];
}

// Get beneficiaries for dropdown
try {
    $stmt = $pdo->prepare("
        SELECT id, name, location 
        FROM beneficiaries 
        WHERE field_agent_id = ?
        ORDER BY name
    ");
    $stmt->execute([$field_agent_id]);
    $beneficiaries = $stmt->fetchAll();
} catch (PDOException $e) {
    $beneficiaries = [];
}

// Get statistics
$total_distributions = count($distributions);
$approved_distributions = 0;
$pending_distributions = 0;
$total_items = 0;

foreach ($distributions as $distribution) {
    $total_items += $distribution['total_items'];
    if ($distribution['status'] === 'completed') {
        $approved_distributions++;
    } elseif ($distribution['status'] === 'pending_approval') {
        $pending_distributions++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Distributions | Field Agent</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .proof-thumbnail {
            width: 80px;
            height: 60px;
            object-fit: cover;
            border-radius: 5px;
            cursor: pointer;
        }
        .file-input-label {
            cursor: pointer;
            border: 2px dashed #dee2e6;
            border-radius: 5px;
            padding: 20px;
            text-align: center;
            transition: all 0.3s ease;
        }
        .file-input-label:hover {
            border-color: #007bff;
            background-color: #f8f9fa;
        }
        .file-preview {
            max-width: 200px;
            max-height: 150px;
            border-radius: 5px;
        }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    
    <div class="container mt-4">
        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle me-2"></i><?= $success ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle me-2"></i><?= $error ?>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body text-center">
                        <h4><?= $total_distributions ?></h4>
                        <p class="mb-0">Total Distributions</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body text-center">
                        <h4><?= $approved_distributions ?></h4>
                        <p class="mb-0">Approved</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-warning text-white">
                    <div class="card-body text-center">
                        <h4><?= $pending_distributions ?></h4>
                        <p class="mb-0">Pending Approval</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-info text-white">
                    <div class="card-body text-center">
                        <h4><?= $total_items ?></h4>
                        <p class="mb-0">Items Distributed</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Record Distribution Form -->
            <div class="col-lg-5 mb-4">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-box-open me-2"></i>Record Distribution
                        </h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label class="form-label">Beneficiary *</label>
                                <select class="form-select" name="beneficiary_id" required>
                                    <option value="">Select Beneficiary</option>
                                    <?php foreach ($beneficiaries as $beneficiary): ?>
                                        <option value="<?= $beneficiary['id'] ?>">
                                            <?= htmlspecialchars($beneficiary['name']) ?> - <?= htmlspecialchars($beneficiary['location']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Distribution Type *</label>
                                <select class="form-select" name="item_type" required>
                                    <option value="">Select Type</option>
                                    <option value="food">Food</option>
                                    <option value="medical">Medical</option>
                                    <option value="clothing">Clothing</option>
                                    <option value="shelter">Shelter</option>
                                    <option value="hygiene">Hygiene</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Quantity *</label>
                                <input type="number" class="form-control" name="quantity" min="1" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Distribution Date *</label>
                                <input type="date" class="form-control" name="distribution_date" value="<?= date('Y-m-d') ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Location *</label>
                                <input type="text" class="form-control" name="location" required placeholder="Distribution location">
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Region</label>
                                <input type="text" class="form-control" name="region" placeholder="Region/Area">
                            </div>

                            <!-- Distribution Proof Upload -->
                            <div class="mb-3">
                                <label class="form-label">Distribution Proof *</label>
                                <div class="file-input-label" onclick="document.getElementById('distribution_proof').click()">
                                    <i class="fas fa-cloud-upload-alt fa-2x text-muted mb-2"></i>
                                    <p class="mb-1">Click to upload proof</p>
                                    <small class="text-muted">Photos, videos, or PDFs (Max: 10MB)</small>
                                </div>
                                <input type="file" class="d-none" id="distribution_proof" name="distribution_proof" 
                                       accept=".jpg,.jpeg,.png,.pdf,.mp4,.avi,.mov" required onchange="previewFile(this)">
                                <div id="file-preview" class="mt-2 text-center"></div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Notes</label>
                                <textarea class="form-control" name="notes" rows="3" placeholder="Additional details about this distribution..."></textarea>
                            </div>
                            
                            <button type="submit" name="record_distribution" class="btn btn-success w-100">
                                <i class="fas fa-paper-plane me-2"></i>Submit for Approval
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Proof Guidelines -->
                <div class="card mt-4">
                    <div class="card-header bg-info text-white">
                        <h6 class="card-title mb-0">
                            <i class="fas fa-lightbulb me-2"></i>Proof Guidelines
                        </h6>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled mb-0">
                            <li><i class="fas fa-check text-success me-2"></i>Clear photos of items being distributed</li>
                            <li><i class="fas fa-check text-success me-2"></i>Beneficiary receiving the items</li>
                            <li><i class="fas fa-check text-success me-2"></i>Location visible in the background</li>
                            <li><i class="fas fa-check text-success me-2"></i>Date and time visible if possible</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Distributions List -->
            <div class="col-lg-7">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-list me-2"></i>Distribution History
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($distributions)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-box-open display-4 text-muted"></i>
                                <p class="mt-3 text-muted">No distributions recorded yet.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Date</th>
                                            <th>Code</th>
                                            <th>Beneficiary</th>
                                            <th>Type</th>
                                            <th>Items</th>
                                            <th>Proof</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($distributions as $distribution): ?>
                                            <tr>
                                                <td>
                                                    <strong><?= date('M j, Y', strtotime($distribution['distribution_date'])) ?></strong>
                                                </td>
                                                <td>
                                                    <code><?= $distribution['distribution_code'] ?></code>
                                                </td>
                                                <td>
                                                    <?php if ($distribution['beneficiary_name']): ?>
                                                        <div class="fw-bold"><?= htmlspecialchars($distribution['beneficiary_name']) ?></div>
                                                        <small class="text-muted"><?= htmlspecialchars($distribution['beneficiary_location']) ?></small>
                                                    <?php else: ?>
                                                        <span class="text-muted">N/A</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="badge bg-info text-capitalize">
                                                        <?= $distribution['distribution_type'] ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="fw-bold"><?= $distribution['total_items'] ?></span>
                                                </td>
                                                <td>
                                                    <?php if (!empty($distribution['proof_document'])): ?>
                                                        <img src="../uploads/distribution_proofs/<?= $distribution['proof_document'] ?>" 
                                                             class="proof-thumbnail" 
                                                             data-bs-toggle="modal" 
                                                             data-bs-target="#proofModal<?= $distribution['id'] ?>"
                                                             onerror="this.style.display='none'"
                                                             title="Click to view proof">
                                                    <?php else: ?>
                                                        <span class="text-muted">No proof</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php
                                                    $status_class = [
                                                        'completed' => 'bg-success',
                                                        'pending_approval' => 'bg-warning',
                                                        'planned' => 'bg-info',
                                                        'cancelled' => 'bg-danger'
                                                    ][$distribution['status']] ?? 'bg-secondary';
                                                    ?>
                                                    <span class="badge <?= $status_class ?>">
                                                        <?= ucfirst(str_replace('_', ' ', $distribution['status'])) ?>
                                                    </span>
                                                </td>
                                            </tr>

                                            <!-- Proof Modal -->
                                            <?php if (!empty($distribution['proof_document'])): ?>
                                            <div class="modal fade" id="proofModal<?= $distribution['id'] ?>" tabindex="-1">
                                                <div class="modal-dialog modal-lg">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Distribution Proof - <?= $distribution['distribution_code'] ?></h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body text-center">
                                                            <?php
                                                            $file_ext = pathinfo($distribution['proof_document'], PATHINFO_EXTENSION);
                                                            if (in_array(strtolower($file_ext), ['jpg', 'jpeg', 'png'])): ?>
                                                                <img src="../uploads/distribution_proofs/<?= $distribution['proof_document'] ?>" 
                                                                     class="img-fluid" 
                                                                     style="max-height: 70vh;">
                                                            <?php elseif (in_array(strtolower($file_ext), ['mp4', 'avi', 'mov'])): ?>
                                                                <video controls class="w-100">
                                                                    <source src="../uploads/distribution_proofs/<?= $distribution['proof_document'] ?>" 
                                                                            type="video/<?= $file_ext ?>">
                                                                    Your browser does not support the video tag.
                                                                </video>
                                                            <?php else: ?>
                                                                <div class="alert alert-info">
                                                                    <i class="fas fa-file-pdf fa-3x text-danger mb-3"></i>
                                                                    <p>PDF Document: <?= $distribution['proof_document'] ?></p>
                                                                    <a href="../uploads/distribution_proofs/<?= $distribution['proof_document'] ?>" 
                                                                       class="btn btn-primary" download target="_blank">
                                                                        <i class="fas fa-download me-2"></i>Download PDF
                                                                    </a>
                                                                </div>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php include '../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function previewFile(input) {
            const preview = document.getElementById('file-preview');
            const file = input.files[0];
            
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const fileType = file.type.split('/')[0];
                    
                    if (fileType === 'image') {
                        preview.innerHTML = `<img src="${e.target.result}" class="file-preview" alt="Preview">`;
                    } else if (fileType === 'video') {
                        preview.innerHTML = `
                            <video controls class="file-preview">
                                <source src="${e.target.result}" type="${file.type}">
                                Your browser does not support the video tag.
                            </video>
                        `;
                    } else {
                        preview.innerHTML = `
                            <div class="alert alert-info">
                                <i class="fas fa-file fa-2x me-2"></i>
                                ${file.name}
                            </div>
                        `;
                    }
                };
                reader.readAsDataURL(file);
            } else {
                preview.innerHTML = '';
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const dateField = document.querySelector('input[name="distribution_date"]');
            if (dateField && !dateField.value) {
                dateField.value = new Date().toISOString().split('T')[0];
            }
        });
    </script>
</body>
</html>