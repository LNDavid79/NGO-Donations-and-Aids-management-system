<?php
session_start();
require '../includes/config.php';
require '../includes/auth.php';

// Verify admin access
checkAdminAccess();

// Get statistics
try {
    // User counts
    $userCounts = $pdo->query("
        SELECT role, COUNT(*) as count 
        FROM users 
        WHERE is_verified = 1
        GROUP BY role
    ")->fetchAll(PDO::FETCH_KEY_PAIR);

    // Recent donations
    $recentDonations = $pdo->query("
        SELECT d.id, d.amount, d.type, d.created_at, u.name as donor_name
        FROM donations d
        JOIN users u ON d.donor_id = u.id
        WHERE d.status = 'approved'
        ORDER BY d.created_at DESC
        LIMIT 5
    ")->fetchAll();

    // Pending aid requests
    $pendingRequests = $pdo->query("
        SELECT r.id, r.type, r.request_date, u.name as beneficiary_name, 
               r.beneficiary_id
        FROM aid_requests r
        JOIN users u ON r.beneficiary_id = u.id
        WHERE r.status = 'pending'
        ORDER BY r.request_date DESC
        LIMIT 5
    ")->fetchAll();

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

// Recent activities
$recentActivity = $pdo->query("
    (SELECT 'donation' as type, created_at, CONCAT('Donation: $', amount) as description 
     FROM donations ORDER BY created_at DESC LIMIT 3)
    UNION
    (SELECT 'user' as type, created_at, CONCAT('New ', role, ': ', name) as description 
     FROM users ORDER BY created_at DESC LIMIT 3)
    UNION
    (SELECT 'task' as type, created_at, CONCAT('Task: ', title) as description 
     FROM field_tasks ORDER BY created_at DESC LIMIT 3)
    ORDER BY created_at DESC LIMIT 5
")->fetchAll();

// widgets
$quickStats = $pdo->query("
    SELECT 
        (SELECT COUNT(*) FROM donations WHERE status = 'pending') as pending_donations,
        (SELECT COUNT(*) FROM aid_requests WHERE status = 'pending') as pending_requests,
        (SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) as new_users,
        (SELECT COUNT(*) FROM field_tasks WHERE status = 'in_progress') as in_progress_tasks
")->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Toumai NGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .sidebar {
            min-height: 100vh;
            background: #212529;
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,.75);
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            color: white;
            background: rgba(255,255,255,.1);
        }
        .card-animate:hover {
            transform: translateY(-5px);
            transition: all 0.3s ease;
        }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-2 d-none d-md-block sidebar py-3">
                <div class="text-center mb-4">
                    <h4 class="text-white">Toumai NGO</h4>
                    <p class="text-muted small">Admin Panel</p>
                </div>
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link active" href="dashboard.php">
                            <i class="bi bi-speedometer2 me-2"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="users.php">
                            <i class="bi bi-people me-2"></i> Manage Users
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="donations.php">
                            <i class="bi bi-cash-coin me-2"></i> Donations
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="aid-requests.php">
                            <i class="bi bi-heart me-2"></i> Aid Requests
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="reports.php">
                            <i class="bi bi-file-earmark-bar-graph me-2"></i> Reports
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="communication_hub.php">
                            <i class="bi bi-chat-left-text me-2"></i> Communication Hub
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="inventory.php">
                            <i class="bi bi-box-seam me-2"></i> Inventory
                        </a>
                    </li>
                    
                    <li class="nav-item">
                        <a class="nav-link" href="tasks.php">
                            <i class="bi bi-list-check me-2"></i> Field Tasks
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="backup.php">
                            <i class="bi bi-hdd-network me-2"></i> Backup
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="audit-log.php">
                            <i class="bi bi-journal-text me-2"></i> Audit Log
                        </a>
                    </li>
                    
                    <li class="nav-item">
                        <a class="nav-link" href="create_admin.php">
                            <i class="bi bi-person-plus me-2"></i> Create Admin
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="distribution_approvals.php">
                            <i class="bi bi-person-plus me-2"></i> Distributions
                        </a>
                    </li>
                    <li class="nav-item mt-3">
                        <a class="nav-link" href="../logout.php">
                            <i class="bi bi-box-arrow-right me-2"></i> Logout
                        </a>
                    </li>
                </ul>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Dashboard Overview</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-download"></i> Export Report
                        </button>
                    </div>
                </div>

                <!-- Stats Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-white bg-primary card-animate">
                            <div class="card-body">
                                <h5 class="card-title">Total Users</h5>
                                <h2 class="card-text">
                                    <?= array_sum($userCounts) ?>
                                </h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-success card-animate">
                            <div class="card-body">
                                <h5 class="card-title">Donors</h5>
                                <h2 class="card-text">
                                    <?= $userCounts['donor'] ?? 0 ?>
                                </h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-info card-animate">
                            <div class="card-body">
                                <h5 class="card-title">Beneficiaries</h5>
                                <h2 class="card-text">
                                    <?= $userCounts['beneficiary'] ?? 0 ?>
                                </h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-warning card-animate">
                            <div class="card-body">
                                <h5 class="card-title">Volunteers</h5>
                                <h2 class="card-text">
                                    <?= $userCounts['volunteer'] ?? 0 ?>
                                </h2>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Stats -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-white bg-danger">
                            <div class="card-body text-center">
                                <h4><?= $quickStats['pending_donations'] ?></h4>
                                <p class="mb-0">Pending Donations</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-warning">
                            <div class="card-body text-center">
                                <h4><?= $quickStats['pending_requests'] ?></h4>
                                <p class="mb-0">Pending Requests</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-info">
                            <div class="card-body text-center">
                                <h4><?= $quickStats['new_users'] ?></h4>
                                <p class="mb-0">New Users (7 days)</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-primary">
                            <div class="card-body text-center">
                                <h4><?= $quickStats['in_progress_tasks'] ?></h4>
                                <p class="mb-0">Tasks in Progress</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>Recent Activity</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($recentActivity)): ?>
                            <div class="list-group">
                                <?php foreach ($recentActivity as $activity): ?>
                                    <div class="list-group-item">
                                        <div class="d-flex justify-content-between">
                                            <span><?= htmlspecialchars($activity['description']) ?></span>
                                            <small class="text-muted"><?= date('M j, g:i A', strtotime($activity['created_at'])) ?></small>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-muted text-center mb-0">No recent activity</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Recent Donations & Pending Requests -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5>Recent Donations</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Donor</th>
                                                <th>Type</th>
                                                <th>Amount</th>
                                                <th>Date</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentDonations as $donation): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($donation['donor_name']) ?></td>
                                                <td><?= ucfirst($donation['type']) ?></td>
                                                <td>$<?= number_format($donation['amount'], 2) ?></td>
                                                <td><?= date('M j, Y', strtotime($donation['created_at'])) ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5>Pending Aid Requests</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Beneficiary</th>
                                                <th>Type</th>
                                                <th>Request Date</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($pendingRequests as $request): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($request['beneficiary_name']) ?></td>
                                                <td><?= ucfirst($request['type']) ?></td>
                                                <td><?= date('M j, Y', strtotime($request['request_date'])) ?></td>
                                                <td>
                                                    <button class="btn btn-sm btn-success">Approve</button>
                                                    <button class="btn btn-sm btn-danger">Reject</button>
                                                    <!-- Contact button -->
                                                    <button class="btn btn-sm btn-info" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#contactModal"
                                                            data-user-id="<?= $request['beneficiary_id'] ?>"
                                                            data-user-name="<?= htmlspecialchars($request['beneficiary_name']) ?>">
                                                        <i class="bi bi-envelope"></i> Contact
                                                    </button>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Quick Contact Modal -->
    <div class="modal fade" id="contactModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Contact User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="quick-contact.php" method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="user_id" id="contactUserId">
                        <div class="mb-3">
                            <label class="form-label">Recipient</label>
                            <input type="text" class="form-control" id="contactUserName" readonly>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Subject</label>
                            <input type="text" class="form-control" name="subject" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Message</label>
                            <textarea class="form-control" name="message" rows="4" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Send Message</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
 
    

    <script>
        // Populate contact modal with user info
        const contactModal = document.getElementById('contactModal');
        contactModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const userId = button.getAttribute('data-user-id');
            const userName = button.getAttribute('data-user-name');
            
            document.getElementById('contactUserId').value = userId;
            document.getElementById('contactUserName').value = userName;
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>