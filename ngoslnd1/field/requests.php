<?php
session_start();

// Debug: Check what's in the session
error_log("User ID: " . ($_SESSION['user_id'] ?? 'not set'));
error_log("User Role: " . ($_SESSION['role'] ?? 'not set'));

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Check if user is a field agent - try different possible role names
$field_agent_roles = ['field_officer', 'field_agent', 'field officer', 'field agent', 'officer'];
if (!isset($_SESSION['role']) || !in_array(strtolower($_SESSION['role']), array_map('strtolower', $field_agent_roles))) {
    error_log("Access denied for role: " . $_SESSION['role']);
    header("Location: ../login.php");
    exit();
}

require '../includes/config.php';

$field_agent_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['submit_assessment'])) {
        $assessment_id = $_POST['assessment_id'];
        
        try {
            $stmt = $pdo->prepare("UPDATE needs_assessments SET status = 'submitted', updated_at = NOW() WHERE id = ? AND field_agent_id = ?");
            $stmt->execute([$assessment_id, $field_agent_id]);
            
            if ($stmt->rowCount() > 0) {
                $success = "Needs assessment #$assessment_id has been submitted to admin for approval!";
            } else {
                $error = "Failed to submit assessment. It may not exist or you don't have permission.";
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
    
    if (isset($_POST['withdraw_assessment'])) {
        $assessment_id = $_POST['assessment_id'];
        
        try {
            $stmt = $pdo->prepare("UPDATE needs_assessments SET status = 'draft', updated_at = NOW() WHERE id = ? AND field_agent_id = ?");
            $stmt->execute([$assessment_id, $field_agent_id]);
            
            if ($stmt->rowCount() > 0) {
                $success = "Needs assessment #$assessment_id has been withdrawn and set back to draft!";
            } else {
                $error = "Failed to withdraw assessment.";
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Debug: Log the field agent ID
error_log("Field Agent ID: " . $field_agent_id);

// Get all needs assessments created by this field agent
$stmt = $pdo->prepare("
    SELECT 
        na.*,
        u.name as field_agent_name
    FROM needs_assessments na
    JOIN users u ON na.field_agent_id = u.id
    WHERE na.field_agent_id = ?
    ORDER BY 
        CASE 
            WHEN na.status = 'draft' THEN 1
            WHEN na.status = 'submitted' THEN 2
            WHEN na.status = 'reviewed' THEN 3
            WHEN na.status = 'approved' THEN 4
            WHEN na.status = 'rejected' THEN 5
            ELSE 6
        END,
        na.created_at DESC
");
$stmt->execute([$field_agent_id]);
$needs_assessments = $stmt->fetchAll();

// Debug: Log the number of needs assessments found
error_log("Number of needs assessments found: " . count($needs_assessments));

// Get statistics
$stats = [
    'total_requests' => 0,
    'draft_count' => 0,
    'submitted_count' => 0,
    'approved_count' => 0,
    'rejected_count' => 0,
    'reviewed_count' => 0
];

foreach ($needs_assessments as $assessment) {
    $stats['total_requests']++;
    switch ($assessment['status']) {
        case 'draft':
            $stats['draft_count']++;
            break;
        case 'submitted':
            $stats['submitted_count']++;
            break;
        case 'reviewed':
            $stats['reviewed_count']++;
            break;
        case 'approved':
            $stats['approved_count']++;
            break;
        case 'rejected':
            $stats['rejected_count']++;
            break;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Needs Assessments | TOUMAI NGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .btn-interactive:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            transition: all 0.2s ease;
        }
        .table-hover tbody tr:hover {
            background-color: rgba(0,0,0,0.075);
        }
        .status-badge {
            font-size: 0.8em;
            padding: 0.4em 0.8em;
        }
        .urgency-high { background-color: #dc3545; }
        .urgency-medium { background-color: #ffc107; color: #000; }
        .urgency-low { background-color: #28a745; }
        .urgency-critical { background-color: #6f42c1; }
        .action-buttons {
            min-width: 200px;
        }
    </style>
</head>
<body>
  
    <?php include '../includes/navbar.php'; ?>
    <div class="container mt-4">
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?= $success ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i><?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="alert alert-info">
            <strong>Field Agent Dashboard</strong> - Manage your needs assessments and submit them to admin for approval.
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-2">
                <div class="card bg-primary text-white">
                    <div class="card-body text-center">
                        <h4><?= $stats['total_requests'] ?></h4>
                        <p class="mb-0">Total</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card bg-secondary text-white">
                    <div class="card-body text-center">
                        <h4><?= $stats['draft_count'] ?></h4>
                        <p class="mb-0">Draft</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card bg-warning text-dark">
                    <div class="card-body text-center">
                        <h4><?= $stats['submitted_count'] ?></h4>
                        <p class="mb-0">Pending</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card bg-info text-white">
                    <div class="card-body text-center">
                        <h4><?= $stats['reviewed_count'] ?></h4>
                        <p class="mb-0">Reviewed</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card bg-success text-white">
                    <div class="card-body text-center">
                        <h4><?= $stats['approved_count'] ?></h4>
                        <p class="mb-0">Approved</p>
                    </div>
                </div>
            </div>
            <div class="col-md-2">
                <div class="card bg-danger text-white">
                    <div class="card-body text-center">
                        <h4><?= $stats['rejected_count'] ?></h4>
                        <p class="mb-0">Rejected</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Needs Assessments Table -->
        <div class="card">
            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="fas fa-clipboard-list me-2"></i>My Needs Assessments
                    <span class="badge bg-light text-dark ms-2"><?= count($needs_assessments) ?> assessments</span>
                </h5>
                <div>
                    <!-- <a href="create_assessment.php" class="btn btn-light btn-sm me-2">
                        <i class="fas fa-plus me-1"></i>New Assessment
                    </a> -->
                    <a href="beneficiaries.php" class="btn btn-outline-light btn-sm">
                        <i class="fas fa-users me-1"></i>Beneficiaries
                    </a>
                </div>
            </div>
            <div class="card-body">
                <?php if (empty($needs_assessments)): ?>
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle me-2"></i>No needs assessments created yet.
                        <div class="mt-2">
                            <a href="create_assessment.php" class="btn btn-primary btn-sm me-2">
                                <i class="fas fa-plus me-1"></i>Create First Assessment
                            </a>
                            <a href="dashboard.php" class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-tachometer-alt me-1"></i>Dashboard
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>Type</th>
                                    <th>Location</th>
                                    <th>Population</th>
                                    <th>Urgency</th>
                                    <th>Status</th>
                                    <th>Created</th>
                                    <th class="action-buttons">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($needs_assessments as $assessment): ?>
                                    <tr>
                                        <td><strong>#<?= $assessment['id'] ?></strong></td>
                                        <td>
                                            <span class="badge bg-info text-capitalize">
                                                <?= $assessment['assessment_type'] ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div><strong><?= htmlspecialchars($assessment['location']) ?></strong></div>
                                            <?php if ($assessment['gps_location']): ?>
                                                <small class="text-muted">📍 <?= htmlspecialchars($assessment['gps_location']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= $assessment['population'] ?></td>
                                        <td>
                                            <span class="badge urgency-<?= $assessment['urgency'] ?>">
                                                <?= ucfirst($assessment['urgency']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge status-badge bg-<?= 
                                                $assessment['status'] == 'approved' ? 'success' : 
                                                ($assessment['status'] == 'rejected' ? 'danger' : 
                                                ($assessment['status'] == 'submitted' ? 'warning' :
                                                ($assessment['status'] == 'reviewed' ? 'info' : 'secondary')))
                                            ?> text-capitalize"><?= $assessment['status'] ?></span>
                                        </td>
                                        <td><?= date('M j, Y', strtotime($assessment['created_at'])) ?></td>
                                        <td>
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-sm btn-outline-primary btn-interactive" 
                                                        data-bs-toggle="modal" data-bs-target="#viewModal<?= $assessment['id'] ?>">
                                                    <i class="fas fa-eye"></i> View
                                                </button>
                                                
                                                <?php if ($assessment['status'] == 'draft'): ?>
                                                    <a href="edit_assessment.php?id=<?= $assessment['id'] ?>" class="btn btn-sm btn-outline-warning btn-interactive">
                                                        <i class="fas fa-edit"></i> Edit
                                                    </a>
                                                    <form method="POST" class="d-inline" onsubmit="return confirm('Submit this assessment to admin for approval?')">
                                                        <input type="hidden" name="assessment_id" value="<?= $assessment['id'] ?>">
                                                        <button type="submit" name="submit_assessment" class="btn btn-sm btn-outline-success btn-interactive">
                                                            <i class="fas fa-paper-plane"></i> Submit
                                                        </button>
                                                    </form>
                                                <?php elseif ($assessment['status'] == 'submitted'): ?>
                                                    <form method="POST" class="d-inline" onsubmit="return confirm('Withdraw this assessment from admin review?')">
                                                        <input type="hidden" name="assessment_id" value="<?= $assessment['id'] ?>">
                                                        <button type="submit" name="withdraw_assessment" class="btn btn-sm btn-outline-secondary btn-interactive">
                                                            <i class="fas fa-undo"></i> Withdraw
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <!-- View Modal -->
                                            <div class="modal fade" id="viewModal<?= $assessment['id'] ?>" tabindex="-1">
                                                <div class="modal-dialog modal-lg">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Needs Assessment #<?= $assessment['id'] ?></h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <div class="row">
                                                                <div class="col-md-6">
                                                                    <strong>Assessment Type:</strong><br>
                                                                    <span class="badge bg-info text-capitalize"><?= $assessment['assessment_type'] ?></span>
                                                                </div>
                                                                <div class="col-md-6">
                                                                    <strong>Field Agent:</strong><br>
                                                                    <?= htmlspecialchars($assessment['field_agent_name']) ?>
                                                                </div>
                                                            </div>
                                                            <hr>
                                                            <div class="row">
                                                                <div class="col-md-6">
                                                                    <strong>Location:</strong><br>
                                                                    <?= htmlspecialchars($assessment['location']) ?>
                                                                    <?php if ($assessment['gps_location']): ?>
                                                                        <br><small class="text-muted">📍 <?= htmlspecialchars($assessment['gps_location']) ?></small>
                                                                    <?php endif; ?>
                                                                </div>
                                                                <div class="col-md-3">
                                                                    <strong>Population:</strong><br>
                                                                    <?= $assessment['population'] ?>
                                                                </div>
                                                                <div class="col-md-3">
                                                                    <strong>Urgency:</strong><br>
                                                                    <span class="badge urgency-<?= $assessment['urgency'] ?>">
                                                                        <?= ucfirst($assessment['urgency']) ?>
                                                                    </span>
                                                                </div>
                                                            </div>
                                                            <hr>
                                                            <div class="row">
                                                                <div class="col-md-6">
                                                                    <strong>Status:</strong><br>
                                                                    <span class="badge bg-<?= 
                                                                        $assessment['status'] == 'approved' ? 'success' : 
                                                                        ($assessment['status'] == 'rejected' ? 'danger' : 
                                                                        ($assessment['status'] == 'submitted' ? 'warning' :
                                                                        ($assessment['status'] == 'reviewed' ? 'info' : 'secondary')))
                                                                    ?>"><?= $assessment['status'] ?></span>
                                                                </div>
                                                                <div class="col-md-6">
                                                                    <strong>Created:</strong><br>
                                                                    <?= date('F j, Y \a\t g:i A', strtotime($assessment['created_at'])) ?>
                                                                </div>
                                                            </div>
                                                            <hr>
                                                            <div class="row">
                                                                <div class="col-12">
                                                                    <strong>Description:</strong><br>
                                                                    <?= nl2br(htmlspecialchars($assessment['description'])) ?>
                                                                </div>
                                                            </div>
                                                            <hr>
                                                            <div class="row">
                                                                <div class="col-12">
                                                                    <strong>Identified Needs:</strong><br>
                                                                    <?= nl2br(htmlspecialchars($assessment['needs'])) ?>
                                                                </div>
                                                            </div>
                                                            <?php if ($assessment['admin_notes']): ?>
                                                                <hr>
                                                                <div class="row">
                                                                    <div class="col-12">
                                                                        <strong>Admin Notes:</strong><br>
                                                                        <?= nl2br(htmlspecialchars($assessment['admin_notes'])) ?>
                                                                    </div>
                                                                </div>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                            <?php if ($assessment['status'] == 'draft'): ?>
                                                                <a href="edit_assessment.php?id=<?= $assessment['id'] ?>" class="btn btn-warning">
                                                                    <i class="fas fa-edit me-1"></i>Edit
                                                                </a>
                                                                <form method="POST" class="d-inline" onsubmit="return confirm('Submit this assessment to admin for approval?')">
                                                                    <input type="hidden" name="assessment_id" value="<?= $assessment['id'] ?>">
                                                                    <button type="submit" name="submit_assessment" class="btn btn-success">
                                                                        <i class="fas fa-paper-plane me-1"></i>Submit to Admin
                                                                    </button>
                                                                </form>
                                                            <?php elseif ($assessment['status'] == 'submitted'): ?>
                                                                <form method="POST" class="d-inline" onsubmit="return confirm('Withdraw this assessment from admin review?')">
                                                                    <input type="hidden" name="assessment_id" value="<?= $assessment['id'] ?>">
                                                                    <button type="submit" name="withdraw_assessment" class="btn btn-secondary">
                                                                        <i class="fas fa-undo me-1"></i>Withdraw
                                                                    </button>
                                                                </form>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php include '../includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const buttons = document.querySelectorAll('.btn-interactive');
            buttons.forEach(button => {
                button.addEventListener('click', function() {
                    this.style.transform = 'translateY(0)';
                    setTimeout(() => {
                        this.style.transform = '';
                    }, 150);
                });
            });
        });
    </script>
</body>
</html>