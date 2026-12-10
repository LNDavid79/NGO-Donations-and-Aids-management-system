<?php
session_start();
require '../includes/config.php';
require '../includes/auth.php';

// Verify admin access
checkAdminAccess();

$error = '';
$success = '';

// Handle admin verification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_admin'])) {
    $admin_id = intval($_POST['admin_id']);
    
    try {
        // Update admin verification status
        $stmt = $pdo->prepare("UPDATE users SET is_verified = 1 WHERE id = ? AND role = 'admin'");
        $stmt->execute([$admin_id]);
        
        // Log the verification
        $stmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, table_affected, record_id, ip_address) 
                              VALUES (?, 'verify_admin', 'users', ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $admin_id, $_SERVER['REMOTE_ADDR']]);
        
        $success = "Admin account verified successfully.";
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
    }
}

// Get pending admin accounts
try {
    $stmt = $pdo->prepare("SELECT id, name, email, created_at FROM users WHERE role = 'admin' AND is_verified = 0");
    $stmt->execute();
    $pending_admins = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Admin Accounts | Toumai NGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-lg-3 mb-4">
                <!-- Admin sidebar would go here -->
            </div>

            <div class="col-lg-9">
                <?php if ($success): ?>
                    <div class="alert alert-success mb-4"><?= htmlspecialchars($success) ?></div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger mb-4"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Pending Admin Verifications</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($pending_admins)): ?>
                            <p class="text-muted">No pending admin accounts to verify.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Email</th>
                                            <th>Registration Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pending_admins as $admin): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($admin['name']) ?></td>
                                            <td><?= htmlspecialchars($admin['email']) ?></td>
                                            <td><?= date('M j, Y', strtotime($admin['created_at'])) ?></td>
                                            <td>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="admin_id" value="<?= $admin['id'] ?>">
                                                    <button type="submit" name="verify_admin" class="btn btn-sm btn-success">
                                                        <i class="bi bi-check-circle"></i> Verify
                                                    </button>
                                                </form>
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
</body>
</html>