<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/auth.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'volunteer') {
    header('Location: ../login.php');
    exit();
}

$volunteer_id = $_SESSION['user_id'];

// Get distribution-related assignments
try {
    // Upcoming distributions
    $stmt = $pdo->prepare("
        SELECT va.*, u.name as assigned_by_name
        FROM volunteer_assignments va
        LEFT JOIN users u ON va.assigned_by = u.id
        WHERE va.volunteer_id = ? 
        AND (va.title LIKE '%distribution%' OR va.title LIKE '%delivery%' OR va.description LIKE '%distribution%')
        AND va.status IN ('assigned', 'in_progress')
        AND (va.assignment_date >= CURDATE() OR va.assignment_date IS NULL)
        ORDER BY va.assignment_date ASC
    ");
    $stmt->execute([$volunteer_id]);
    $upcoming_distributions = $stmt->fetchAll();

    // Completed distributions
    $stmt = $pdo->prepare("
        SELECT va.*, u.name as assigned_by_name
        FROM volunteer_assignments va
        LEFT JOIN users u ON va.assigned_by = u.id
        WHERE va.volunteer_id = ? 
        AND (va.title LIKE '%distribution%' OR va.title LIKE '%delivery%' OR va.description LIKE '%distribution%')
        AND va.status = 'completed'
        ORDER BY va.assignment_date DESC
    ");
    $stmt->execute([$volunteer_id]);
    $completed_distributions = $stmt->fetchAll();

    // Distribution statistics
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status IN ('assigned', 'in_progress') THEN 1 ELSE 0 END) as upcoming,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
            SUM(hours_worked) as total_hours
        FROM volunteer_assignments 
        WHERE volunteer_id = ? 
        AND (title LIKE '%distribution%' OR title LIKE '%delivery%' OR description LIKE '%distribution%')
    ");
    $stmt->execute([$volunteer_id]);
    $stats = $stmt->fetch();

} catch (Exception $e) {
    error_log("Distributions error: " . $e->getMessage());
    $upcoming_distributions = $completed_distributions = [];
    $stats = ['total' => 0, 'upcoming' => 0, 'completed' => 0, 'total_hours' => 0];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Distributions | TOUMAI NGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1><i class="bi bi-truck"></i> Distributions</h1>
                    <a href="dashboard.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> Back to Dashboard
                    </a>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-white bg-primary">
                            <div class="card-body text-center">
                                <h3><?= $stats['total'] ?></h3>
                                <p class="mb-0">Total Distributions</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-warning">
                            <div class="card-body text-center">
                                <h3><?= $stats['upcoming'] ?></h3>
                                <p class="mb-0">Upcoming</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-success">
                            <div class="card-body text-center">
                                <h3><?= $stats['completed'] ?></h3>
                                <p class="mb-0">Completed</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-info">
                            <div class="card-body text-center">
                                <h3><?= $stats['total_hours'] ?></h3>
                                <p class="mb-0">Total Hours</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Upcoming Distributions -->
                <div class="card mb-4">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0">
                            <i class="bi bi-clock"></i> Upcoming Distributions
                            <span class="badge bg-dark"><?= count($upcoming_distributions) ?></span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($upcoming_distributions)): ?>
                            <div class="text-center py-4">
                                <i class="bi bi-calendar-x display-1 text-muted"></i>
                                <p class="text-muted">No upcoming distributions scheduled.</p>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach ($upcoming_distributions as $distribution): ?>
                                    <div class="col-md-6 mb-3">
                                        <div class="card distribution-card">
                                            <div class="card-body">
                                                <h6 class="card-title"><?= htmlspecialchars($distribution['title']) ?></h6>
                                                
                                                <div class="distribution-details">
                                                    <?php if ($distribution['location']): ?>
                                                        <p class="mb-1">
                                                            <i class="bi bi-geo-alt"></i> 
                                                            <strong>Location:</strong> <?= htmlspecialchars($distribution['location']) ?>
                                                        </p>
                                                    <?php endif; ?>
                                                    
                                                    <?php if ($distribution['assignment_date']): ?>
                                                        <p class="mb-1">
                                                            <i class="bi bi-calendar"></i> 
                                                            <strong>Date:</strong> <?= date('F j, Y', strtotime($distribution['assignment_date'])) ?>
                                                        </p>
                                                    <?php endif; ?>
                                                    
                                                    <?php if ($distribution['start_time'] && $distribution['end_time']): ?>
                                                        <p class="mb-1">
                                                            <i class="bi bi-clock"></i> 
                                                            <strong>Time:</strong> <?= date('g:i A', strtotime($distribution['start_time'])) ?> - <?= date('g:i A', strtotime($distribution['end_time'])) ?>
                                                        </p>
                                                    <?php endif; ?>
                                                    
                                                    <?php if ($distribution['description']): ?>
                                                        <p class="small text-muted mb-2">
                                                            <?= htmlspecialchars(substr($distribution['description'], 0, 150)) ?>...
                                                        </p>
                                                    <?php endif; ?>
                                                </div>
                                                
                                                <div class="d-flex justify-content-between align-items-center mt-3">
                                                    <span class="badge bg-<?= $distribution['status'] === 'in_progress' ? 'warning' : 'info' ?>">
                                                        <?= ucfirst(str_replace('_', ' ', $distribution['status'])) ?>
                                                    </span>
                                                    
                                                    <?php if ($distribution['status'] === 'assigned'): ?>
                                                        <form method="POST" action="assignments.php">
                                                            <input type="hidden" name="assignment_id" value="<?= $distribution['id'] ?>">
                                                            <input type="hidden" name="status" value="in_progress">
                                                            <button type="submit" name="update_assignment_status" 
                                                                    class="btn btn-sm btn-warning">
                                                                <i class="bi bi-play-circle"></i> Start
                                                            </button>
                                                        </form>
                                                    <?php else: ?>
                                                        <a href="assignments.php" class="btn btn-sm btn-outline-primary">
                                                            <i class="bi bi-arrow-right"></i> Manage
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Completed Distributions -->
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-check-circle"></i> Completed Distributions
                            <span class="badge bg-light text-dark"><?= count($completed_distributions) ?></span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($completed_distributions)): ?>
                            <div class="text-center py-4">
                                <i class="bi bi-inbox display-1 text-muted"></i>
                                <p class="text-muted">No completed distributions yet.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Distribution</th>
                                            <th>Location</th>
                                            <th>Date</th>
                                            <th>Hours</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($completed_distributions as $distribution): ?>
                                            <tr>
                                                <td>
                                                    <strong><?= htmlspecialchars($distribution['title']) ?></strong>
                                                    <?php if ($distribution['description']): ?>
                                                        <br><small class="text-muted"><?= htmlspecialchars(substr($distribution['description'], 0, 100)) ?>...</small>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= htmlspecialchars($distribution['location'] ?? 'N/A') ?></td>
                                                <td>
                                                    <?= $distribution['assignment_date'] ? date('M j, Y', strtotime($distribution['assignment_date'])) : 'N/A' ?>
                                                </td>
                                                <td>
                                                    <span class="badge bg-info"><?= $distribution['hours_worked'] ?> hours</span>
                                                </td>
                                                <td>
                                                    <a href="assignments.php" class="btn btn-sm btn-outline-primary">
                                                        <i class="bi bi-eye"></i> View
                                                    </a>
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
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        .distribution-card {
            border-left: 4px solid #ffc107;
            transition: transform 0.2s;
        }
        .distribution-card:hover {
            transform: translateY(-2px);
        }
    </style>
</body>
</html>