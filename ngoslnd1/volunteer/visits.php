<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/auth.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'volunteer') {
    header('Location: ../login.php');
    exit();
}

$volunteer_id = $_SESSION['user_id'];

// Get visit-related assignments
try {
    // Field visits (beneficiary interactions)
    $stmt = $pdo->prepare("
        SELECT va.*, u.name as assigned_by_name
        FROM volunteer_assignments va
        LEFT JOIN users u ON va.assigned_by = u.id
        WHERE va.volunteer_id = ? 
        AND (va.title LIKE '%visit%' OR va.title LIKE '%assessment%' OR va.description LIKE '%beneficiary%' OR va.description LIKE '%field%')
        ORDER BY va.assignment_date DESC
    ");
    $stmt->execute([$volunteer_id]);
    $field_visits = $stmt->fetchAll();

    // Visit statistics
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_visits,
            COUNT(DISTINCT location) as locations_visited,
            SUM(hours_worked) as total_hours,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_visits
        FROM volunteer_assignments 
        WHERE volunteer_id = ? 
        AND (title LIKE '%visit%' OR title LIKE '%assessment%' OR description LIKE '%beneficiary%' OR description LIKE '%field%')
    ");
    $stmt->execute([$volunteer_id]);
    $stats = $stmt->fetch();

} catch (Exception $e) {
    error_log("Visits error: " . $e->getMessage());
    $field_visits = [];
    $stats = ['total_visits' => 0, 'locations_visited' => 0, 'total_hours' => 0, 'completed_visits' => 0];
}

// Handle new visit submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['log_visit'])) {
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $location = $_POST['location'] ?? '';
    $visit_date = $_POST['visit_date'] ?? date('Y-m-d');
    $hours_worked = $_POST['hours_worked'] ?? 0;
    $notes = $_POST['notes'] ?? '';
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO volunteer_assignments 
            (volunteer_id, title, description, location, assignment_date, hours_worked, notes, status, assigned_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'completed', ?)
        ");
        $stmt->execute([$volunteer_id, $title, $description, $location, $visit_date, $hours_worked, $notes, $volunteer_id]);
        
        $_SESSION['success_message'] = "Field visit logged successfully!";
        header("Location: visits.php");
        exit();
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Error logging visit: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Field Visits | TOUMAI NGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1><i class="bi bi-people"></i> Field Visits & Activities</h1>
                    <div>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#logVisitModal">
                            <i class="bi bi-plus-circle"></i> Log New Visit
                        </button>
                        <a href="dashboard.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left"></i> Dashboard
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

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-white bg-primary">
                            <div class="card-body text-center">
                                <h3><?= $stats['total_visits'] ?></h3>
                                <p class="mb-0">Total Visits</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-success">
                            <div class="card-body text-center">
                                <h3><?= $stats['completed_visits'] ?></h3>
                                <p class="mb-0">Completed</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-info">
                            <div class="card-body text-center">
                                <h3><?= $stats['locations_visited'] ?></h3>
                                <p class="mb-0">Locations</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-warning">
                            <div class="card-body text-center">
                                <h3><?= $stats['total_hours'] ?></h3>
                                <p class="mb-0">Total Hours</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Field Visits List -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-list-ul"></i> Field Visits History
                            <span class="badge bg-primary"><?= count($field_visits) ?></span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($field_visits)): ?>
                            <div class="text-center py-5">
                                <i class="bi bi-geo display-1 text-muted"></i>
                                <h4 class="text-muted">No field visits recorded</h4>
                                <p class="text-muted">Log your first field visit to get started.</p>
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#logVisitModal">
                                    <i class="bi bi-plus-circle"></i> Log First Visit
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Visit Type</th>
                                            <th>Location</th>
                                            <th>Date</th>
                                            <th>Status</th>
                                            <th>Hours</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($field_visits as $visit): ?>
                                            <tr>
                                                <td>
                                                    <strong><?= htmlspecialchars($visit['title']) ?></strong>
                                                    <?php if ($visit['description']): ?>
                                                        <br><small class="text-muted"><?= htmlspecialchars(substr($visit['description'], 0, 100)) ?>...</small>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= htmlspecialchars($visit['location'] ?? 'N/A') ?></td>
                                                <td>
                                                    <?= $visit['assignment_date'] ? date('M j, Y', strtotime($visit['assignment_date'])) : 'N/A' ?>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?= 
                                                        $visit['status'] === 'completed' ? 'success' : 
                                                        ($visit['status'] === 'in_progress' ? 'warning' : 
                                                        ($visit['status'] === 'assigned' ? 'info' : 'secondary'))
                                                    ?>">
                                                        <?= ucfirst(str_replace('_', ' ', $visit['status'])) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($visit['hours_worked'] > 0): ?>
                                                        <span class="badge bg-info"><?= $visit['hours_worked'] ?> hours</span>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <button class="btn btn-sm btn-outline-primary" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#visitDetailsModal<?= $visit['id'] ?>">
                                                        <i class="bi bi-eye"></i> Details
                                                    </button>
                                                </td>
                                            </tr>

                                            <!-- Visit Details Modal -->
                                            <div class="modal fade" id="visitDetailsModal<?= $visit['id'] ?>" tabindex="-1">
                                                <div class="modal-dialog modal-lg">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Visit Details</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <h6><?= htmlspecialchars($visit['title']) ?></h6>
                                                            <div class="row mb-3">
                                                                <div class="col-md-6">
                                                                    <strong>Status:</strong> 
                                                                    <span class="badge bg-<?= 
                                                                        $visit['status'] === 'completed' ? 'success' : 
                                                                        ($visit['status'] === 'in_progress' ? 'warning' : 
                                                                        ($visit['status'] === 'assigned' ? 'info' : 'secondary'))
                                                                    ?>">
                                                                        <?= ucfirst(str_replace('_', ' ', $visit['status'])) ?>
                                                                    </span>
                                                                </div>
                                                                <?php if ($visit['assignment_date']): ?>
                                                                    <div class="col-md-6">
                                                                        <strong>Date:</strong> <?= date('F j, Y', strtotime($visit['assignment_date'])) ?>
                                                                    </div>
                                                                <?php endif; ?>
                                                            </div>
                                                            
                                                            <?php if ($visit['description']): ?>
                                                                <div class="mb-3">
                                                                    <strong>Description:</strong>
                                                                    <p><?= nl2br(htmlspecialchars($visit['description'])) ?></p>
                                                                </div>
                                                            <?php endif; ?>
                                                            
                                                            <div class="row">
                                                                <?php if ($visit['location']): ?>
                                                                    <div class="col-md-6">
                                                                        <strong>Location:</strong> <?= htmlspecialchars($visit['location']) ?>
                                                                    </div>
                                                                <?php endif; ?>
                                                                <?php if ($visit['hours_worked'] > 0): ?>
                                                                    <div class="col-md-6">
                                                                        <strong>Hours Worked:</strong> <?= $visit['hours_worked'] ?> hours
                                                                    </div>
                                                                <?php endif; ?>
                                                                <?php if ($visit['assigned_by_name']): ?>
                                                                    <div class="col-md-6">
                                                                        <strong>Assigned by:</strong> <?= htmlspecialchars($visit['assigned_by_name']) ?>
                                                                    </div>
                                                                <?php endif; ?>
                                                            </div>
                                                            
                                                            <?php if ($visit['notes']): ?>
                                                                <div class="mt-3">
                                                                    <strong>Notes:</strong>
                                                                    <div class="border p-3 bg-light rounded">
                                                                        <?= nl2br(htmlspecialchars($visit['notes'])) ?>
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
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Log Visit Modal -->
    <div class="modal fade" id="logVisitModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Log Field Visit</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Visit Type/Title *</label>
                            <input type="text" class="form-control" name="title" required 
                                   placeholder="e.g., Beneficiary Home Visit, Field Assessment, Community Outreach">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3" 
                                      placeholder="Describe the purpose and activities of this visit..."></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Location *</label>
                            <input type="text" class="form-control" name="location" required 
                                   placeholder="e.g., Community Center, Village Name, District">
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Visit Date *</label>
                                    <input type="date" class="form-control" name="visit_date" 
                                           value="<?= date('Y-m-d') ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Hours Worked *</label>
                                    <input type="number" class="form-control" name="hours_worked" 
                                           step="0.5" min="0.5" max="24" value="1" required>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Notes & Observations</label>
                            <textarea class="form-control" name="notes" rows="4" 
                                      placeholder="Record any observations, beneficiary feedback, challenges faced, or follow-up needs..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="log_visit" class="btn btn-primary">Log Visit</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>