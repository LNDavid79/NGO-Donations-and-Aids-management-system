<?php
// my_donations.php

session_start();

require '../includes/config.php';
require '../includes/auth.php';
require '../includes/functions.php';

// Verify donor access
if ($_SESSION['role'] !== 'donor') {
    header("Location: ../login.php");
    exit();
}

// Fetch donor's donations ordered by creation date
$donor_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT d.*, c.name as campaign_name 
                      FROM donations d 
                      LEFT JOIN campaigns c ON d.campaign_id = c.id 
                      WHERE d.donor_id = ? 
                      ORDER BY d.created_at DESC");
$stmt->execute([$donor_id]);
$donations = $stmt->fetchAll(PDO::FETCH_ASSOC);

$donorName = isset($_SESSION['name']) ? htmlspecialchars($_SESSION['name']) : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Donations | Toumai NGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid py-4">
        <?php include_once '../includes/navbar.php'; ?>
        <div class="row">
            <div class="col-lg-3 mb-4 mt-3">
                <?php include 'donor_sidebar.php'; ?>
            </div>

            <div class="col-lg-9">
                <?php if (isset($_SESSION['donation_success'])): ?>
                    <div class="alert alert-success mb-4">
                        <?= htmlspecialchars($_SESSION['donation_success']) ?>
                        <?php unset($_SESSION['donation_success']); ?>
                    </div>
                <?php endif; ?>
                  
                <div class="card shadow-sm mb-4 mt-3">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">My Donations</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($donations)): ?>
                            <div class="alert alert-info">You haven't made any donations yet.</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Type</th>
                                            <th>Amount/Quantity</th>
                                            <th>Campaign</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($donations as $donation): ?>
                                            <tr>
                                                <td><?= date('M j, Y', strtotime($donation['created_at'])) ?></td>
                                                <td><?= ucfirst($donation['type']) ?></td>
                                                <td>
                                                    <?php if ($donation['type'] === 'money'): ?>
                                                        $<?= number_format($donation['amount'], 2) ?>
                                                    <?php else: ?>
                                                        <?= $donation['quantity'] ?> items
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?= $donation['campaign_name'] ? htmlspecialchars($donation['campaign_name']) : 'General' ?>
                                                </td>

                                                <td>
                                                    <span class="badge bg-<?= 
                                                        $donation['status'] === 'approved' ? 'success' : 
                                                        ($donation['status'] === 'pending' ? 'warning' : 
                                                        ($donation['status'] === 'rejected' ? 'danger' : 'info')) 
                                                    ?>">
                                                        <?= $donation['is_pledge'] ? 'Pledged' : ucfirst($donation['status']) ?>
                                                    </span>
                                                </td>
                                                
                                                <td>
                                                    <div class="d-flex gap-2">
                                                        <a href="view_donations.php?id=<?= $donation['id'] ?>" class="btn btn-sm btn-outline-primary">
                                                            <i class="bi bi-eye"></i> View
                                                        </a>
                                                        <?php if ($donation['status'] === 'approved'): ?>
                                                            <a href="generate-receipt.php?id=<?= $donation['id'] ?>" class="btn btn-sm btn-success" target="_blank">
                                                                <i class="bi bi-receipt"></i> Receipt
                                                            </a>
                                                        <?php endif; ?>
                                                        <?php if ($donation['type'] !== 'money'): ?>
                                                            <a href="donation-tracking.php?id=<?= $donation['id'] ?>" class="btn btn-sm btn-outline-secondary">
                                                                <i class="bi bi-truck"></i> Track
                                                            </a>
                                                        <?php endif; ?>
                                                    </div>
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