<?php
session_start();

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

require '../includes/config.php';

$success = '';
$error = '';

// Handle approval/rejection
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['approve_assessment'])) {
        $assessment_id = $_POST['assessment_id'];
        $admin_notes = trim($_POST['admin_notes'] ?? '');
        
        try {
            $stmt = $pdo->prepare("UPDATE needs_assessments SET status = 'approved', admin_notes = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$admin_notes, $assessment_id]);
            
            if ($stmt->rowCount() > 0) {
                $success = "Needs assessment #$assessment_id has been approved!";
            } else {
                $error = "Failed to approve assessment.";
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
    
    if (isset($_POST['reject_assessment'])) {
        $assessment_id = $_POST['assessment_id'];
        $admin_notes = trim($_POST['admin_notes'] ?? '');
        
        try {
            $stmt = $pdo->prepare("UPDATE needs_assessments SET status = 'rejected', admin_notes = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$admin_notes, $assessment_id]);
            
            if ($stmt->rowCount() > 0) {
                $success = "Needs assessment #$assessment_id has been rejected!";
            } else {
                $error = "Failed to reject assessment.";
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
    
    if (isset($_POST['mark_reviewed'])) {
        $assessment_id = $_POST['assessment_id'];
        $admin_notes = trim($_POST['admin_notes'] ?? '');
        
        try {
            $stmt = $pdo->prepare("UPDATE needs_assessments SET status = 'reviewed', admin_notes = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$admin_notes, $assessment_id]);
            
            if ($stmt->rowCount() > 0) {
                $success = "Needs assessment #$assessment_id has been marked as reviewed!";
            } else {
                $error = "Failed to update assessment.";
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}

// Get all needs assessments with field agent information
$stmt = $pdo->prepare("
    SELECT 
        na.*,
        u.name as field_agent_name,
        u.email as field_agent_email
    FROM needs_assessments na
    JOIN users u ON na.field_agent_id = u.id
    WHERE na.status IN ('submitted', 'reviewed', 'approved', 'rejected')
    ORDER BY 
        CASE 
            WHEN na.status = 'submitted' THEN 1
            WHEN na.status = 'reviewed' THEN 2
            WHEN na.status = 'approved' THEN 3
            WHEN na.status = 'rejected' THEN 4
            ELSE 5
        END,
        na.created_at DESC
");
$stmt->execute();
$needs_assessments = $stmt->fetchAll();

// Get statistics
$stats = [
    'total' => count($needs_assessments),
    'submitted' => 0,
    'reviewed' => 0,
    'approved' => 0,
    'rejected' => 0
];

foreach ($needs_assessments as $assessment) {
    switch ($assessment['status']) {
        case 'submitted':
            $stats['submitted']++;
            break;
        case 'reviewed':
            $stats['reviewed']++;
            break;
        case 'approved':
            $stats['approved']++;
            break;
        case 'rejected':
            $stats['rejected']++;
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
            min-width: 250px;
        }
        .ln{
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="container ln mt-4">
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
            <strong>Admin Dashboard</strong> - Review and manage needs assessments submitted by field agents.
        </div>
         <a href="dashboard.php" class="btn btn-outline-secondary">
			<i class="bi bi-arrow-left me-1"></i> Back to Dashboard
		</a>
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body text-center">
                        <h4><?= $stats['total'] ?></h4>
                        <p class="mb-0">Total</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-warning text-dark">
                    <div class="card-body text-center">
                        <h4><?= $stats['submitted'] ?></h4>
                        <p class="mb-0">Pending Review</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body text-center">
                        <h4><?= $stats['approved'] ?></h4>
                        <p class="mb-0">Approved</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-danger text-white">
                    <div class="card-body text-center">
                        <h4><?= $stats['rejected'] ?></h4>
                        <p class="mb-0">Rejected</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Needs Assessments Table -->
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">
                    <i class="fas fa-clipboard-list me-2"></i>Needs Assessments
                    <span class="badge bg-light text-dark ms-2"><?= count($needs_assessments) ?> assessments</span>
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($needs_assessments)): ?>
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle me-2"></i>No needs assessments submitted yet.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>ID</th>
                                    <th>Field Agent</th>
                                    <th>Type</th>
                                    <th>Location</th>
                                    <th>Urgency</th>
                                    <th>Status</th>
                                    <th>Submitted</th>
                                    <th class="action-buttons">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($needs_assessments as $assessment): ?>
                                    <tr>
                                        <td><strong>#<?= $assessment['id'] ?></strong></td>
                                        <td>
                                            <div><strong><?= htmlspecialchars($assessment['field_agent_name']) ?></strong></div>
                                            <small class="text-muted"><?= htmlspecialchars($assessment['field_agent_email']) ?></small>
                                        </td>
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
                                        <td>
                                            <span class="badge urgency-<?= $assessment['urgency'] ?>">
                                                <?= ucfirst($assessment['urgency']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge status-badge bg-<?= 
                                                $assessment['status'] == 'approved' ? 'success' : 
                                                ($assessment['status'] == 'rejected' ? 'danger' : 
                                                ($assessment['status'] == 'submitted' ? 'warning' : 'info'))
                                            ?> text-capitalize"><?= $assessment['status'] ?></span>
                                        </td>
                                        <td><?= date('M j, Y', strtotime($assessment['created_at'])) ?></td>
                                        <td>
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-sm btn-outline-primary btn-interactive" 
                                                        data-bs-toggle="modal" data-bs-target="#viewModal<?= $assessment['id'] ?>">
                                                    <i class="fas fa-eye"></i> Review
                                                </button>
                                            </div>
                                            
                                            <!-- Review Modal -->
                                            <div class="modal fade" id="viewModal<?= $assessment['id'] ?>" tabindex="-1">
                                                <div class="modal-dialog modal-lg">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Review Needs Assessment #<?= $assessment['id'] ?></h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <div class="row">
                                                                <div class="col-md-6">
                                                                    <strong>Field Agent:</strong><br>
                                                                    <?= htmlspecialchars($assessment['field_agent_name']) ?><br>
                                                                    <small class="text-muted"><?= htmlspecialchars($assessment['field_agent_email']) ?></small>
                                                                </div>
                                                                <div class="col-md-6">
                                                                    <strong>Assessment Type:</strong><br>
                                                                    <span class="badge bg-info text-capitalize"><?= $assessment['assessment_type'] ?></span>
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
                                                                    <strong>Current Status:</strong><br>
                                                                    <span class="badge bg-<?= 
                                                                        $assessment['status'] == 'approved' ? 'success' : 
                                                                        ($assessment['status'] == 'rejected' ? 'danger' : 
                                                                        ($assessment['status'] == 'submitted' ? 'warning' : 'info'))
                                                                    ?>"><?= $assessment['status'] ?></span>
                                                                </div>
                                                                <div class="col-md-6">
                                                                    <strong>Submitted:</strong><br>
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
                                                                        <strong>Previous Admin Notes:</strong><br>
                                                                        <?= nl2br(htmlspecialchars($assessment['admin_notes'])) ?>
                                                                    </div>
                                                                </div>
                                                            <?php endif; ?>
                                                            <hr>
                                                            <form method="POST" id="reviewForm<?= $assessment['id'] ?>">
                                                                <input type="hidden" name="assessment_id" value="<?= $assessment['id'] ?>">
                                                                <div class="row">
                                                                    <div class="col-12">
                                                                        <label class="form-label"><strong>Admin Notes:</strong></label>
                                                                        <textarea class="form-control" name="admin_notes" rows="3" 
                                                                                  placeholder="Add notes or feedback for the field agent..."><?= htmlspecialchars($assessment['admin_notes'] ?? '') ?></textarea>
                                                                    </div>
                                                                </div>
                                                            </form>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                            <?php if ($assessment['status'] == 'submitted' || $assessment['status'] == 'reviewed'): ?>
                                                                <button type="submit" form="reviewForm<?= $assessment['id'] ?>" name="mark_reviewed" 
                                                                        class="btn btn-info">
                                                                    <i class="fas fa-check-double me-1"></i>Mark Reviewed
                                                                </button>
                                                                <button type="submit" form="reviewForm<?= $assessment['id'] ?>" name="approve_assessment" 
                                                                        class="btn btn-success" onclick="return confirm('Approve this needs assessment?')">
                                                                    <i class="fas fa-check me-1"></i>Approve
                                                                </button>
                                                                <button type="submit" form="reviewForm<?= $assessment['id'] ?>" name="reject_assessment" 
                                                                        class="btn btn-danger" onclick="return confirm('Reject this needs assessment?')">
                                                                    <i class="fas fa-times me-1"></i>Reject
                                                                </button>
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