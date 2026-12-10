<?php
session_start();
require '../includes/config.php';
require '../includes/auth.php';
checkAdminAccess();

// Get messages from all users
$messages = $pdo->query("
    SELECT m.*, u.name as sender_name, u.role as sender_role,
           a.name as admin_name, 
           CASE 
               WHEN m.admin_id IS NULL THEN 'Unassigned' 
               WHEN m.admin_id = " . $_SESSION['user_id'] . " THEN 'Assigned to me'
               ELSE CONCAT('Assigned to: ', a.name) 
           END as assignment_status
    FROM messages m
    JOIN users u ON m.sender_id = u.id
    LEFT JOIN users a ON m.admin_id = a.id
    WHERE m.status != 'resolved'
    ORDER BY m.created_at DESC
")->fetchAll();

// Get user lists for quick access
$donors = $pdo->query("SELECT id, name FROM users WHERE role = 'donor' AND is_verified = 1")->fetchAll();
$beneficiaries = $pdo->query("SELECT id, name FROM users WHERE role = 'beneficiary' AND is_verified = 1")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Communication Hub | Toumai NGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
</head>
<style>
    .lnd{
        margin-top: 30px;
    }
</style>
<body>
    <?php include '../includes/navbar.php'; ?>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar (copy from your dashboard.php) -->
            <nav class="col-md-2 d-none d-md-block sidebar py-3" style="background: #212529;">
                <div class="text-center mb-4">
                    <h4 class="text-white lnd">Toumai NGO</h4>
                    <p class="text-muted small">Admin Panel</p>
                </div>
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            <i class="bi bi-speedometer2 me-2"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="communication_hub.php">
                            <i class="bi bi-chat-left-text me-2"></i> Communication Hub
                        </a>
                    </li>
                    <!-- Add other menu items as needed -->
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
                    <h1 class="h2">Communication Hub</h1>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newMessageModal">
                        <i class="bi bi-plus-circle"></i> New Message
                    </button>
                </div>

                <!-- Display messages -->
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success"><?= $_SESSION['success'] ?></div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger"><?= $_SESSION['error'] ?></div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>

                <!-- Message List -->
                <div class="card">
                    <div class="card-header">
                        <h5>Recent Messages</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>From</th>
                                        <th>Role</th>
                                        <th>Subject</th>
                                        <th>Status</th>
                                        <th>Assignment</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($messages as $message): ?>
                                    <tr class="<?= $message['status'] == 'unread' ? 'table-warning' : '' ?>">
                                        <td><?= htmlspecialchars($message['sender_name']) ?></td>
                                        <td><span class="badge bg-secondary"><?= ucfirst($message['sender_role']) ?></span></td>
                                        <td><?= htmlspecialchars($message['subject']) ?></td>
                                        <td><span class="badge bg-<?= getStatusBadge($message['status']) ?>"><?= ucfirst($message['status']) ?></span></td>
                                        <td><small><?= $message['assignment_status'] ?></small></td>
                                        <td><?= date('M j, g:i A', strtotime($message['created_at'])) ?></td>
                                        <td>
                                            <a href="view_message.php?id=<?= $message['id'] ?>" class="btn btn-sm btn-primary">View</a>
                                            <?php if ($message['admin_id'] !== $_SESSION['user_id']): ?>
                                                <a href="assign_message.php?id=<?= $message['id'] ?>" class="btn btn-sm btn-secondary">Assign to Me</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- New Message Modal -->
    <div class="modal fade" id="newMessageModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Send New Message</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="send_message.php" method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Recipient Type</label>
                            <select class="form-select" name="recipient_type" id="recipientType">
                                <option value="donor">Donor</option>
                                <option value="beneficiary">Beneficiary</option>
                                <option value="volunteer">Volunteer</option>
                                <option value="all">All Users</option>
                            </select>
                        </div>
                        <div class="mb-3" id="specificRecipient">
                            <label class="form-label">Select Recipient</label>
                            <select class="form-select" name="recipient_id">
                                <option value="">-- Select Recipient --</option>
                                <?php foreach ($donors as $donor): ?>
                                    <option value="<?= $donor['id'] ?>"><?= htmlspecialchars($donor['name']) ?> (Donor)</option>
                                <?php endforeach; ?>
                                <?php foreach ($beneficiaries as $beneficiary): ?>
                                    <option value="<?= $beneficiary['id'] ?>"><?= htmlspecialchars($beneficiary['name']) ?> (Beneficiary)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Subject</label>
                            <input type="text" class="form-control" name="subject" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Message</label>
                            <textarea class="form-control" name="message" rows="5" required></textarea>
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
   

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Show/hide specific recipient based on selection
        document.getElementById('recipientType').addEventListener('change', function() {
            const specificRecipient = document.getElementById('specificRecipient');
            specificRecipient.style.display = this.value === 'all' ? 'none' : 'block';
        });
    </script>
</body>
</html>

<?php
function getStatusBadge($status) {
    switch ($status) {
        case 'unread': return 'warning';
        case 'in_progress': return 'info';
        case 'resolved': return 'success';
        default: return 'secondary';
    }
}
?>