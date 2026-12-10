<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Check if user is a volunteer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'volunteer') {
    header('Location: ../login.php');
    exit();
}

$volunteer_id = $_SESSION['user_id'];
$volunteer_name = $_SESSION['name'];

// Get volunteer statistics and data using your volunteer_assignments table
try {
    // Task statistics from volunteer_assignments
    $stmt = $pdo->prepare("SELECT COUNT(*) as total,
                           SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                           SUM(CASE WHEN status = 'assigned' THEN 1 ELSE 0 END) as assigned,
                           SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                           SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                           SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled
                           FROM volunteer_assignments WHERE volunteer_id = ?");
    $stmt->execute([$volunteer_id]);
    $task_stats = $stmt->fetch();

    // Distribution statistics (using volunteer_assignments with distribution-related tasks)
    $stmt = $pdo->prepare("SELECT COUNT(*) as total,
                           SUM(CASE WHEN status IN ('assigned', 'in_progress') THEN 1 ELSE 0 END) as upcoming,
                           SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
                           FROM volunteer_assignments 
                           WHERE volunteer_id = ? 
                           AND (title LIKE '%distribution%' OR title LIKE '%delivery%' OR description LIKE '%distribution%')");
    $stmt->execute([$volunteer_id]);
    $distribution_stats = $stmt->fetch();

    // Beneficiary interaction stats (using volunteer_assignments with beneficiary-related tasks)
    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT location) as total_locations,
                           COUNT(*) as total_interactions
                           FROM volunteer_assignments 
                           WHERE volunteer_id = ? 
                           AND (title LIKE '%visit%' OR title LIKE '%assessment%' OR description LIKE '%beneficiary%')");
    $stmt->execute([$volunteer_id]);
    $interaction_stats = $stmt->fetch();

    // Volunteer hours this month from volunteer_assignments
    $stmt = $pdo->prepare("SELECT SUM(hours_worked) as total_hours 
                           FROM volunteer_assignments 
                           WHERE volunteer_id = ? 
                           AND MONTH(assignment_date) = MONTH(CURRENT_DATE())
                           AND status = 'completed'");
    $stmt->execute([$volunteer_id]);
    $hours_data = $stmt->fetch();
    $monthly_hours = $hours_data['total_hours'] ?? 0;

    // Total hours worked overall
    $stmt = $pdo->prepare("SELECT SUM(hours_worked) as total_hours 
                           FROM volunteer_assignments 
                           WHERE volunteer_id = ? 
                           AND status = 'completed'");
    $stmt->execute([$volunteer_id]);
    $total_hours_data = $stmt->fetch();
    $total_hours = $total_hours_data['total_hours'] ?? 0;

    // Recent assignments/tasks
    $stmt = $pdo->prepare("SELECT va.*, u.name as assigned_by_name
                          FROM volunteer_assignments va
                          LEFT JOIN users u ON va.assigned_by = u.id
                          WHERE va.volunteer_id = ?
                          ORDER BY va.assignment_date DESC, va.created_at DESC 
                          LIMIT 5");
    $stmt->execute([$volunteer_id]);
    $recent_assignments = $stmt->fetchAll();

    // Upcoming assignments (assigned/in_progress with future dates)
    $stmt = $pdo->prepare("SELECT va.*, u.name as assigned_by_name
                          FROM volunteer_assignments va
                          LEFT JOIN users u ON va.assigned_by = u.id
                          WHERE va.volunteer_id = ? 
                          AND va.status IN ('assigned', 'in_progress')
                          AND (va.assignment_date >= CURDATE() OR va.assignment_date IS NULL)
                          ORDER BY va.assignment_date ASC 
                          LIMIT 5");
    $stmt->execute([$volunteer_id]);
    $upcoming_assignments = $stmt->fetchAll();

    // Recent beneficiary interactions (visits/assessments)
    $stmt = $pdo->prepare("SELECT va.*, u.name as assigned_by_name
                          FROM volunteer_assignments va
                          LEFT JOIN users u ON va.assigned_by = u.id
                          WHERE va.volunteer_id = ? 
                          AND (va.title LIKE '%visit%' OR va.title LIKE '%assessment%' OR va.description LIKE '%beneficiary%')
                          ORDER BY va.assignment_date DESC 
                          LIMIT 5");
    $stmt->execute([$volunteer_id]);
    $recent_interactions = $stmt->fetchAll();

    // Unread messages count using existing messages table
    $stmt = $pdo->prepare("SELECT COUNT(*) as unread 
                          FROM messages 
                          WHERE recipient_id = ? 
                          AND recipient_type = 'specific' 
                          AND status = 'unread'");
    $stmt->execute([$volunteer_id]);
    $unread_messages = $stmt->fetchColumn();

    // Recent messages for the volunteer
    $stmt = $pdo->prepare("SELECT m.*, u.name as sender_name, u.role as sender_role
                          FROM messages m
                          JOIN users u ON m.sender_id = u.id
                          WHERE m.recipient_id = ? 
                          AND m.recipient_type = 'specific'
                          ORDER BY m.created_at DESC 
                          LIMIT 5");
    $stmt->execute([$volunteer_id]);
    $recent_messages = $stmt->fetchAll();

    // Announcements (messages sent to all volunteers)
    $stmt = $pdo->prepare("SELECT m.*, u.name as sender_name
                          FROM messages m
                          JOIN users u ON m.sender_id = u.id
                          WHERE m.recipient_type = 'all'
                          ORDER BY m.created_at DESC 
                          LIMIT 3");
    $stmt->execute();
    $recent_announcements = $stmt->fetchAll();

} catch (Exception $e) {
    error_log("Volunteer dashboard error: " . $e->getMessage());
    // Initialize empty arrays to prevent errors
    $task_stats = $distribution_stats = $interaction_stats = [];
    $recent_assignments = $upcoming_assignments = $recent_interactions = [];
    $recent_messages = $recent_announcements = [];
    $unread_messages = 0;
    $monthly_hours = 0;
    $total_hours = 0;
}

// Handle assignment status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_assignment_status'])) {
        $assignment_id = $_POST['assignment_id'];
        $new_status = $_POST['status'];
        $hours_worked = $_POST['hours_worked'] ?? 0;
        $completion_notes = $_POST['completion_notes'] ?? '';
        
        try {
            // Update assignment status and hours worked
            $stmt = $pdo->prepare("UPDATE volunteer_assignments 
                                  SET status = ?, hours_worked = ?, notes = CONCAT(COALESCE(notes, ''), ?),
                                  updated_at = NOW()
                                  WHERE id = ? AND volunteer_id = ?");
            $notes_append = ($completion_notes ? "\n\nCompleted: " . $completion_notes : "");
            $stmt->execute([$new_status, $hours_worked, $notes_append, $assignment_id, $volunteer_id]);
            
            $_SESSION['success_message'] = "Assignment status updated successfully!";
            header("Location: dashboard.php");
            exit();
        } catch (Exception $e) {
            $_SESSION['error_message'] = "Error updating assignment: " . $e->getMessage();
        }
    }
    
    // Mark message as read
    if (isset($_POST['mark_message_read'])) {
        $message_id = $_POST['message_id'];
        
        try {
            $stmt = $pdo->prepare("UPDATE messages SET status = 'read' WHERE id = ? AND recipient_id = ?");
            $stmt->execute([$message_id, $volunteer_id]);
            
            $_SESSION['success_message'] = "Message marked as read!";
            header("Location: dashboard.php");
            exit();
        } catch (Exception $e) {
            $_SESSION['error_message'] = "Error updating message: " . $e->getMessage();
        }
    }
    
    // Log hours worked
    if (isset($_POST['log_hours'])) {
        $assignment_id = $_POST['assignment_id'];
        $hours = $_POST['hours'] ?? 0;
        $date_worked = $_POST['date_worked'] ?? date('Y-m-d');
        
        try {
            $stmt = $pdo->prepare("UPDATE volunteer_assignments 
                                  SET hours_worked = hours_worked + ?, 
                                  updated_at = NOW()
                                  WHERE id = ? AND volunteer_id = ?");
            $stmt->execute([$hours, $assignment_id, $volunteer_id]);
            
            $_SESSION['success_message'] = "Hours logged successfully!";
            header("Location: dashboard.php");
            exit();
        } catch (Exception $e) {
            $_SESSION['error_message'] = "Error logging hours: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Volunteer Dashboard | TOUMAI NGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --volunteer-primary: #198754;
            --volunteer-secondary: #20c997;
            --volunteer-light: #e8f5e8;
        }
        
        .dashboard-header {
            background: linear-gradient(135deg, var(--volunteer-primary) 0%, #0d6efd 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
            margin-bottom: 1.5rem;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            margin: 0 auto 15px;
        }
        
        .assignment-card {
            border-left: 4px solid;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
        }
        
        .assignment-pending { border-left-color: #6c757d; }
        .assignment-assigned { border-left-color: #0dcaf0; }
        .assignment-in_progress { border-left-color: #ffc107; }
        .assignment-completed { border-left-color: #198754; }
        .assignment-cancelled { border-left-color: #dc3545; }
        
        .distribution-card {
            background: var(--volunteer-light);
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
        }
        
        .interaction-item {
            border-left: 3px solid var(--volunteer-secondary);
            padding-left: 1rem;
            margin-bottom: 1rem;
        }
        
        .quick-action-btn {
            transition: all 0.3s ease;
        }
        
        .quick-action-btn:hover {
            transform: scale(1.05);
        }
        
        .announcement-card {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
        }
        
        .message-item {
            border-left: 3px solid #0d6efd;
            padding: 1rem;
            margin-bottom: 1rem;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .message-unread {
            background: #e7f3ff;
            border-left-color: #0d6efd;
            font-weight: 500;
        }
        
        .status-badge {
            font-size: 0.75rem;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <?php include '../includes/navbar.php'; ?>

    <!-- Dashboard Header -->
    <div class="dashboard-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="display-5 fw-bold">Volunteer Dashboard</h1>
                    <p class="lead mb-0">Welcome back, <?= htmlspecialchars($volunteer_name) ?>!</p>
                    <small>Making a difference together</small>
                </div>
                <div class="col-md-4 text-md-end">
                    <span class="badge bg-light text-dark fs-6 p-2">
                        <i class="bi bi-heart-fill me-1"></i>Volunteer
                    </span>
                    <div class="mt-2">
                        <small><?= date('l, F j, Y') ?></small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container">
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
                <div class="card stat-card text-white bg-primary">
                    <div class="card-body text-center">
                        <div class="stat-icon bg-white text-primary">
                            <i class="bi bi-list-task"></i>
                        </div>
                        <h3><?= $task_stats['total'] ?? 0 ?></h3>
                        <p class="mb-0">Total Assignments</p>
                        <small><?= $task_stats['assigned'] ?? 0 ?> assigned</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card text-white bg-success">
                    <div class="card-body text-center">
                        <div class="stat-icon bg-white text-success">
                            <i class="bi bi-check-circle"></i>
                        </div>
                        <h3><?= $task_stats['completed'] ?? 0 ?></h3>
                        <p class="mb-0">Completed</p>
                        <small><?= $task_stats['in_progress'] ?? 0 ?> in progress</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card text-white bg-info">
                    <div class="card-body text-center">
                        <div class="stat-icon bg-white text-info">
                            <i class="bi bi-clock-history"></i>
                        </div>
                        <h3><?= $total_hours ?></h3>
                        <p class="mb-0">Total Hours</p>
                        <small><?= $monthly_hours ?> this month</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card stat-card text-white bg-warning">
                    <div class="card-body text-center">
                        <div class="stat-icon bg-white text-warning">
                            <i class="bi bi-geo-alt"></i>
                        </div>
                        <h3><?= $interaction_stats['total_locations'] ?? 0 ?></h3>
                        <p class="mb-0">Locations Served</p>
                        <small><?= $interaction_stats['total_interactions'] ?? 0 ?> activities</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i class="bi bi-lightning"></i> Quick Actions</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-2 col-6">
                                <a href="assignments.php" class="btn btn-outline-primary w-100 quick-action-btn">
                                    <i class="bi bi-list-check fs-4 d-block mb-2"></i>
                                    My Assignments
                                </a>
                            </div>
                            <div class="col-md-2 col-6">
                                <a href="distributions.php" class="btn btn-outline-success w-100 quick-action-btn">
                                    <i class="bi bi-truck fs-4 d-block mb-2"></i>
                                    Distributions
                                </a>
                            </div>
                            <div class="col-md-2 col-6">
                                <a href="visits.php" class="btn btn-outline-info w-100 quick-action-btn">
                                    <i class="bi bi-people fs-4 d-block mb-2"></i>
                                    Field Visits
                                </a>
                            </div>
                            <div class="col-md-2 col-6">
                                <a href="compose-message.php" class="btn btn-outline-warning w-100 quick-action-btn position-relative">
                                    <i class="bi bi-chat-dots fs-4 d-block mb-2"></i>
                                    Messages
                                    <?php if ($unread_messages > 0): ?>
                                        <span class="badge bg-danger position-absolute top-0 start-100 translate-middle">
                                            <?= $unread_messages ?>
                                        </span>
                                    <?php endif; ?>
                                </a>
                            </div>
                            <div class="col-md-2 col-6">
                                <a href="reports.php" class="btn btn-outline-secondary w-100 quick-action-btn">
                                    <i class="bi bi-bar-chart fs-4 d-block mb-2"></i>
                                    Reports
                                </a>
                            </div>
                            <div class="col-md-2 col-6">
                                <a href="profile.php" class="btn btn-outline-dark w-100 quick-action-btn">
                                    <i class="bi bi-person fs-4 d-block mb-2"></i>
                                    Profile
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Left Column -->
            <div class="col-lg-8">
                <!-- Recent Assignments -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-list-task"></i> Recent Assignments</h5>
                        <a href="assignments.php" class="btn btn-sm btn-light">View All</a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recent_assignments)): ?>
                            <div class="text-center py-3">
                                <i class="bi bi-inbox display-1 text-muted"></i>
                                <p class="text-muted">No assignments yet.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($recent_assignments as $assignment): ?>
                                <div class="card assignment-card assignment-<?= $assignment['status'] ?>">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div class="flex-grow-1">
                                                <h6 class="card-title"><?= htmlspecialchars($assignment['title']) ?></h6>
                                                <p class="card-text text-muted small mb-2">
                                                    <?= htmlspecialchars(substr($assignment['description'] ?? 'No description', 0, 100)) ?>...
                                                </p>
                                                <div class="d-flex gap-3 flex-wrap">
                                                    <?php if ($assignment['location']): ?>
                                                        <small class="text-muted">
                                                            <i class="bi bi-geo-alt"></i> 
                                                            <?= htmlspecialchars($assignment['location']) ?>
                                                        </small>
                                                    <?php endif; ?>
                                                    <?php if ($assignment['assignment_date']): ?>
                                                        <small class="text-muted">
                                                            <i class="bi bi-calendar"></i> 
                                                            <?= date('M j, Y', strtotime($assignment['assignment_date'])) ?>
                                                        </small>
                                                    <?php endif; ?>
                                                    <?php if ($assignment['hours_worked'] > 0): ?>
                                                        <small class="text-muted">
                                                            <i class="bi bi-clock"></i> 
                                                            <?= $assignment['hours_worked'] ?> hours
                                                        </small>
                                                    <?php endif; ?>
                                                </div>
                                                <?php if ($assignment['assigned_by_name']): ?>
                                                    <small class="text-muted">
                                                        Assigned by: <?= htmlspecialchars($assignment['assigned_by_name']) ?>
                                                    </small>
                                                <?php endif; ?>
                                            </div>
                                            <div class="dropdown ms-2">
                                                <button class="btn btn-sm btn-outline-secondary dropdown-toggle" 
                                                        type="button" data-bs-toggle="dropdown">
                                                    <span class="badge status-badge bg-<?= 
                                                        $assignment['status'] === 'completed' ? 'success' : 
                                                        ($assignment['status'] === 'in_progress' ? 'warning' : 
                                                        ($assignment['status'] === 'assigned' ? 'info' : 
                                                        ($assignment['status'] === 'cancelled' ? 'danger' : 'secondary')))
                                                    ?>">
                                                        <?= ucfirst(str_replace('_', ' ', $assignment['status'])) ?>
                                                    </span>
                                                </button>
                                                <ul class="dropdown-menu">
                                                    <?php if (in_array($assignment['status'], ['pending', 'assigned'])): ?>
                                                        <li>
                                                            <form method="POST" class="d-inline">
                                                                <input type="hidden" name="assignment_id" value="<?= $assignment['id'] ?>">
                                                                <input type="hidden" name="status" value="in_progress">
                                                                <button type="submit" name="update_assignment_status" 
                                                                        class="dropdown-item">Start Work</button>
                                                            </form>
                                                        </li>
                                                    <?php endif; ?>
                                                    <?php if ($assignment['status'] === 'in_progress'): ?>
                                                        <li>
                                                            <button type="button" class="dropdown-item" data-bs-toggle="modal" 
                                                                    data-bs-target="#completionModal<?= $assignment['id'] ?>">
                                                                Mark Complete
                                                            </button>
                                                        </li>
                                                        <li>
                                                            <button type="button" class="dropdown-item" data-bs-toggle="modal" 
                                                                    data-bs-target="#hoursModal<?= $assignment['id'] ?>">
                                                                Log Hours
                                                            </button>
                                                        </li>
                                                    <?php endif; ?>
                                                </ul>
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
                                                                  rows="3" placeholder="Add any notes about assignment completion..."></textarea>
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

                                <!-- Hours Logging Modal -->
                                <div class="modal fade" id="hoursModal<?= $assignment['id'] ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Log Hours - <?= htmlspecialchars($assignment['title']) ?></h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <form method="POST">
                                                <div class="modal-body">
                                                    <input type="hidden" name="assignment_id" value="<?= $assignment['id'] ?>">
                                                    <div class="mb-3">
                                                        <label class="form-label">Date Worked</label>
                                                        <input type="date" class="form-control" name="date_worked" 
                                                               value="<?= date('Y-m-d') ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label">Hours Worked</label>
                                                        <input type="number" class="form-control" name="hours" 
                                                               step="0.5" min="0.5" max="24" value="0" required>
                                                        <div class="form-text">Enter hours worked on this date</div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" name="log_hours" class="btn btn-primary">Log Hours</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Upcoming Assignments -->
                <div class="card mb-4">
                    <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-calendar-check"></i> Upcoming Assignments</h5>
                        <a href="assignments.php?filter=upcoming" class="btn btn-sm btn-light">View All</a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($upcoming_assignments)): ?>
                            <div class="text-center py-3">
                                <i class="bi bi-calendar-x display-1 text-muted"></i>
                                <p class="text-muted">No upcoming assignments.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($upcoming_assignments as $assignment): ?>
                                <div class="distribution-card">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="mb-1"><?= htmlspecialchars($assignment['title']) ?></h6>
                                            <p class="mb-1">
                                                <?php if ($assignment['assignment_date']): ?>
                                                    <strong>Date:</strong> <?= date('M j, Y', strtotime($assignment['assignment_date'])) ?><br>
                                                <?php endif; ?>
                                                <?php if ($assignment['location']): ?>
                                                    <strong>Location:</strong> <?= htmlspecialchars($assignment['location']) ?><br>
                                                <?php endif; ?>
                                                <?php if ($assignment['description']): ?>
                                                    <small class="text-muted"><?= htmlspecialchars(substr($assignment['description'], 0, 100)) ?>...</small>
                                                <?php endif; ?>
                                            </p>
                                        </div>
                                        <span class="badge bg-<?= $assignment['status'] === 'in_progress' ? 'warning' : 'info' ?>">
                                            <?= ucfirst(str_replace('_', ' ', $assignment['status'])) ?>
                                        </span>
                                    </div>
                                    <div class="mt-2">
                                        <?php if ($assignment['status'] === 'assigned'): ?>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="assignment_id" value="<?= $assignment['id'] ?>">
                                                <input type="hidden" name="status" value="in_progress">
                                                <button type="submit" name="update_assignment_status" 
                                                        class="btn btn-sm btn-outline-success">Start Work</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Right Column -->
            <div class="col-lg-4">
                <!-- Recent Messages -->
                <div class="card mb-4">
                    <div class="card-header bg-warning text-dark d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-chat-dots"></i> Recent Messages</h5>
                        <a href="messages.php" class="btn btn-sm btn-outline-dark">View All</a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recent_messages)): ?>
                            <p class="text-muted text-center">No messages yet.</p>
                        <?php else: ?>
                            <?php foreach ($recent_messages as $message): ?>
                                <div class="message-item <?= $message['status'] == 'unread' ? 'message-unread' : '' ?>">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <h6 class="mb-1"><?= htmlspecialchars($message['subject']) ?></h6>
                                            <p class="small mb-1"><?= htmlspecialchars(substr($message['message'], 0, 80)) ?>...</p>
                                            <small class="text-muted">
                                                From: <?= htmlspecialchars($message['sender_name']) ?> (<?= $message['sender_role'] ?>)
                                            </small>
                                        </div>
                                        <?php if ($message['status'] == 'unread'): ?>
                                            <form method="POST" class="ms-2">
                                                <input type="hidden" name="message_id" value="<?= $message['id'] ?>">
                                                <button type="submit" name="mark_message_read" class="btn btn-sm btn-outline-success">
                                                    <i class="bi bi-check"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                    <small class="text-muted">
                                        <?= date('M j, g:i A', strtotime($message['created_at'])) ?>
                                    </small>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        <div class="text-center mt-3">
                            <a href="compose-message.php" class="btn btn-sm btn-outline-warning">
                                <i class="bi bi-pencil"></i> Compose Message
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Announcements -->
                

                <!-- Recent Field Activities -->
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="bi bi-people"></i> Recent Field Activities</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($recent_interactions)): ?>
                            <p class="text-muted text-center">No recent field activities.</p>
                        <?php else: ?>
                            <?php foreach ($recent_interactions as $interaction): ?>
                                <div class="interaction-item">
                                    <h6 class="mb-1"><?= htmlspecialchars($interaction['title']) ?></h6>
                                    <p class="small mb-1">
                                        <?php if ($interaction['location']): ?>
                                            <strong>Location:</strong> <?= htmlspecialchars($interaction['location']) ?><br>
                                        <?php endif; ?>
                                        <?php if ($interaction['description']): ?>
                                            <?= htmlspecialchars(substr($interaction['description'], 0, 80)) ?>...
                                        <?php endif; ?>
                                    </p>
                                    <small class="text-muted">
                                        <?= date('M j, Y', strtotime($interaction['assignment_date'])) ?>
                                    </small>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        <div class="text-center mt-3">
                            <a href="visits.php" class="btn btn-sm btn-outline-success">
                                <i class="bi bi-plus-circle"></i> Log Field Activity
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Quick Stats -->
                <div class="card">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="mb-0"><i class="bi bi-graph-up"></i> Performance Summary</h5>
                    </div>
                    <div class="card-body">
                        <div class="row text-center">
                            <div class="col-6 mb-3">
                                <div class="text-primary fw-bold fs-4"><?= $task_stats['completed'] ?? 0 ?></div>
                                <small class="text-muted">Completed</small>
                            </div>
                            <div class="col-6 mb-3">
                                <div class="text-warning fw-bold fs-4"><?= $task_stats['in_progress'] ?? 0 ?></div>
                                <small class="text-muted">In Progress</small>
                            </div>
                            <div class="col-6">
                                <div class="text-info fw-bold fs-4"><?= $monthly_hours ?>h</div>
                                <small class="text-muted">This Month</small>
                            </div>
                            <div class="col-6">
                                <div class="text-success fw-bold fs-4"><?= $distribution_stats['upcoming'] ?? 0 ?></div>
                                <small class="text-muted">Upcoming</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

   

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-dismiss alerts after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);

        // Initialize tooltips
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        const tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    </script>
</body>
</html>