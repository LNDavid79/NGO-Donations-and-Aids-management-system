<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<style>
.admin-sidebar {
    width: 280px;
    height: 100vh;
    position: fixed;
    margin-top: 65px;

    left: 0;
    top: 0;
    background: linear-gradient(180deg, #4084c9ff 0%, #34495e 100%);
    overflow-y: auto;
    z-index: 1000;
}

.admin-main {
    margin-left: 280px;
    min-height: 100vh;
    background: #f8f9fa;
    margin-top: 20px;
}

.admin-profile {
    padding: 2rem 1.5rem 1rem;
    text-align: center;
    border-bottom: 1px solid rgba(255,255,255,0.1);
}

.admin-avatar {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: #3498db;
    margin: 0 auto 1rem;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    color: white;
    font-weight: bold;
}

.admin-nav {
    padding: 1rem 0;
    margin-top: 20px;
}

.admin-nav .nav-link {
    color: #ecf0f1;
    padding: 0.75rem 1.5rem;
    border-left: 3px solid transparent;
    transition: all 0.3s ease;
}

.admin-nav .nav-link:hover,
.admin-nav .nav-link.active {
    color: white;
    background: hsla(80, 16%, 96%, 0.90);
    border-left-color: #34dbaeff;
}

.admin-nav .nav-link i {
    width: 20px;
    margin-right: 0.75rem;
}
</style>

<div class="admin-sidebar">
    <!-- Profile Section -->
    <div class="admin-profile">
        <div class="admin-avatar">
            <?= strtoupper(substr($_SESSION['name'], 0, 1)) ?>
        </div>
        <h6 class="text-white mb-1"><?= htmlspecialchars($_SESSION['name']) ?></h6>
        <small class="text-muted">Administrator</small>
    </div>

    <!-- Navigation -->
    <nav class="admin-nav">
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>" href="dashboard.php">
                    <i class="bi bi-speedometer2"></i> Dashboard
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : '' ?>" href="users.php">
                    <i class="bi bi-people"></i> Manage Users
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'donations.php' ? 'active' : '' ?>" href="donations.php">
                    <i class="bi bi-cash-coin"></i> Donations
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'aid-requests.php' ? 'active' : '' ?>" href="aid-requests.php">
                    <i class="bi bi-heart"></i> Aid Requests
                </a>
            </li>

            
            
           

            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'inventory.php' ? 'active' : '' ?>" href="inventory.php">
                    <i class="bi bi-box-seam"></i> Inventory
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'tasks.php' ? 'active' : '' ?>" href="tasks.php">
                    <i class="bi bi-list-check"></i> Field Tasks
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : '' ?>" href="reports.php">
                    <i class="bi bi-file-earmark-bar-graph"></i> Reports
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'communication_hub.php' ? 'active' : '' ?>" href="communication_hub.php">
                    <i class="bi bi-chat-left-text"></i> Communication
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'backup.php' ? 'active' : '' ?>" href="backup.php">
                    <i class="bi bi-hdd-network"></i> Backup
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'audit-log.php' ? 'active' : '' ?>" href="audit-log.php">
                    <i class="bi bi-journal-text"></i> Audit Log
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'create_admin.php' ? 'active' : '' ?>" href="create_admin.php">
                    <i class="bi bi-person-plus"></i> Create Admin
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="campaign_proposals.php">
                    <i class="bi bi-megaphone"></i> Campaign Proposals
                    <?php
                    // Show pending count badge
                    $pendingStmt = $pdo->prepare("SELECT COUNT(*) FROM campaigns WHERE status = 'pending'");
                    $pendingStmt->execute();
                    $pendingCount = $pendingStmt->fetchColumn();
                    if ($pendingCount > 0): ?>
                        <span class="badge bg-warning float-end"><?= $pendingCount ?></span>
                    <?php endif; ?>
                </a>
            </li>

            <li class="nav-item mt-4">
                <a class="nav-link text-danger" href="../logout.php">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </li>
        </ul>
    </nav>
</div>