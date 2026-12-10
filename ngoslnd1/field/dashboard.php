<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Check if user is a field agent
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'field_officer') {
    header('Location: ../login.php');
    exit();
}

$agent_id = $_SESSION['user_id'];
$agent_name = $_SESSION['name'];

// Get real-time statistics
try {
    // Beneficiary counts
    $stmt = $pdo->prepare("SELECT COUNT(*) as total, 
                           SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
                           SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending
                           FROM beneficiaries WHERE field_agent_id = ?");
    $stmt->execute([$agent_id]);
    $beneficiary_stats = $stmt->fetch();

    // Distribution counts
    $stmt = $pdo->prepare("SELECT COUNT(*) as total,
                           SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                           SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                           SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending
                           FROM donation_tracking WHERE field_officer_id = ?");
    $stmt->execute([$agent_id]);
    $distribution_stats = $stmt->fetch();

    // Task counts
    $stmt = $pdo->prepare("SELECT COUNT(*) as total,
                           SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                           SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress
                           FROM field_tasks WHERE assigned_to = ?");
    $stmt->execute([$agent_id]);
    $task_stats = $stmt->fetch();

    // Unread messages count
    $stmt = $pdo->prepare("SELECT COUNT(*) as unread FROM messages WHERE recipient_id = ? AND status = 'unread'");
    $stmt->execute([$agent_id]);
    $unread_messages = $stmt->fetchColumn();

    // Recent distributions
    $stmt = $pdo->prepare("SELECT d.*, dt.status, dt.distribution_date 
                          FROM donations d 
                          JOIN donation_tracking dt ON d.id = dt.donation_id 
                          WHERE dt.field_officer_id = ? 
                          ORDER BY dt.distribution_date DESC 
                          LIMIT 5");
    $stmt->execute([$agent_id]);
    $recent_distributions = $stmt->fetchAll();

    // Urgent needs
    $stmt = $pdo->prepare("SELECT b.name, b.needs, b.vulnerability_score 
                          FROM beneficiaries b 
                          WHERE b.field_agent_id = ? AND b.vulnerability_score >= 8 
                          ORDER BY b.vulnerability_score DESC 
                          LIMIT 5");
    $stmt->execute([$agent_id]);
    $urgent_needs = $stmt->fetchAll();

    // Recent activity
    $stmt = $pdo->prepare("SELECT 'distribution' as type, d.type as action, dt.distribution_date as date 
                          FROM donation_tracking dt 
                          JOIN donations d ON dt.donation_id = d.id 
                          WHERE dt.field_officer_id = ? AND dt.status = 'completed'
                          UNION ALL
                          SELECT 'beneficiary' as type, 'registered' as action, created_at as date 
                          FROM beneficiaries 
                          WHERE field_agent_id = ?
                          ORDER BY date DESC 
                          LIMIT 10");
    $stmt->execute([$agent_id, $agent_id]);
    $recent_activity = $stmt->fetchAll();

} catch (Exception $e) {
    error_log("Dashboard error: " . $e->getMessage());
    $beneficiary_stats = $distribution_stats = $task_stats = [];
    $recent_distributions = $urgent_needs = $recent_activity = [];
    $unread_messages = 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Field Dashboard - TOUMAI NGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary: #2c5aa0;
            --primary-dark: #1e3d6f;
            --secondary: #d4af37;
            --success: #28a745;
            --warning: #ffc107;
            --danger: #dc3545;
            --light: #f8f9fa;
        }
        
        .dashboard-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
        }
        
        .sidebar {
            background: var(--primary-dark);
            color: white;
            min-height: 100vh;
            padding: 0;
        }
        
        .sidebar-sticky {
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
        }
        
        .sidebar-logo {
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            text-align: center;
        }
        
        .sidebar-user {
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar-nav .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 20px;
            border-left: 3px solid transparent;
            transition: all 0.3s;
        }
        
        .sidebar-nav .nav-link:hover, 
        .sidebar-nav .nav-link.active {
            color: white;
            background: rgba(255,255,255,0.1);
            border-left-color: var(--secondary);
        }
        
        .sidebar-nav .nav-link i {
            width: 20px;
            margin-right: 10px;
        }
        
        .stat-card {
            border: none;
            border-radius: 10px;
            transition: transform 0.2s;
            height: 100%;
        }
        
        .stat-card:hover {
            transform: translateY(-2px);
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        
        .urgent-case {
            border-left: 4px solid var(--danger);
            background: #fff5f5;
        }
        
        .activity-item {
            border-left: 3px solid var(--primary);
            padding-left: 15px;
            margin-bottom: 10px;
        }
        
        .distribution-badge {
            font-size: 0.75rem;
            padding: 4px 8px;
        }
        
        .footer {
            background: var(--dark);
            color: white;
            margin-top: auto;
        }
        
        .main-content {
            min-height: calc(100vh - 120px);
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar">
                <div class="sidebar-sticky">
                    <div class="sidebar-logo">
                        <img src="../assets/img/logo.png" alt="TOUMAI NGO" height="40">
                        <h6 class="mt-2 mb-0">Field Agent Portal</h6>
                    </div>
                    
                    <div class="sidebar-user">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <img src="../assets/img/default-avatar.png" alt="Avatar" class="rounded-circle" width="40" height="40">
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <h6 class="mb-0"><?php echo htmlspecialchars($agent_name); ?></h6>
                                <small class="text-white-50">Field Agent</small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Quick Stats -->
                    <div class="sidebar-stats p-3 border-bottom border-white-10">
                        <div class="row text-center">
                            <div class="col-4">
                                <div class="text-warning fw-bold"><?php echo $task_stats['pending'] ?? 0; ?></div>
                                <small class="text-white-50">Tasks</small>
                            </div>
                            <div class="col-4">
                                <div class="text-info fw-bold"><?php echo $distribution_stats['pending'] ?? 0; ?></div>
                                <small class="text-white-50">Distributions</small>
                            </div>
                            <div class="col-4">
                                <div class="text-success fw-bold"><?php echo $unread_messages; ?></div>
                                <small class="text-white-50">Messages</small>
                            </div>
                        </div>
                    </div>

                    <!-- Navigation -->
                    <ul class="nav flex-column sidebar-nav">
                        <li class="nav-item">
                            <a class="nav-link active" href="dashboard.php">
                                <i class="bi bi-speedometer2"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="beneficiaries.php">
                                <i class="bi bi-people"></i> Beneficiaries
                                <span class="badge bg-secondary float-end"><?php echo $beneficiary_stats['total'] ?? 0; ?></span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="needs-assessment.php">
                                <i class="bi bi-clipboard-data"></i> Needs Assessment
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="requests.php">
                                <i class="bi bi-clipboard-data"></i> Requests
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="distributions.php">
                                <i class="bi bi-truck"></i> Distributions
                                <span class="badge bg-warning float-end"><?php echo $distribution_stats['pending'] ?? 0; ?></span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="tasks.php">
                                <i class="bi bi-list-check"></i> Tasks
                                <span class="badge bg-warning float-end"><?php echo $task_stats['pending'] ?? 0; ?></span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="inventory.php">
                                <i class="bi bi-box-seam"></i> Inventory
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="issues.php">
                                <i class="bi bi-exclamation-triangle"></i> Issues
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="sync.php">
                                <i class="bi bi-cloud-upload"></i> Offline Sync
                                <span class="badge bg-success float-end"><i class="bi bi-wifi"></i></span>
                            </a>
                        </li>
                        <li class="nav-item mt-3">
                            <a class="nav-link" href="messages.php">
                                <i class="bi bi-envelope"></i> Messages
                                <?php if($unread_messages > 0): ?>
                                    <span class="badge bg-danger float-end"><?php echo $unread_messages; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="profile.php">
                                <i class="bi bi-person-gear"></i> Profile
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-danger" href="../logout.php">
                                <i class="bi bi-box-arrow-right"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 col-lg-10 ms-sm-auto px-md-4 main-content">
                <!-- Header -->
                <header class="dashboard-header py-3 mb-4 mt-3 rounded">
                    <div class="container-fluid">
                        <div class="row align-items-center">
                            <div class="col-md-6">
                                <h1 class="h3 mb-0">
                                    <i class="bi bi-speedometer2"></i> Field Operations Dashboard
                                </h1>
                                <p class="mb-0 opacity-75">Welcome back, <?php echo htmlspecialchars($agent_name); ?></p>
                            </div>
                            <div class="col-md-6 text-md-end">
                                <span class="badge bg-light text-dark fs-6">
                                    <i class="bi bi-geo-alt"></i> Chad Field Operations
                                </span>
                                <div class="mt-2">
                                    <small class="opacity-75">
                                        <i class="bi bi-calendar"></i> <?php echo date('l, F j, Y'); ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </header>

                <div class="container-fluid">
                    <!-- Quick Stats -->
                    <div class="row mb-4">
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card shadow-sm border-0">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h5 class="card-title text-primary"><?php echo $beneficiary_stats['total'] ?? 0; ?></h5>
                                            <p class="card-text text-muted mb-0">Beneficiaries</p>
                                            <small class="text-success">
                                                <i class="bi bi-arrow-up"></i> <?php echo $beneficiary_stats['active'] ?? 0; ?> active
                                            </small>
                                        </div>
                                        <div class="stat-icon bg-primary text-white">
                                            <i class="bi bi-people"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card shadow-sm border-0">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h5 class="card-title text-success"><?php echo $distribution_stats['completed'] ?? 0; ?></h5>
                                            <p class="card-text text-muted mb-0">Distributions</p>
                                            <small class="text-warning">
                                                <i class="bi bi-clock"></i> <?php echo $distribution_stats['pending'] ?? 0; ?> pending
                                            </small>
                                        </div>
                                        <div class="stat-icon bg-success text-white">
                                            <i class="bi bi-truck"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card shadow-sm border-0">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h5 class="card-title text-warning"><?php echo $task_stats['pending'] ?? 0; ?></h5>
                                            <p class="card-text text-muted mb-0">Pending Tasks</p>
                                            <small class="text-info">
                                                <i class="bi bi-play-circle"></i> <?php echo $task_stats['in_progress'] ?? 0; ?> in progress
                                            </small>
                                        </div>
                                        <div class="stat-icon bg-warning text-white">
                                            <i class="bi bi-list-task"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-3 mb-3">
                            <div class="card stat-card shadow-sm border-0">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h5 class="card-title text-danger"><?php echo count($urgent_needs); ?></h5>
                                            <p class="card-text text-muted mb-0">Urgent Cases</p>
                                            <small class="text-danger">
                                                <i class="bi bi-exclamation-triangle"></i> Needs attention
                                            </small>
                                        </div>
                                        <div class="stat-icon bg-danger text-white">
                                            <i class="bi bi-exclamation-circle"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Main Content -->
                    <div class="row">
                        <!-- Left Column -->
                        <div class="col-lg-8">
                            <!-- Quick Actions -->
                            <div class="card shadow-sm mb-4">
                                <div class="card-header bg-white">
                                    <h5 class="mb-0"><i class="bi bi-lightning"></i> Quick Actions</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row g-2">
                                        <div class="col-sm-6 col-md-3">
                                            <a href="beneficiaries.php?action=add" class="btn btn-outline-primary w-100 d-flex align-items-center">
                                                <i class="bi bi-person-plus me-2"></i> Add Beneficiary
                                            </a>
                                        </div>
                                        <div class="col-sm-6 col-md-3">
                                            <a href="needs-assessment.php" class="btn btn-outline-success w-100 d-flex align-items-center">
                                                <i class="bi bi-clipboard-data me-2"></i> New Assessment
                                            </a>
                                        </div>
                                        <div class="col-sm-6 col-md-3">
                                            <a href="distributions.php" class="btn btn-outline-warning w-100 d-flex align-items-center">
                                                <i class="bi bi-truck me-2"></i> Record Distribution
                                            </a>
                                        </div>
                                        <div class="col-sm-6 col-md-3">
                                            <a href="issues.php" class="btn btn-outline-danger w-100 d-flex align-items-center">
                                                <i class="bi bi-exclamation-triangle me-2"></i> Report Issue
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Recent Distributions -->
                            <div class="card shadow-sm mb-4">
                                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0"><i class="bi bi-truck"></i> Recent Distributions</h5>
                                    <a href="distributions.php" class="btn btn-sm btn-outline-primary">View All</a>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($recent_distributions)): ?>
                                        <p class="text-muted text-center py-3">No distributions recorded yet.</p>
                                    <?php else: ?>
                                        <div class="list-group list-group-flush">
                                            <?php foreach ($recent_distributions as $dist): ?>
                                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <h6 class="mb-1"><?php echo htmlspecialchars($dist['type']); ?> Distribution</h6>
                                                        <small class="text-muted">
                                                            <?php echo date('M j, Y', strtotime($dist['distribution_date'])); ?>
                                                        </small>
                                                    </div>
                                                    <span class="badge distribution-badge bg-<?php 
                                                        echo $dist['status'] === 'completed' ? 'success' : 
                                                             ($dist['status'] === 'in_progress' ? 'warning' : 'secondary'); 
                                                    ?>">
                                                        <?php echo ucfirst(str_replace('_', ' ', $dist['status'])); ?>
                                                    </span>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Right Column -->
                        <div class="col-lg-4">
                            <!-- Urgent Needs -->
                            <div class="card shadow-sm mb-4">
                                <div class="card-header bg-white">
                                    <h5 class="mb-0 text-danger"><i class="bi bi-exclamation-triangle"></i> Urgent Needs</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($urgent_needs)): ?>
                                        <p class="text-muted text-center py-3">No urgent cases found.</p>
                                    <?php else: ?>
                                        <div class="list-group list-group-flush">
                                            <?php foreach ($urgent_needs as $case): ?>
                                                <div class="list-group-item urgent-case">
                                                    <h6 class="mb-1"><?php echo htmlspecialchars($case['name']); ?></h6>
                                                    <small class="text-muted">
                                                        Vulnerability: <?php echo $case['vulnerability_score']; ?>/10
                                                    </small>
                                                    <div class="mt-1">
                                                        <?php 
                                                        $needs = json_decode($case['needs'] ?? '[]', true);
                                                        if (is_array($needs)) {
                                                            foreach (array_slice($needs, 0, 3) as $need) {
                                                                echo '<span class="badge bg-light text-dark me-1">' . htmlspecialchars($need) . '</span>';
                                                            }
                                                        }
                                                        ?>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Recent Activity -->
                            <div class="card shadow-sm">
                                <div class="card-header bg-white">
                                    <h5 class="mb-0"><i class="bi bi-clock-history"></i> Recent Activity</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($recent_activity)): ?>
                                        <p class="text-muted text-center py-3">No recent activity.</p>
                                    <?php else: ?>
                                        <?php foreach ($recent_activity as $activity): ?>
                                            <div class="activity-item">
                                                <small class="text-muted">
                                                    <i class="bi bi-<?php echo $activity['type'] === 'distribution' ? 'truck' : 'person'; ?>"></i>
                                                    <?php echo ucfirst($activity['action']); ?>
                                                </small>
                                                <br>
                                                <small class="text-muted">
                                                    <?php echo date('M j, g:i A', strtotime($activity['date'])); ?>
                                                </small>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <footer class="footer mt-5 py-3">
                    <div class="container-fluid">
                        <div class="row align-items-center">
                            <div class="col-md-6">
                                <span class="text-white-50">TOUMAI NGO &copy; 2024 - Refugee Aid Management System</span>
                            </div>
                            <div class="col-md-6 text-md-end">
                                <span class="text-white-50">
                                    <i class="bi bi-geo-alt"></i> Chad Field Operations | 
                                    <i class="bi bi-person-check"></i> Logged in as: <?php echo htmlspecialchars($agent_name); ?> |
                                    <i class="bi bi-shield-check"></i> Secure Connection
                                </span>
                            </div>
                        </div>
                    </div>
                </footer>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-refresh dashboard every 2 minutes
        setInterval(() => {
            window.location.reload();
        }, 120000);
        
        // Update online/offline status
        function updateOnlineStatus() {
            const statusIndicator = document.querySelector('.sidebar-nav .fa-wifi').parentElement;
            if (navigator.onLine) {
                statusIndicator.className = 'badge bg-success float-end';
                statusIndicator.innerHTML = '<i class="bi bi-wifi"></i>';
            } else {
                statusIndicator.className = 'badge bg-danger float-end';
                statusIndicator.innerHTML = '<i class="bi bi-wifi-off"></i>';
            }
        }
        
        window.addEventListener('online', updateOnlineStatus);
        window.addEventListener('offline', updateOnlineStatus);
        updateOnlineStatus();
    </script>
</body>
</html>