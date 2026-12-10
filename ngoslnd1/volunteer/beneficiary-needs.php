<?php
session_start();
require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if user is logged in and is a volunteer
requireLogin();
if ($_SESSION['role'] !== 'volunteer') {
    header("Location: ../login.php");
    exit();
}

$uid = (int)($_SESSION['user_id'] ?? 0);

// Get beneficiary needs from aid requests
try {
    $stmt = $pdo->prepare("
        SELECT ar.*, u.name as beneficiary_name, u.phone, u.address, u.country
        FROM aid_requests ar
        JOIN users u ON ar.beneficiary_id = u.id
        WHERE ar.status = 'approved'
        ORDER BY ar.priority DESC, ar.created_at DESC
    ");
    $stmt->execute();
    $needs = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
    $needs = [];
}

// Get assigned beneficiaries for this volunteer
try {
    $stmt = $pdo->prepare("
        SELECT DISTINCT b.id, b.name, b.phone, b.address, b.country
        FROM users b
        JOIN aid_requests ar ON b.id = ar.beneficiary_id
        JOIN donation_tracking dt ON dt.beneficiary_id = b.id
        WHERE dt.field_officer_id = ? AND b.role = 'beneficiary'
        ORDER BY b.name
    ");
    $stmt->execute([$uid]);
    $assigned_beneficiaries = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
    $assigned_beneficiaries = [];
}
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Beneficiary Needs | Toumai NGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="css/volunteer_dashboard.css" rel="stylesheet">
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>
    <div class="container-fluid">
      <div class="row">
        <aside class="col-md-3 col-lg-2 pt-4"><?php include __DIR__ . '/sidebar.php'; ?></aside>
        <main class="col-md-9 ms-sm-auto col-lg-10 px-4 pt-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-3 border-bottom">
                <h2><i class="bi bi-people me-2"></i>Beneficiary Needs</h2>
            </div>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <div class="row g-4">
                <!-- Assigned Beneficiaries -->
                <div class="col-md-4">
                    <div class="card shadow-sm h-100">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">Your Assigned Beneficiaries</h5>
                        </div>
                        <div class="card-body p-0">
                            <div class="list-group list-group-flush">
                                <?php foreach ($assigned_beneficiaries as $b): ?>
                                    <div class="list-group-item">
                                        <h6 class="mb-1"><?= htmlspecialchars($b['name']) ?></h6>
                                        <p class="mb-1 small">
                                            <i class="bi bi-telephone me-1"></i> <?= htmlspecialchars($b['phone'] ?? 'N/A') ?>
                                        </p>
                                        <p class="mb-0 small text-muted">
                                            <i class="bi bi-geo-alt me-1"></i>
                                            <?= htmlspecialchars(trim($b['address'] . ', ' . $b['city'] . ', ' . $b['country'], ', ')) ?>
                                        </p>
                                    </div>
                                <?php endforeach; ?>
                                <?php if (empty($assigned_beneficiaries)): ?>
                                    <div class="text-center py-4">
                                        <i class="bi bi-people text-muted" style="font-size: 2rem;"></i>
                                        <p class="text-muted mt-2">No assigned beneficiaries yet.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Current Needs -->
                <div class="col-md-8">
                    <div class="card shadow-sm">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0">Current Support Needs</h5>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Beneficiary</th>
                                            <th>Need Type</th>
                                            <th>Priority</th>
                                            <th>Description</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($needs as $need): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($need['beneficiary_name']) ?></td>
                                                <td>
                                                    <?php 
                                                    $type_badge = match($need['aid_type'] ?? '') {
                                                        'food' => 'bg-success',
                                                        'medicine' => 'bg-danger',
                                                        'shelter' => 'bg-primary',
                                                        'clothing' => 'bg-info',
                                                        'education' => 'bg-warning',
                                                        default => 'bg-secondary'
                                                    };
                                                    ?>
                                                    <span class="badge <?= $type_badge ?>">
                                                        <?= htmlspecialchars(ucfirst($need['aid_type'] ?? 'Other')) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?= ($need['priority'] ?? '') === 'high' ? 'danger' : (($need['priority'] ?? '') === 'medium' ? 'warning' : 'secondary') ?>">
                                                        <?= htmlspecialchars(ucfirst($need['priority'] ?? 'low')) ?>
                                                    </span>
                                                </td>
                                                <td><?= htmlspecialchars($need['description'] ?? '') ?></td>
                                                <td>
                                                    <span class="badge bg-<?= ($need['status'] ?? '') === 'approved' ? 'success' : (($need['status'] ?? '') === 'pending' ? 'warning' : 'secondary') ?>">
                                                        <?= htmlspecialchars(ucfirst($need['status'] ?? '')) ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <?php if (empty($needs)): ?>
                                            <tr>
                                                <td colspan="5" class="text-center py-3 text-muted">No current needs found.</td>
                                            </tr>
                                        <?php endif; ?>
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
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>