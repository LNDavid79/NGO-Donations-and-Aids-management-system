<?php
session_start();
require_once '../includes/config.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// First, let's check if audit_logs table exists and create it if not
$table_exists = $pdo->query("SHOW TABLES LIKE 'audit_logs'")->fetch();
if (!$table_exists) {
    // Create the audit_logs table
    $pdo->exec("
        CREATE TABLE audit_logs (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT,
            action VARCHAR(100) NOT NULL,
            description TEXT NOT NULL,
            details TEXT,
            ip_address VARCHAR(45),
            user_agent TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        )
    ");
    
    // Create indexes for better performance
    $pdo->exec("CREATE INDEX idx_audit_logs_user_id ON audit_logs(user_id)");
    $pdo->exec("CREATE INDEX idx_audit_logs_action ON audit_logs(action)");
    $pdo->exec("CREATE INDEX idx_audit_logs_created_at ON audit_logs(created_at)");
}

// Handle filters
$filter_user = $_GET['user'] ?? '';
$filter_action = $_GET['action'] ?? '';
$filter_date_from = $_GET['date_from'] ?? '';
$filter_date_to = $_GET['date_to'] ?? '';

// Build query with filters
$where_conditions = [];
$params = [];

if (!empty($filter_user)) {
    $where_conditions[] = "u.name LIKE ?";
    $params[] = "%$filter_user%";
}

if (!empty($filter_action)) {
    $where_conditions[] = "al.action = ?";
    $params[] = $filter_action;
}

if (!empty($filter_date_from)) {
    $where_conditions[] = "DATE(al.created_at) >= ?";
    $params[] = $filter_date_from;
}

if (!empty($filter_date_to)) {
    $where_conditions[] = "DATE(al.created_at) <= ?";
    $params[] = $filter_date_to;
}

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = "WHERE " . implode(" AND ", $where_conditions);
}

// Get audit logs
$query = "
    SELECT al.*, u.name as user_name, u.role as user_role
    FROM audit_logs al
    LEFT JOIN users u ON al.user_id = u.id
    $where_clause
    ORDER BY al.created_at DESC
    LIMIT 500
";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$audit_logs = $stmt->fetchAll();

// Get unique actions for filter dropdown
$actions_stmt = $pdo->query("SELECT DISTINCT action FROM audit_logs ORDER BY action");
$unique_actions = $actions_stmt->fetchAll();

