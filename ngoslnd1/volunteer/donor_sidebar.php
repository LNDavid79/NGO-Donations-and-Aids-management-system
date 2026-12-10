<?php
// Volunteer sidebar navigation
$current_page = basename($_SERVER['PHP_SELF']);
?>

<div class="card">
    <div class="card-header bg-primary text-white">
        <h6 class="mb-0"><i class="bi bi-menu-button"></i> Volunteer Menu</h6>
    </div>
    <div class="list-group list-group-flush">
        <a href="dashboard.php" class="list-group-item list-group-item-action <?= $current_page === 'dashboard.php' ? 'active' : '' ?>">
            <i class="bi bi-speedometer2 me-2"></i>Dashboard
        </a>
        <a href="assignments.php" class="list-group-item list-group-item-action <?= $current_page === 'assignments.php' ? 'active' : '' ?>">
            <i class="bi bi-list-task me-2"></i>My Assignments
        </a>
        <a href="distributions.php" class="list-group-item list-group-item-action <?= $current_page === 'distributions.php' ? 'active' : '' ?>">
            <i class="bi bi-truck me-2"></i>Distributions
        </a>
        <a href="visits.php" class="list-group-item list-group-item-action <?= $current_page === 'visits.php' ? 'active' : '' ?>">
            <i class="bi bi-people me-2"></i>Field Visits
        </a>
        <a href="messages.php" class="list-group-item list-group-item-action <?= $current_page === 'messages.php' ? 'active' : '' ?>">
            <i class="bi bi-chat-dots me-2"></i>Messages
            <?php if (isset($unread_messages) && $unread_messages > 0): ?>
                <span class="badge bg-danger float-end"><?= $unread_messages ?></span>
            <?php endif; ?>
        </a>
        <a href="reports.php" class="list-group-item list-group-item-action <?= $current_page === 'reports.php' ? 'active' : '' ?>">
            <i class="bi bi-bar-chart me-2"></i>Reports
        </a>
        <a href="profile.php" class="list-group-item list-group-item-action <?= $current_page === 'profile.php' ? 'active' : '' ?>">
            <i class="bi bi-person me-2"></i>My Profile
        </a>
    </div>
    <div class="card-footer">
        <small class="text-muted">Volunteer Portal</small>
    </div>
</div>

<!-- Quick Stats Widget -->
<div class="card mt-3">
    <div class="card-body text-center">
        <h6>Quick Stats</h6>
        <div class="row">
            <div class="col-6">
                <small class="text-muted">Active Tasks</small>
                <div class="fw-bold text-primary"><?= ($task_stats['assigned'] ?? 0) + ($task_stats['in_progress'] ?? 0) ?></div>
            </div>
            <div class="col-6">
                <small class="text-muted">This Month</small>
                <div class="fw-bold text-success"><?= $monthly_hours ?? 0 ?>h</div>
            </div>
        </div>
    </div>
</div>