<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/auth.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'volunteer') {
    header('Location: ../login.php');
    exit();
}

$volunteer_id = $_SESSION['user_id'];
$volunteer_name = $_SESSION['name'];

// Handle filters
$filter = $_GET['filter'] ?? 'all';
$status_filter = $_GET['status'] ?? '';

// Build query based on filters
$where_conditions = ["va.volunteer_id = ?"];
$params = [$volunteer_id];

if ($status_filter) {
    $where_conditions[] = "va.status = ?";
    $params[] = $status_filter;
}

if ($filter === 'upcoming') {
    $where_conditions[] = "va.status IN ('assigned', 'in_progress')";
    $where_conditions[] = "(va.assignment_date >= CURDATE() OR va.assignment_date IS NULL)";
} elseif ($filter === 'completed') {
    $where_conditions[] = "va.status = 'completed'";
} elseif ($filter === 'active') {
    $where_conditions[] = "va.status IN ('assigned', 'in_progress')";
}

$where_clause = implode(' AND ', $where_conditions);

// Get assignments
try {
    $stmt = $pdo->prepare("
        SELECT va.*, u.name as assigned_by_name
        FROM volunteer_assignments va
        LEFT JOIN users u ON va.assigned_by = u.id
        WHERE $where_clause
        ORDER BY 
            CASE 
                WHEN va.status = 'in_progress' THEN 1
                WHEN va.status = 'assigned' THEN 2
                WHEN va.status = 'pending' THEN 3
                WHEN va.status = 'completed' THEN 4
                ELSE 5
            END,
            va.assignment_date ASC,
            va.created_at DESC
    ");
    $stmt->execute($params);
    $assignments = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Assignments error: " . $e->getMessage());
    $assignments = [];
}

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_assignment_status'])) {
        $assignment_id = $_POST['assignment_id'];
        $new_status = $_POST['status'];
        $hours_worked = $_POST['hours_worked'] ?? 0;
        $completion_notes = $_POST['completion_notes'] ?? '';
        
        try {
            $stmt = $pdo->prepare("UPDATE volunteer_assignments 
                                  SET status = ?, hours_worked = ?, notes = CONCAT(COALESCE(notes, ''), ?),
                                  updated_at = NOW()
                                  WHERE id = ? AND volunteer_id = ?");
            $notes_append = ($completion_notes ? "\n\nCompleted: " . $completion_notes : "");
            $stmt->execute([$new_status, $hours_worked, $notes_append, $assignment_id, $volunteer_id]);
            
            $_SESSION['success_message'] = "Assignment status updated successfully!";
            header("Location: assignments.php");
            exit();
        } catch (Exception $e) {
            $_SESSION['error_message'] = "Error updating assignment: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Assignments | TOUMAI NGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1><i class="bi bi-list-task"></i> My Assignments</h1>
                    <div class="btn-group">
                        <a href="dashboard.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Back to Dashboard
                        </a>
                    </div>
                </div>

                <!-- Success/Error Messages -->
                <?php if (isset($_SESSION['success_message'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <?= htmlspecialchars($_SESSION['success_message']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['success_message']); ?>
                <?php endif; ?>

                <?php if (isset($_SESSION['error_message'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <?= htmlspecialchars($_SESSION['error_message']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['error_message']); ?>
                <?php endif; ?>

                <!-- Filter Buttons -->
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="btn-group" role="group">
                            <a href="assignments.php" class="btn btn-outline-primary <?= $filter === 'all' ? 'active' : '' ?>">All</a>
                            <a href="assignments.php?filter=active" class="btn btn-outline-warning <?= $filter === 'active' ? 'active' : '' ?>">Active</a>
                            <a href="assignments.php?filter=upcoming" class="btn btn-outline-info <?= $filter === 'upcoming' ? 'active' : '' ?>">Upcoming</a>
                            <a href="assignments.php?filter=completed" class="btn btn-outline-success <?= $filter === 'completed' ? 'active' : '' ?>">Completed</a>
                        </div>
                        
                        <div class="btn-group ms-2" role="group">
                            <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                                Status Filter
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="assignments.php?status=assigned">Assigned</a></li>
                                <li><a class="dropdown-item" href="assignments.php?status=in_progress">In Progress</a></li>
                                <li><a class="dropdown-item" href="assignments.php?status=completed">Completed</a></li>
                                <li><a class="dropdown-item" href="assignments.php?status=pending">Pending</a></li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Assignments List -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <?= ucfirst($filter) ?> Assignments 
                            <span class="badge bg-primary"><?= count($assignments) ?></span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($assignments)): ?>
                            <div class="text-center py-5">
                                <i class="bi bi-inbox display-1 text-muted"></i>
                                <h4 class="text-muted">No assignments found</h4>
                                <p class="text-muted">You don't have any <?= $filter ?> assignments at the moment.</p>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach ($assignments as $assignment): ?>
                                    <div class="col-md-6 mb-4">
                                        <div class="card h-100 assignment-card assignment-<?= $assignment['status'] ?>">
                                            <div class="card-header d-flex justify-content-between align-items-center">
                                                <h6 class="mb-0"><?= htmlspecialchars($assignment['title']) ?></h6>
                                                <span class="badge bg-<?= 
                                                    $assignment['status'] === 'completed' ? 'success' : 
                                                    ($assignment['status'] === 'in_progress' ? 'warning' : 
                                                    ($assignment['status'] === 'assigned' ? 'info' : 
                                                    ($assignment['status'] === 'cancelled' ? 'danger' : 'secondary')))
                                                ?>">
                                                    <?= ucfirst(str_replace('_', ' ', $assignment['status'])) ?>
                                                </span>
                                            </div>
                                            <div class="card-body">
                                                <?php if ($assignment['description']): ?>
                                                    <p class="card-text"><?= htmlspecialchars($assignment['description']) ?></p>
                                                <?php endif; ?>
                                                
                                                <div class="assignment-details">
                                                    <?php if ($assignment['location']): ?>
                                                        <p class="mb-1">
                                                            <i class="bi bi-geo-alt"></i> 
                                                            <strong>Location:</strong> <?= htmlspecialchars($assignment['location']) ?>
                                                        </p>
                                                    <?php endif; ?>
                                                    
                                                    <?php if ($assignment['assignment_date']): ?>
                                                        <p class="mb-1">
                                                            <i class="bi bi-calendar"></i> 
                                                            <strong>Date:</strong> <?= date('M j, Y', strtotime($assignment['assignment_date'])) ?>
                                                        </p>
                                                    <?php endif; ?>
                                                    
                                                    <?php if ($assignment['start_time'] && $assignment['end_time']): ?>
                                                        <p class="mb-1">
                                                            <i class="bi bi-clock"></i> 
                                                            <strong>Time:</strong> <?= date('g:i A', strtotime($assignment['start_time'])) ?> - <?= date('g:i A', strtotime($assignment['end_time'])) ?>
                                                        </p>
                                                    <?php endif; ?>
                                                    
                                                    <?php if ($assignment['hours_worked'] > 0): ?>
                                                        <p class="mb-1">
                                                            <i class="bi bi-clock-history"></i> 
                                                            <strong>Hours Worked:</strong> <?= $assignment['hours_worked'] ?> hours
                                                        </p>
                                                    <?php endif; ?>
                                                    
                                                    <?php if ($assignment['assigned_by_name']): ?>
                                                        <p class="mb-1">
                                                            <i class="bi bi-person"></i> 
                                                            <strong>Assigned by:</strong> <?= htmlspecialchars($assignment['assigned_by_name']) ?>
                                                        </p>
                                                    <?php endif; ?>
                                                </div>
                                                
                                                <?php if ($assignment['notes']): ?>
                                                    <div class="mt-3">
                                                        <strong>Notes:</strong>
                                                        <p class="small text-muted"><?= nl2br(htmlspecialchars($assignment['notes'])) ?></p>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="card-footer">
                                                <div class="btn-group w-100">
                                                    <?php if (in_array($assignment['status'], ['pending', 'assigned'])): ?>
                                                        <form method="POST" class="d-inline flex-fill">
                                                            <input type="hidden" name="assignment_id" value="<?= $assignment['id'] ?>">
                                                            <input type="hidden" name="status" value="in_progress">
                                                            <button type="submit" name="update_assignment_status" 
                                                                    class="btn btn-warning btn-sm w-100">
                                                                <i class="bi bi-play-circle"></i> Start Work
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                    
                                                    <?php if ($assignment['status'] === 'in_progress'): ?>
                                                        <button type="button" class="btn btn-success btn-sm flex-fill" 
                                                                data-bs-toggle="modal" data-bs-target="#completionModal<?= $assignment['id'] ?>">
                                                            <i class="bi bi-check-circle"></i> Complete
                                                        </button>
                                                    <?php endif; ?>
                                                    
                                                    <button type="button" class="btn btn-info btn-sm flex-fill" 
                                                            data-bs-toggle="modal" data-bs-target="#detailsModal<?= $assignment['id'] ?>">
                                                        <i class="bi bi-eye"></i> Details
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Completion Modal -->
                                    <div class="modal fade" id="completionModal<?= $assignment['id'] ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Complete Assignment</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form method="POST">
                                                    <div class="modal-body">
                                                        <input type="hidden" name="assignment_id" value="<?= $assignment['id'] ?>">
                                                        <input type="hidden" name="status" value="completed">
                                                        <div class="mb-3">
                                                            <label class="form-label">Hours Worked</label>
                                                            <input type="number" class="form-control" name="hours_worked" 
                                                                   step="0.5" min="0.5" max="24" value="<?= $assignment['hours_worked'] ?: '0' ?>" required>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label">Completion Notes</label>
                                                            <textarea class="form-control" name="completion_notes" 
                                                                      rows="4" placeholder="Describe what was accomplished, any challenges faced, or additional information..."></textarea>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" name="update_assignment_status" class="btn btn-success">Mark Complete</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Details Modal -->
                                    <div class="modal fade" id="detailsModal<?= $assignment['id'] ?>" tabindex="-1">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Assignment Details</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <h6><?= htmlspecialchars($assignment['title']) ?></h6>
                                                    <div class="row mb-3">
                                                        <div class="col-md-6">
                                                            <strong>Status:</strong> 
                                                            <span class="badge bg-<?= 
                                                                $assignment['status'] === 'completed' ? 'success' : 
                                                                ($assignment['status'] === 'in_progress' ? 'warning' : 
                                                                ($assignment['status'] === 'assigned' ? 'info' : 
                                                                ($assignment['status'] === 'cancelled' ? 'danger' : 'secondary')))
                                                            ?>">
                                                                <?= ucfirst(str_replace('_', ' ', $assignment['status'])) ?>
                                                            </span>
                                                        </div>
                                                        <?php if ($assignment['assignment_date']): ?>
                                                            <div class="col-md-6">
                                                                <strong>Date:</strong> <?= date('F j, Y', strtotime($assignment['assignment_date'])) ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    
                                                    <?php if ($assignment['description']): ?>
                                                        <div class="mb-3">
                                                            <strong>Description:</strong>
                                                            <p><?= nl2br(htmlspecialchars($assignment['description'])) ?></p>
                                                        </div>
                                                    <?php endif; ?>
                                                    
                                                    <div class="row">
                                                        <?php if ($assignment['location']): ?>
                                                            <div class="col-md-6">
                                                                <strong>Location:</strong> <?= htmlspecialchars($assignment['location']) ?>
                                                            </div>
                                                        <?php endif; ?>
                                                        <?php if ($assignment['start_time'] && $assignment['end_time']): ?>
                                                            <div class="col-md-6">
                                                                <strong>Time:</strong> <?= date('g:i A', strtotime($assignment['start_time'])) ?> - <?= date('g:i A', strtotime($assignment['end_time'])) ?>
                                                            </div>
                                                        <?php endif; ?>
                                                        <?php if ($assignment['hours_worked'] > 0): ?>
                                                            <div class="col-md-6">
                                                                <strong>Hours Worked:</strong> <?= $assignment['hours_worked'] ?> hours
                                                            </div>
                                                        <?php endif; ?>
                                                        <?php if ($assignment['assigned_by_name']): ?>
                                                            <div class="col-md-6">
                                                                <strong>Assigned by:</strong> <?= htmlspecialchars($assignment['assigned_by_name']) ?>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    
                                                    <?php if ($assignment['notes']): ?>
                                                        <div class="mt-3">
                                                            <strong>Notes:</strong>
                                                            <div class="border p-3 bg-light rounded">
                                                                <?= nl2br(htmlspecialchars($assignment['notes'])) ?>
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        .assignment-card {
            border-left: 4px solid;
            transition: transform 0.2s;
        }
        .assignment-card:hover {
            transform: translateY(-2px);
        }
        .assignment-pending { border-left-color: #6c757d; }
        .assignment-assigned { border-left-color: #0dcaf0; }
        .assignment-in_progress { border-left-color: #ffc107; }
        .assignment-completed { border-left-color: #198754; }
        .assignment-cancelled { border-left-color: #dc3545; }
    </style>
</body>
</html>