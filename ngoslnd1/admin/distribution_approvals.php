<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
require '../includes/config.php';

$error = '';
$success = '';

// Handle approval/rejection
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['approve_distribution'])) {
        $distribution_id = intval($_POST['distribution_id']);
        try {
            $pdo->prepare("UPDATE distributions SET status = 'completed' WHERE id = ?")->execute([$distribution_id]);
            $pdo->prepare("UPDATE beneficiary_distributions SET status = 'completed' WHERE distribution_id = ?")->execute([$distribution_id]);
            $success = "Distribution approved successfully!";
        } catch (PDOException $e) {
            $error = "Error: " . $e->getMessage();
        }
    } 
    elseif (isset($_POST['reject_distribution'])) {
        $distribution_id = intval($_POST['distribution_id']);
        $rejection_reason = trim($_POST['rejection_reason']);
        if (empty($rejection_reason)) {
            $error = "Please provide a rejection reason.";
        } else {
            try {
                $pdo->prepare("UPDATE distributions SET status = 'rejected' WHERE id = ?")->execute([$distribution_id]);
                $pdo->prepare("UPDATE beneficiary_distributions SET status = 'rejected' WHERE distribution_id = ?")->execute([$distribution_id]);
                $success = "Distribution rejected successfully!";
            } catch (PDOException $e) {
                $error = "Error: " . $e->getMessage();
            }
        }
    }
    elseif (isset($_POST['create_distribution'])) {
        // Handle new distribution creation
        $distribution_type = $_POST['distribution_type'];
        $distribution_date = $_POST['distribution_date'];
        $distribution_time = $_POST['distribution_time'];
        $location = trim($_POST['location']);
        $region = trim($_POST['region']);
        $total_items = intval($_POST['total_items']);
        $total_beneficiaries = intval($_POST['total_beneficiaries']);
        $notes = trim($_POST['notes']);
        $field_officers = $_POST['field_officers'] ?? [];
        $volunteers = $_POST['volunteers'] ?? [];
        
        try {
            // Generate unique distribution code
            $distribution_code = 'DIST-' . date('Ymd') . '-' . rand(1000, 9999);
            
            // Insert distribution
            $stmt = $pdo->prepare("
                INSERT INTO distributions 
                (distribution_code, distribution_type, distribution_date, distribution_time, 
                 location, region, total_items, total_beneficiaries, notes, assigned_field_officers, assigned_volunteers, created_by) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $field_officers_json = !empty($field_officers) ? json_encode($field_officers) : null;
            $volunteers_json = !empty($volunteers) ? json_encode($volunteers) : null;
            
            $stmt->execute([
                $distribution_code, $distribution_type, $distribution_date, $distribution_time,
                $location, $region, $total_items, $total_beneficiaries, $notes,
                $field_officers_json, $volunteers_json, $_SESSION['user_id']
            ]);
            
            $distribution_id = $pdo->lastInsertId();
            
            // Create tasks for assigned field officers
            if (!empty($field_officers)) {
                foreach ($field_officers as $officer_id) {
                    $task_stmt = $pdo->prepare("
                        INSERT INTO field_tasks 
                        (title, description, assigned_to, due_date, status, created_by) 
                        VALUES (?, ?, ?, ?, 'assigned', ?)
                    ");
                    $task_title = "Distribution: " . ucfirst($distribution_type) . " at " . $location;
                    $task_description = "Coordinate and manage distribution #$distribution_code scheduled for $distribution_date at $location. Total items: $total_items, Beneficiaries: $total_beneficiaries";
                    
                    $task_stmt->execute([
                        $task_title,
                        $task_description,
                        $officer_id,
                        $distribution_date,
                        $_SESSION['user_id']
                    ]);
                }
            }
            
            // Create assignments for volunteers
            if (!empty($volunteers)) {
                foreach ($volunteers as $volunteer_id) {
                    $volunteer_stmt = $pdo->prepare("
                        INSERT INTO volunteer_assignments 
                        (volunteer_id, title, description, location, assignment_date, start_time, status, assigned_by) 
                        VALUES (?, ?, ?, ?, ?, ?, 'assigned', ?)
                    ");
                    
                    $assignment_title = "Volunteer for " . ucfirst($distribution_type) . " Distribution";
                    $assignment_description = "Assist with distribution #$distribution_code at $location. Help with setup, coordination, and beneficiary assistance.";
                    
                    $volunteer_stmt->execute([
                        $volunteer_id,
                        $assignment_title,
                        $assignment_description,
                        $location,
                        $distribution_date,
                        $distribution_time,
                        $_SESSION['user_id']
                    ]);
                }
            }
            
            $success = "Distribution created successfully! Tasks and assignments have been created for the assigned team.";
            
        } catch (PDOException $e) {
            $error = "Error creating distribution: " . $e->getMessage();
        }
    }
}

// Get pending distributions
$pending_distributions = [];
try {
    $stmt = $pdo->prepare("
        SELECT 
            d.*,
            u.name as field_agent_name,
            b.name as beneficiary_name,
            b.location as beneficiary_location,
            bd.items_received
        FROM distributions d
        LEFT JOIN users u ON d.created_by = u.id
        LEFT JOIN beneficiary_distributions bd ON d.id = bd.distribution_id
        LEFT JOIN beneficiaries b ON bd.beneficiary_id = b.id
        WHERE d.status = 'pending_approval' 
           OR d.status = 'pending'
           OR d.status IS NULL
           OR d.status = ''
        ORDER BY d.created_at DESC
    ");
    $stmt->execute();
    $pending_distributions = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Error loading distributions: " . $e->getMessage();
}

// Get available field officers - FIXED: Removed status condition
$field_officers = [];
try {
    $stmt = $pdo->prepare("SELECT id, name FROM users WHERE role = 'field_officer' ORDER BY name");
    $stmt->execute();
    $field_officers = $stmt->fetchAll();
} catch (PDOException $e) {
    $error .= " Error loading field officers: " . $e->getMessage();
}

// Get available volunteers - FIXED: Removed status condition
$volunteers = [];
try {
    $stmt = $pdo->prepare("SELECT id, name FROM users WHERE role = 'volunteer' ORDER BY name");
    $stmt->execute();
    $volunteers = $stmt->fetchAll();
} catch (PDOException $e) {
    $error .= " Error loading volunteers: " . $e->getMessage();
}

// Get counts
$pending_count = count($pending_distributions);
$approved_count = $pdo->query("SELECT COUNT(*) FROM distributions WHERE status = 'completed'")->fetchColumn();
$rejected_count = $pdo->query("SELECT COUNT(*) FROM distributions WHERE status = 'rejected'")->fetchColumn();
$total_count = $pdo->query("SELECT COUNT(*) FROM distributions")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Distribution Approvals | Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .proof-img {
            width: 80px;
            height: 60px;
            object-fit: cover;
            cursor: pointer;
            border-radius: 5px;
            border: 2px solid #dee2e6;
        }
        .proof-img:hover {
            border-color: #007bff;
            transform: scale(1.05);
        }
        .btn-action {
            margin: 2px;
        }
        .assignment-section {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
        }
        .team-member-list {
            max-height: 200px;
            overflow-y: auto;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 10px;
        }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1><i class="fas fa-clipboard-check me-2"></i>Distribution Approvals</h1>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createDistributionModal">
                <i class="fas fa-plus me-2"></i>Create New Distribution
            </button>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card bg-warning text-white">
                    <div class="card-body text-center">
                        <h3><?= $pending_count ?></h3>
                        <p class="mb-0">Pending Approval</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body text-center">
                        <h3><?= $approved_count ?></h3>
                        <p class="mb-0">Approved</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-danger text-white">
                    <div class="card-body text-center">
                        <h3><?= $rejected_count ?></h3>
                        <p class="mb-0">Rejected</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-info text-white">
                    <div class="card-body text-center">
                        <h3><?= $total_count ?></h3>
                        <p class="mb-0">Total Distributions</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pending Distributions -->
        <div class="card">
            <div class="card-header bg-warning">
                <h5 class="mb-0">
                    <i class="fas fa-clock me-2"></i>Pending Distributions
                    <span class="badge bg-dark"><?= $pending_count ?></span>
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($pending_distributions)): ?>
                    <div class="text-center py-4">
                        <i class="fas fa-check-circle fa-3x text-muted mb-3"></i>
                        <h4 class="text-muted">No Pending Distributions</h4>
                        <p class="text-muted">There are no distributions waiting for approval.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Code</th>
                                    <th>Field Agent</th>
                                    <th>Beneficiary</th>
                                    <th>Type</th>
                                    <th>Items</th>
                                    <th>Proof</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pending_distributions as $dist): ?>
                                <tr>
                                    <td><?= date('M j, Y', strtotime($dist['distribution_date'])) ?></td>
                                    <td><code><?= $dist['distribution_code'] ?></code></td>
                                    <td><?= htmlspecialchars($dist['field_agent_name']) ?></td>
                                    <td>
                                        <?= htmlspecialchars($dist['beneficiary_name'] ?: 'N/A') ?>
                                        <?php if ($dist['beneficiary_location']): ?>
                                            <br><small class="text-muted"><?= $dist['beneficiary_location'] ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-info">
                                            <?= $dist['distribution_type'] ?>
                                        </span>
                                    </td>
                                    <td><?= $dist['total_items'] ?> items</td>
                                    <td>
                                        <?php if (!empty($dist['proof_document'])): ?>
                                            <img src="../uploads/distribution_proofs/<?= $dist['proof_document'] ?>" 
                                                 class="proof-img"
                                                 data-bs-toggle="modal" 
                                                 data-bs-target="#proofModal<?= $dist['id'] ?>"
                                                 onerror="this.style.display='none'"
                                                 alt="Distribution Proof">
                                        <?php else: ?>
                                            <span class="badge bg-secondary">No Proof</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-column gap-1">
                                            <!-- View Button -->
                                            <button type="button" class="btn btn-sm btn-info btn-action" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#viewModal<?= $dist['id'] ?>">
                                                <i class="fas fa-eye"></i> View
                                            </button>
                                            
                                            <!-- Approve Button -->
                                            <button type="button" class="btn btn-sm btn-success btn-action" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#approveModal<?= $dist['id'] ?>">
                                                <i class="fas fa-check"></i> Approve
                                            </button>
                                            
                                            <!-- Reject Button -->
                                            <button type="button" class="btn btn-sm btn-danger btn-action" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#rejectModal<?= $dist['id'] ?>">
                                                <i class="fas fa-times"></i> Reject
                                            </button>
                                        </div>
                                    </td>
                                </tr>

                                <!-- View Details Modal -->
                                <div class="modal fade" id="viewModal<?= $dist['id'] ?>" tabindex="-1">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content">
                                            <div class="modal-header bg-primary text-white">
                                                <h5 class="modal-title">
                                                    <i class="fas fa-info-circle me-2"></i>Distribution Details
                                                </h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <h6>Basic Information</h6>
                                                        <p><strong>Distribution Code:</strong> <?= $dist['distribution_code'] ?></p>
                                                        <p><strong>Field Agent:</strong> <?= htmlspecialchars($dist['field_agent_name']) ?></p>
                                                        <p><strong>Beneficiary:</strong> <?= htmlspecialchars($dist['beneficiary_name'] ?: 'N/A') ?></p>
                                                        <p><strong>Location:</strong> <?= htmlspecialchars($dist['location']) ?></p>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <h6>Distribution Details</h6>
                                                        <p><strong>Type:</strong> <?= $dist['distribution_type'] ?></p>
                                                        <p><strong>Items:</strong> <?= $dist['total_items'] ?></p>
                                                        <p><strong>Date:</strong> <?= date('F j, Y', strtotime($dist['distribution_date'])) ?></p>
                                                        <p><strong>Status:</strong> 
                                                            <span class="badge bg-warning"><?= $dist['status'] ?: 'Pending' ?></span>
                                                        </p>
                                                    </div>
                                                </div>
                                                <?php if ($dist['notes']): ?>
                                                    <div class="mt-3">
                                                        <h6>Notes:</h6>
                                                        <p class="text-muted"><?= nl2br(htmlspecialchars($dist['notes'])) ?></p>
                                                    </div>
                                                <?php endif; ?>
                                                <?php if (!empty($dist['proof_document'])): ?>
                                                    <div class="mt-3">
                                                        <h6>Proof Document:</h6>
                                                        <img src="../uploads/distribution_proofs/<?= $dist['proof_document'] ?>" 
                                                             class="img-fluid rounded" 
                                                             style="max-height: 300px;">
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Approve Confirmation Modal -->
                                <div class="modal fade" id="approveModal<?= $dist['id'] ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header bg-success text-white">
                                                <h5 class="modal-title">
                                                    <i class="fas fa-check me-2"></i>Approve Distribution
                                                </h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                            </div>
                                            <form method="POST">
                                                <div class="modal-body">
                                                    <p>Are you sure you want to approve this distribution?</p>
                                                    <p><strong>Distribution:</strong> <?= $dist['distribution_code'] ?></p>
                                                    <p><strong>Beneficiary:</strong> <?= htmlspecialchars($dist['beneficiary_name'] ?: 'N/A') ?></p>
                                                    <p><strong>Items:</strong> <?= $dist['total_items'] ?> <?= $dist['distribution_type'] ?> items</p>
                                                </div>
                                                <div class="modal-footer">
                                                    <input type="hidden" name="distribution_id" value="<?= $dist['id'] ?>">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" name="approve_distribution" class="btn btn-success">
                                                        <i class="fas fa-check me-2"></i>Approve Distribution
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <!-- Reject Confirmation Modal -->
                                <div class="modal fade" id="rejectModal<?= $dist['id'] ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header bg-danger text-white">
                                                <h5 class="modal-title">
                                                    <i class="fas fa-times me-2"></i>Reject Distribution
                                                </h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                            </div>
                                            <form method="POST">
                                                <div class="modal-body">
                                                    <p>Are you sure you want to reject this distribution?</p>
                                                    <p><strong>Distribution:</strong> <?= $dist['distribution_code'] ?></p>
                                                    <div class="mb-3">
                                                        <label class="form-label"><strong>Rejection Reason:</strong></label>
                                                        <textarea class="form-control" name="rejection_reason" rows="3" 
                                                                  placeholder="Please specify why you are rejecting this distribution..."
                                                                  required></textarea>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <input type="hidden" name="distribution_id" value="<?= $dist['id'] ?>">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" name="reject_distribution" class="btn btn-danger">
                                                        <i class="fas fa-times me-2"></i>Reject Distribution
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <!-- Proof View Modal -->
                                <?php if (!empty($dist['proof_document'])): ?>
                                <div class="modal fade" id="proofModal<?= $dist['id'] ?>" tabindex="-1">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Distribution Proof</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body text-center">
                                                <img src="../uploads/distribution_proofs/<?= $dist['proof_document'] ?>" 
                                                     class="img-fluid rounded" 
                                                     style="max-height: 70vh;">
                                                <div class="mt-3">
                                                    <p class="text-muted">Proof for distribution: <?= $dist['distribution_code'] ?></p>
                                                </div>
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

    <!-- Create New Distribution Modal -->
    <div class="modal fade" id="createDistributionModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-plus me-2"></i>Create New Distribution
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="create_distribution" value="1">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Distribution Type *</label>
                                    <select class="form-select" name="distribution_type" required>
                                        <option value="">Select Type</option>
                                        <option value="food">Food</option>
                                        <option value="medical">Medical</option>
                                        <option value="clothing">Clothing</option>
                                        <option value="shelter">Shelter</option>
                                        <option value="hygiene">Hygiene</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Distribution Date *</label>
                                    <input type="date" class="form-control" name="distribution_date" required 
                                           min="<?= date('Y-m-d') ?>">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Distribution Time</label>
                                    <input type="time" class="form-control" name="distribution_time">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Region</label>
                                    <input type="text" class="form-control" name="region" placeholder="e.g., North Region, Central Region">
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Location *</label>
                            <input type="text" class="form-control" name="location" required 
                                   placeholder="Specific location/address for distribution">
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Total Items *</label>
                                    <input type="number" class="form-control" name="total_items" required 
                                           min="1" placeholder="Number of items to distribute">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Expected Beneficiaries</label>
                                    <input type="number" class="form-control" name="total_beneficiaries" 
                                           min="0" placeholder="Estimated number of beneficiaries">
                                </div>
                            </div>
                        </div>

                        <!-- Field Officers Assignment -->
                        <div class="assignment-section">
                            <h6><i class="fas fa-user-shield me-2"></i>Assign Field Officers</h6>
                            <?php if (!empty($field_officers)): ?>
                                <div class="team-member-list">
                                    <div class="row">
                                        <?php foreach ($field_officers as $officer): ?>
                                        <div class="col-md-6 mb-2">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" 
                                                       name="field_officers[]" value="<?= $officer['id'] ?>" 
                                                       id="officer_<?= $officer['id'] ?>">
                                                <label class="form-check-label" for="officer_<?= $officer['id'] ?>">
                                                    <?= htmlspecialchars($officer['name']) ?>
                                                </label>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php else: ?>
                                <p class="text-muted mb-0">No field officers available in the system.</p>
                            <?php endif; ?>
                        </div>

                        <!-- Volunteers Assignment -->
                        <div class="assignment-section">
                            <h6><i class="fas fa-hands-helping me-2"></i>Assign Volunteers</h6>
                            <?php if (!empty($volunteers)): ?>
                                <div class="team-member-list">
                                    <div class="row">
                                        <?php foreach ($volunteers as $volunteer): ?>
                                        <div class="col-md-6 mb-2">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" 
                                                       name="volunteers[]" value="<?= $volunteer['id'] ?>" 
                                                       id="volunteer_<?= $volunteer['id'] ?>">
                                                <label class="form-check-label" for="volunteer_<?= $volunteer['id'] ?>">
                                                    <?= htmlspecialchars($volunteer['name']) ?>
                                                </label>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php else: ?>
                                <p class="text-muted mb-0">No volunteers available in the system.</p>
                            <?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <textarea class="form-control" name="notes" rows="3" 
                                      placeholder="Additional notes or instructions for the distribution team..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Create Distribution
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Distribution approvals page loaded');
            
            // Set minimum date to today for distribution date
            const dateInput = document.querySelector('input[name="distribution_date"]');
            if (dateInput && !dateInput.value) {
                dateInput.value = '<?= date("Y-m-d") ?>';
            }
        });
    </script>
</body>
</html>