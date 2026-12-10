<?php
// view_donation.php

session_start();
require '../includes/config.php';
require '../includes/auth.php';
require '../includes/functions.php';

if ($_SESSION['role'] !== 'donor') {
    header("Location: ../login.php");
    exit();
}

$donation_id = $_GET['id'] ?? 0;
$donor_id = $_SESSION['user_id'];

// Fetch donation details
$stmt = $pdo->prepare("SELECT d.*, c.name as campaign_name 
                      FROM donations d 
                      LEFT JOIN campaigns c ON d.campaign_id = c.id 
                      WHERE d.id = ? AND d.donor_id = ?");
$stmt->execute([$donation_id, $donor_id]);
$donation = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$donation) {
    header("Location: my_donations.php");
    exit();
}

$donorName = isset($_SESSION['name']) ? htmlspecialchars($_SESSION['name']) : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Donation Details | Toumai NGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .donation-details dt {
            font-weight: 500;
        }
        .donation-image {
            max-height: 300px;
            object-fit: contain;
        }
    </style>
</head>
<body>
    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-lg-3 mb-4">
                <?php include 'donor_sidebar.php'; ?>
            </div>

            <div class="col-lg-9">
                <nav aria-label="breadcrumb" class="mb-4">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="my_donations.php">My Donations</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Donation Details</li>
                    </ol>
                </nav>

                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Donation #<?= $donation['id'] ?></h5>
                        <span class="badge bg-<?= 
                            $donation['status'] === 'approved' ? 'success' : 
                            ($donation['status'] === 'pending' ? 'warning' : 'danger') 
                        ?>">
                            <?= ucfirst($donation['status']) ?>
                        </span>
                    </div>
                    <div class="card-body">
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <h6 class="border-bottom pb-2 mb-3">Donation Information</h6>
                                <dl class="row donation-details">
                                    <dt class="col-sm-4">Date</dt>
                                    <dd class="col-sm-8"><?= date('F j, Y, g:i a', strtotime($donation['created_at'])) ?></dd>

                                    <dt class="col-sm-4">Type</dt>
                                    <dd class="col-sm-8"><?= ucfirst($donation['type']) ?></dd>

                                    <?php if ($donation['type'] === 'money'): ?>
                                        <dt class="col-sm-4">Amount</dt>
                                        <dd class="col-sm-8">$<?= number_format($donation['amount'], 2) ?></dd>
                                    <?php else: ?>
                                        <dt class="col-sm-4">Quantity</dt>
                                        <dd class="col-sm-8"><?= $donation['quantity'] ?> items</dd>
                                    <?php endif; ?>

                                    <dt class="col-sm-4">Campaign</dt>
                                    <dd class="col-sm-8"><?= $donation['campaign_name'] ? htmlspecialchars($donation['campaign_name']) : 'General Donation' ?></dd>

                                    <dt class="col-sm-4">Recurring</dt>
                                    <dd class="col-sm-8"><?= $donation['is_recurring'] ? 'Yes' : 'No' ?></dd>

                                    <dt class="col-sm-4">Anonymous</dt>
                                    <dd class="col-sm-8"><?= $donation['is_anonymous'] ? 'Yes' : 'No' ?></dd>
                                </dl>
                            </div>

                            <div class="col-md-6">
                                <h6 class="border-bottom pb-2 mb-3">Additional Details</h6>
                                <div class="mb-3">
                                    <dt class="mb-1">Description</dt>
                                    <dd><?= nl2br(htmlspecialchars($donation['description'])) ?></dd>
                                </div>

                                <?php if ($donation['image_path']): ?>
                                    <div class="mt-4">
                                        <dt class="mb-2">Donation Image</dt>
                                        <img src="../<?= htmlspecialchars($donation['image_path']) ?>" 
                                             class="img-thumbnail donation-image" alt="Donation image">
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                                               <div class="d-flex justify-content-between mt-4">
                            <a href="my_donations.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left"></i> Back to My Donations
                            </a>
                            <div>
                                <?php if ($donation['status'] === 'pending'): ?>
                                    <button class="btn btn-outline-danger me-2" disabled>
                                        <i class="bi bi-x-circle"></i> Cancel Donation
                                    </button>
                                <?php endif; ?>
                                
                                <?php if ($donation['status'] === 'approved'): ?>
                                    <a href="generate-receipt.php?id=<?= $donation['id'] ?>" class="btn btn-success me-2">
                                        <i class="bi bi-download me-1"></i> Download Receipt
                                    </a>
                                <?php elseif ($donation['status'] === 'pending'): ?>
                                    <button class="btn btn-outline-secondary me-2" disabled>
                                        <i class="bi bi-receipt"></i> Receipt (After Approval)
                                    </button>
                                <?php endif; ?>
                                
                                <?php if ($donation['type'] !== 'money'): ?>
                                    <a href="donation-tracking.php?id=<?= $donation['id'] ?>" class="btn btn-outline-primary">
                                        <i class="bi bi-truck"></i> Track Delivery
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>