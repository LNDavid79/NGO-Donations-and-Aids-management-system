<?php
// Get current page for active navigation
$current_page = basename($_SERVER['PHP_SELF']);

// Get field agent stats
try {
    $agent_id = $_SESSION['user_id'] ?? $_SESSION['agent_id'];
    
    // Get pending tasks count
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM field_tasks WHERE assigned_to = ? AND status = 'pending'");
    $stmt->execute([$agent_id]);
    $pending_tasks = $stmt->fetch()['count'];
    
    // Get pending distributions count
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM donation_tracking dt JOIN donations d ON dt.donation_id = d.id WHERE dt.field_officer_id = ? AND dt.status = 'assigned'");
    $stmt->execute([$agent_id]);
    $pending_distributions = $stmt->fetch()['count'];
    
    // Get unread messages count
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM messages WHERE recipient_id = ? AND is_read = 0");
    $stmt->execute([$agent_id]);
    $unread_messages = $stmt->fetch()['count'];
    
} catch (Exception $e) {
    $pending_tasks = $pending_distributions = $unread_messages = 0;
}
?>

<div class="sidebar">
    <div class="sidebar-header">
        <img src="../assets/img/logo.png" alt="Toumai NGO" class="logo">
        <h4>Field Agent Portal</h4>
    </div>
    
    <div class="sidebar-user">
        <?php
        $profile_pic = !empty($_SESSION['profile_picture']) ? '../uploads/profiles/' . $_SESSION['profile_picture'] : '../assets/img/default-avatar.png';
        $agent_name = $_SESSION['name'] ?? $_SESSION['agent_name'] ?? 'Field Agent';
        ?>
        <img src="<?php echo htmlspecialchars($profile_pic); ?>" alt="Profile" class="user-avatar">
        <div class="user-info">
            <h6><?php echo htmlspecialchars($agent_name); ?></h6>
            <span class="badge bg-primary">Field Agent</span>
            <div class="mt-1">
                <small class="text-muted">ID: <?php echo htmlspecialchars($agent_id); ?></small>
            </div>
        </div>
    </div>
    
    <!-- Quick Stats -->
    <div class="sidebar-stats p-3">
        <div class="row text-center">
            <div class="col-4">
                <div class="stat-item">
                    <div class="stat-number text-warning"><?php echo $pending_tasks; ?></div>
                    <div class="stat-label">Tasks</div>
                </div>
            </div>
            <div class="col-4">
                <div class="stat-item">
                    <div class="stat-number text-info"><?php echo $pending_distributions; ?></div>
                    <div class="stat-label">Distributions</div>
                </div>
            </div>
            <div class="col-4">
                <div class="stat-item">
                    <div class="stat-number text-success"><?php echo $unread_messages; ?></div>
                    <div class="stat-label">Messages</div>
                </div>
            </div>
        </div>
    </div>
    
    <ul class="sidebar-nav">
        <li class="nav-item">
            <a href="dashboard.php" class="nav-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
        </li>
        
        <li class="nav-item">
            <a href="beneficiaries.php" class="nav-link <?php echo $current_page == 'beneficiaries.php' ? 'active' : ''; ?>">
                <i class="bi bi-people"></i> Beneficiaries
                <span class="badge bg-secondary ms-auto">Manage</span>
            </a>
        </li>
        
        <li class="nav-item">
            <a href="needs-assessment.php" class="nav-link <?php echo $current_page == 'needs-assessment.php' ? 'active' : ''; ?>">
                <i class="bi bi-clipboard-data"></i> Needs Assessment
            </a>
        </li>
        
        <li class="nav-item">
            <a href="distributions.php" class="nav-link <?php echo $current_page == 'distributions.php' ? 'active' : ''; ?>">
                <i class="bi bi-truck"></i> Distributions
                <?php if($pending_distributions > 0): ?>
                    <span class="badge bg-warning ms-auto"><?php echo $pending_distributions; ?></span>
                <?php endif; ?>
            </a>
        </li>
        
        <li class="nav-item">
            <a href="tasks.php" class="nav-link <?php echo $current_page == 'tasks.php' ? 'active' : ''; ?>">
                <i class="bi bi-list-check"></i> Tasks
                <?php if($pending_tasks > 0): ?>
                    <span class="badge bg-warning ms-auto"><?php echo $pending_tasks; ?></span>
                <?php endif; ?>
            </a>
        </li>
        
        <li class="nav-item">
            <a href="inventory.php" class="nav-link <?php echo $current_page == 'inventory.php' ? 'active' : ''; ?>">
                <i class="bi bi-box-seam"></i> Inventory
            </a>
        </li>
        
        <li class="nav-item">
            <a href="issues.php" class="nav-link <?php echo $current_page == 'issues.php' ? 'active' : ''; ?>">
                <i class="bi bi-exclamation-triangle"></i> Issues
            </a>
        </li>
        
        <li class="nav-item">
            <a href="sync.php" class="nav-link <?php echo $current_page == 'sync.php' ? 'active' : ''; ?>">
                <i class="bi bi-cloud-upload"></i> Offline Sync
                <span class="sync-status" id="syncStatus"></span>
            </a>
        </li>
        
        <li class="nav-divider"></li>
        
        <li class="nav-item">
            <a href="messages.php" class="nav-link <?php echo $current_page == 'messages.php' ? 'active' : ''; ?>">
                <i class="bi bi-envelope"></i> Messages
                <?php if($unread_messages > 0): ?>
                    <span class="badge bg-danger ms-auto"><?php echo $unread_messages; ?></span>
                <?php endif; ?>
            </a>
        </li>
        
        <li class="nav-item">
            <a href="profile.php" class="nav-link <?php echo $current_page == 'profile.php' ? 'active' : ''; ?>">
                <i class="bi bi-person-gear"></i> Profile
            </a>
        </li>
        
        <li class="nav-item mt-auto">
            <a href="../logout.php" class="nav-link text-danger">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </li>
    </ul>
</div>

<style>
.sidebar-stats {
    background: rgba(255,255,255,0.1);
    border-top: 1px solid rgba(255,255,255,0.1);
    border-bottom: 1px solid rgba(255,255,255,0.1);
}

.stat-item {
    color: white;
}

.stat-number {
    font-size: 1.2rem;
    font-weight: bold;
}

.stat-label {
    font-size: 0.75rem;
    opacity: 0.8;
}

.nav-divider {
    height: 1px;
    background: rgba(255,255,255,0.1);
    margin: 10px 0;
}

.sync-status {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #28a745;
    display: inline-block;
    margin-left: 5px;
}

.sync-status.offline {
    background: #dc3545;
}

.badge {
    font-size: 0.7rem;
}
</style>

<script>
// Check online/offline status
function updateSyncStatus() {
    const syncStatus = document.getElementById('syncStatus');
    if (navigator.onLine) {
        syncStatus.classList.remove('offline');
        syncStatus.title = 'Online';
    } else {
        syncStatus.classList.add('offline');
        syncStatus.title = 'Offline';
    }
}

window.addEventListener('online', updateSyncStatus);
window.addEventListener('offline', updateSyncStatus);
updateSyncStatus();
</script>