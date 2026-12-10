<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Get user context
$uid = (int)($_SESSION['user_id'] ?? 0);
$user = [];
if ($uid > 0 && isset($pdo)) {
    try {
        $stmt = $pdo->prepare('SELECT id, name, role, profile_picture, availability FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$uid]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    } catch (PDOException $e) {
        error_log('Sidebar: ' . $e->getMessage());
    }
}

// Profile image handling
$photoPath = $user['profile_picture'] ?? '';
$defaultAvatar = SITE_URL . 'assets/img/default-avatar.png';
$avatarFile = __DIR__ . '/../uploads/volunteers/' . basename($photoPath);
$avatarUrl = ($photoPath && file_exists($avatarFile)) ? SITE_URL . 'uploads/volunteers/' . basename($photoPath) : $defaultAvatar;

// User display info
$displayName = htmlspecialchars($user['name'] ?? ($_SESSION['name'] ?? 'Volunteer'));
$roleLabel = htmlspecialchars($user['role'] ?? ($_SESSION['role'] ?? 'Volunteer'));

// Activity counts
$assignmentsCount = function_exists('getVolunteerAssignments') ? count(getVolunteerAssignments($uid, 100)) : 0;
$pendingCount = function_exists('getPendingConfirmationsCount') ? getPendingConfirmationsCount($uid) : 0;
$messagesCount = function_exists('getVolunteerUnreadMessagesCount') ? getVolunteerUnreadMessagesCount($uid) : 0;
$hoursTotal = function_exists('getVolunteerHours') ? getVolunteerHours($uid) : 0;

// Active link helper
$current = basename($_SERVER['SCRIPT_NAME'] ?? '');
$active = fn($name) => $current === $name ? ' active' : '';
?>

<div class="sidebar rounded-3 p-3" aria-label="Volunteer navigation">
    <!-- Profile Section -->
    <div class="text-center mb-4">
        <a href="<?= SITE_URL ?>volunteer/profile.php" class="d-inline-block position-relative" title="Edit Profile">
            <img src="<?= $avatarUrl ?>" alt="Profile Photo" class="profile-avatar rounded-circle shadow-sm" width="84" height="84" style="object-fit: cover;">
            <span class="position-absolute bottom-0 end-0 bg-success rounded-circle p-1 border border-white">
                <span class="visually-hidden">Online Status</span>
            </span>
        </a>
        <h5 class="mt-3 mb-1 text-white"><?= $displayName ?></h5>
        <div class="small text-white-50"><?= $roleLabel ?></div>
        
        <!-- Quick Stats -->
        <div class="row g-2 mt-3 text-center">
            <div class="col-6">
                <div class="bg-white bg-opacity-10 rounded-3 p-2">
                    <div class="h5 mb-0 text-white"><?= $assignmentsCount ?></div>
                    <small class="text-white-50">Tasks</small>
                </div>
            </div>
            <div class="col-6">
                <div class="bg-white bg-opacity-10 rounded-3 p-2">
                    <div class="h5 mb-0 text-white"><?= $hoursTotal ?></div>
                    <small class="text-white-50">Hours</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Navigation Menu -->
    <nav class="nav flex-column gap-1">
        <a class="nav-link d-flex align-items-center<?= $active('dashboard.php') ?>" href="dashboard.php">
            <i class="bi bi-house-door me-3"></i>
            <span>Dashboard</span>
        </a>

        <div class="nav-section-title text-white-50 small px-3 mt-3 mb-2">Tasks & Activities</div>

        <a class="nav-link d-flex justify-content-between align-items-center<?= $active('assignments.php') ?>" 
           href="assignments.php">
            <div><i class="bi bi-list-check me-3"></i>Assignments</div>
            <?php if ($assignmentsCount > 0): ?>
                <span class="badge rounded-pill bg-white text-primary"><?= $assignmentsCount ?></span>
            <?php endif; ?>
        </a>

        <a class="nav-link d-flex align-items-center<?= $active('schedule.php') ?>" href="schedule.php">
            <i class="bi bi-calendar-event me-3"></i>
            <span>Schedule & Availability</span>
        </a>

        <a class="nav-link d-flex justify-content-between align-items-center<?= $active('confirm_delivery.php') ?>" 
           href="confirm_delivery.php">
            <div><i class="bi bi-box-seam me-3"></i>Confirm Deliveries</div>
            <?php if ($pendingCount > 0): ?>
                <span class="badge rounded-pill bg-warning text-dark"><?= $pendingCount ?></span>
            <?php endif; ?>
        </a>

        <a class="nav-link d-flex align-items-center<?= $active('beneficiary-needs.php') ?>" href="beneficiary-needs.php">
            <i class="bi bi-people me-3"></i>
            <span>Beneficiary Needs</span>
        </a>

        <a class="nav-link d-flex align-items-center<?= $active('campaigns.php') ?>" href="campaigns.php">
            <i class="bi bi-megaphone me-3"></i>
            <span>Awareness Campaigns</span>
        </a>

        <div class="nav-section-title text-white-50 small px-3 mt-3 mb-2">Reports & Communication</div>

        <a class="nav-link d-flex align-items-center<?= $active('reports.php') ?>" href="reports.php">
            <i class="bi bi-journal-text me-3"></i>
            <span>Field Reports</span>
        </a>

        <a class="nav-link d-flex justify-content-between align-items-center<?= $active('messages.php') ?>" 
           href="messages.php">
            <div><i class="bi bi-chat-dots me-3"></i>Messages</div>
            <?php if ($messagesCount > 0): ?>
                <span class="badge rounded-pill bg-danger"><?= $messagesCount ?></span>
            <?php endif; ?>
        </a>

        <a class="nav-link d-flex align-items-center<?= $active('participation.php') ?>" href="participation.php">
            <i class="bi bi-clock-history me-3"></i>
            <span>My Participation</span>
        </a>

        <div class="nav-section-title text-white-50 small px-3 mt-3 mb-2">Support</div>

        <a class="nav-link d-flex align-items-center<?= $active('support-request.php') ?>" href="support-request.php">
            <i class="bi bi-question-circle me-3"></i>
            <span>Request Support</span>
        </a>

        <a class="nav-link d-flex align-items-center<?= $active('support.php') ?>" href="support.php">
            <i class="bi bi-life-preserver me-3"></i>
            <span>Get Help</span>
        </a>

        <a class="nav-link d-flex align-items-center<?= $active('profile.php') ?>" href="profile.php">
            <i class="bi bi-person-gear me-3"></i>
            <span>Profile Settings</span>
        </a>
    </nav>

    <!-- Quick Action Button -->
    <div class="mt-4">
        <a href="reports.php" class="btn btn-light w-100">
            <i class="bi bi-plus-circle me-2"></i>Submit Report
        </a>
    </div>

    <!-- Help Section -->
    <div class="mt-4 pt-4 border-top border-white border-opacity-10">
        <div class="d-flex align-items-center text-white-50 small">
            <i class="bi bi-info-circle me-2"></i>
            <span>Need assistance?</span>
        </div>
        <a href="support-request.php" class="btn btn-link text-white-50 small p-0 mt-1">Request Support</a>
    </div>
</div>

<!-- Notification Toast Container -->
<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1100">
    <div id="notificationToast" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="toast-header">
            <i class="bi bi-bell me-2"></i>
            <strong class="me-auto">Notification</strong>
            <small>Just now</small>
            <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
        <div class="toast-body"></div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    const tooltips = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltips.map(function (tooltip) {
        return new bootstrap.Tooltip(tooltip);
    });

    // Handle notifications
    const showNotification = (message, type = 'info') => {
        const toast = document.getElementById('notificationToast');
        const toastBody = toast.querySelector('.toast-body');
        toastBody.textContent = message;
        toast.classList.add(`bg-${type}`);
        const bsToast = new bootstrap.Toast(toast);
        bsToast.show();
    };

    // Check for new notifications every 30 seconds
    const checkNotifications = async () => {
        try {
            const response = await fetch('../api/notifications.php');
            const data = await response.json();
            if (data.notifications?.length > 0) {
                data.notifications.forEach(notification => {
                    showNotification(notification.message, notification.type);
                });
            }
        } catch (error) {
            console.error('Error checking notifications:', error);
        }
    };

    // Initial check and setup interval
    checkNotifications();
    setInterval(checkNotifications, 30000);
});
</script>