// Get statistics
$total_logs = $pdo->query("SELECT COUNT(*) FROM audit_logs")->fetchColumn();
$today_logs = $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE DATE(created_at) = CURDATE()")->fetchColumn();
$unique_users = $pdo->query("SELECT COUNT(DISTINCT user_id) FROM audit_logs")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Audit Log | Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            padding-top: 80px;
            background-color: #f8f9fa;
        }
        
        .admin-container {
            margin-left: 0;
            min-height: 100vh;
        }
        
        .log-critical { border-left: 4px solid #dc3545; background-color: #fff5f5; }
        .log-high { border-left: 4px solid #fd7e14; background-color: #fff4e6; }
        .log-medium { border-left: 4px solid #ffc107; background-color: #fff9db; }
        .log-low { border-left: 4px solid #20c997; background-color: #e6fcf5; }
        .log-info { border-left: 4px solid #0dcaf0; background-color: #e3fafc; }
        
        .badge-security { background-color: #dc3545; }
        .badge-user { background-color: #0d6efd; }
        .badge-system { background-color: #6f42c1; }
        .badge-data { background-color: #198754; }
        
        .card {
            border: none;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
        }
        
        .border-left-primary { border-left: 0.25rem solid #4e73df !important; }
        .border-left-success { border-left: 0.25rem solid #1cc88a !important; }
        .border-left-info { border-left: 0.25rem solid #36b9cc !important; }
        .border-left-warning { border-left: 0.25rem solid #f6c23e !important; }
    </style>
</head>
<body>
    <!-- Include navbar for public header -->
    <?php include '../includes/navbar.php'; ?>
    
    <div class="admin-container mt-5">
        <div class="container-fluid p-4">
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="h4 mb-1">Audit Log</h2>
                    <p class="text-muted mb-0">Monitor system activities and user actions</p>
                </div>
                <div>
                    <a href="dashboard.php" class="btn btn-outline-secondary me-2">
                        <i class="bi bi-arrow-left me-2"></i>Back to Dashboard
                    </a>
                    <button class="btn btn-outline-primary" onclick="exportAuditLog()">
                        <i class="bi bi-download me-2"></i>Export
                    </button>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="row mb-4">
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-left-primary h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                        Total Logs</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?= number_format($total_logs) ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-journal-text fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-left-success h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                        Today's Activities</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?= number_format($today_logs) ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-clock-history fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-left-info h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                        Unique Users</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800"><?= number_format($unique_users) ?></div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-people fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-left-warning h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                        Data Retention</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800">90 Days</div>
                                </div>
                                <div class="col-auto">
                                    <i class="bi bi-database fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="card mb-4">
                <div class="card-header bg-white py-3">
                    <h6 class="mb-0"><i class="bi bi-funnel me-2"></i>Filters</h6>
                </div>
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">User Name</label>
                            <input type="text" class="form-control" name="user" value="<?= htmlspecialchars($filter_user) ?>" placeholder="Search user...">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Action Type</label>
                            <select class="form-select" name="action">
                                <option value="">All Actions</option>
                                <?php foreach ($unique_actions as $action): ?>
                                    <option value="<?= $action['action'] ?>" <?= $filter_action === $action['action'] ? 'selected' : '' ?>>
                                        <?= ucfirst(str_replace('_', ' ', $action['action'])) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Date From</label>
                            <input type="date" class="form-control" name="date_from" value="<?= htmlspecialchars($filter_date_from) ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Date To</label>
                            <input type="date" class="form-control" name="date_to" value="<?= htmlspecialchars($filter_date_to) ?>">
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary me-2">
                                <i class="bi bi-filter me-1"></i>Apply Filters
                            </button>
                            <a href="audit-log.php" class="btn btn-outline-secondary">Clear</a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Audit Log Table -->
            <div class="card">
                <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                    <h6 class="mb-0">Activity Log (Last 500 records)</h6>
                    <span class="badge bg-primary"><?= count($audit_logs) ?> records</span>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($audit_logs)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-journal-x display-4 text-muted"></i>
                            <p class="mt-3 text-muted">No audit logs found</p>
                            <p class="text-muted small">System activities will appear here automatically</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Timestamp</th>
                                        <th>User</th>
                                        <th>Action</th>
                                        <th>Description</th>
                                        <th>IP Address</th>
                                        <th>User Agent</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($audit_logs as $log): ?>
                                        <tr class="log-<?= getSeverityClass($log['action']) ?>">
                                            <td>
                                                <small class="text-muted">
                                                    <?= date('M j, Y', strtotime($log['created_at'])) ?><br>
                                                    <?= date('H:i:s', strtotime($log['created_at'])) ?>
                                                </small>
                                            </td>
                                            <td>
                                                <div class="fw-bold"><?= htmlspecialchars($log['user_name'] ?? 'System') ?></div>
                                                <small class="text-muted"><?= $log['user_role'] ?? 'System' ?></small>
                                            </td>
                                            <td>
                                                <span class="badge badge-<?= getActionType($log['action']) ?>">
                                                    <?= ucfirst(str_replace('_', ' ', $log['action'])) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="fw-bold"><?= htmlspecialchars($log['description'] ?? 'No description') ?></div>
                                                <?php if (!empty($log['details'])): ?>
                                                    <small class="text-muted"><?= htmlspecialchars($log['details']) ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <code><?= htmlspecialchars($log['ip_address'] ?? 'N/A') ?></code>
                                            </td>
                                            <td>
                                                <small class="text-muted" title="<?= htmlspecialchars($log['user_agent'] ?? '') ?>">
                                                    <?= substr($log['user_agent'] ?? 'N/A', 0, 30) ?>...
                                                </small>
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
    <?php include '../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function exportAuditLog() {
            // Get current filters
            const params = new URLSearchParams(window.location.search);
            window.location.href = 'export-audit-log.php?' + params.toString();
        }
        
        // Auto-refresh every 30 seconds (optional)
        // setInterval(() => {
        //     window.location.reload();
        // }, 30000);
    </script>
</body>
</html>

<?php
// Helper functions
function getSeverityClass($action) {
    $critical_actions = ['login_failed', 'user_deleted', 'data_breach', 'security_violation'];
    $high_actions = ['user_created', 'user_modified', 'permission_changed'];
    $medium_actions = ['login_success', 'password_changed', 'data_exported'];
    
    if (in_array($action, $critical_actions)) return 'critical';
    if (in_array($action, $high_actions)) return 'high';
    if (in_array($action, $medium_actions)) return 'medium';
    return 'info';
}

function getActionType($action) {
    $security_actions = ['login_failed', 'login_success', 'password_changed', 'security_violation'];
    $user_actions = ['user_created', 'user_modified', 'user_deleted', 'permission_changed'];
    $data_actions = ['data_exported', 'data_modified', 'data_deleted', 'data_breach'];
    
    if (in_array($action, $security_actions)) return 'security';
    if (in_array($action, $user_actions)) return 'user';
    if (in_array($action, $data_actions)) return 'data';
    return 'system';
}
?>