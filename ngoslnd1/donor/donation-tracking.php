<?php
// Get donation ID from URL parameter
$donationId = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Add required includes for DB and auth
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require '../includes/config.php';
require '../includes/auth.php';
require '../includes/functions.php';

// Verify donor access and donation ownership
if (!$donationId || $_SESSION['role'] !== 'donor') {
    header("Location: my_donations.php");
    exit();
}

// Get donation details with comprehensive tracking info
try {
    $stmt = $pdo->prepare("
        SELECT 
            d.*, 
            c.name as campaign_name,
            dt.distribution_date,
            dt.evidence_images,
            dt.notes as tracking_notes,
            dt.created_at as tracking_created_at,
            fo.name as field_officer_name,
            fo.phone as field_officer_phone,
            b.name as beneficiary_name,
            b.location as beneficiary_location,
            b.contact_info as beneficiary_contact
        FROM donations d
        LEFT JOIN campaigns c ON d.campaign_id = c.id
        LEFT JOIN donation_tracking dt ON d.id = dt.donation_id
        LEFT JOIN users fo ON dt.field_officer_id = fo.id
        LEFT JOIN beneficiaries b ON dt.beneficiary_id = b.id
        WHERE d.id = ? AND d.donor_id = ?
        ORDER BY dt.created_at DESC
        LIMIT 1
    ");
    $stmt->execute([$donationId, $_SESSION['user_id']]);
    $donation = $stmt->fetch();

    if (!$donation) {
        header("Location: my_donations.php");
        exit();
    }

    // Get all tracking history for this donation
    $trackingStmt = $pdo->prepare("
        SELECT 
            dt.*,
            fo.name as field_officer_name,
            b.name as beneficiary_name,
            b.location as beneficiary_location
        FROM donation_tracking dt
        LEFT JOIN users fo ON dt.field_officer_id = fo.id
        LEFT JOIN beneficiaries b ON dt.beneficiary_id = b.id
        WHERE dt.donation_id = ?
        ORDER BY dt.created_at DESC
    ");
    $trackingStmt->execute([$donationId]);
    $trackingHistory = $trackingStmt->fetchAll();

} catch (PDOException $e) {
    error_log("Donation tracking error: " . $e->getMessage());
    header("Location: my_donations.php");
    exit();
}

// Load latest logistics info if applicable
$logistics = null;
if ($donation['type'] !== 'money') {
    $logistics = getDonationLogistics($donationId);
}

// Function to determine tracking status based on tracking data
function getTrackingStatus($donation, $trackingHistory) {
    if (!empty($trackingHistory)) {
        $latestTracking = $trackingHistory[0];
        
        if (!empty($latestTracking['distribution_date'])) {
            return 'distributed';
        } elseif (!empty($latestTracking['field_officer_id'])) {
            return 'in_progress';
        } else {
            return 'assigned';
        }
    }
    
    return $donation['status']; // Fallback to donation status
}

$trackingStatus = getTrackingStatus($donation, $trackingHistory);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Donation Tracking | Toumai NGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .tracking-timeline {
            position: relative;
            max-width: 1200px;
            margin: 0 auto;
        }
        .tracking-timeline::after {
            content: '';
            position: absolute;
            width: 6px;
            background-color: #e9ecef;
            top: 0;
            bottom: 0;
            left: 50%;
            margin-left: -3px;
        }
        .milestone {
            padding: 10px 40px;
            position: relative;
            width: 50%;
            box-sizing: border-box;
        }
        .milestone::after {
            content: '';
            position: absolute;
            width: 25px;
            height: 25px;
            right: -13px;
            background-color: white;
            border: 4px solid #e9ecef;
            top: 15px;
            border-radius: 50%;
            z-index: 1;
        }
        .milestone.active::after {
            background-color: #28a745;
            border-color: #28a745;
        }
        .milestone.rejected::after {
            background-color: #dc3545;
            border-color: #dc3545;
        }
        .left {
            left: 0;
        }
        .right {
            left: 50%;
        }
        .left::after {
            right: -13px;
        }
        .right::after {
            left: -12px;
        }
        .milestone-content {
            padding: 20px 30px;
            background-color: white;
            position: relative;
            border-radius: 6px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .milestone.active .milestone-content {
            border-left: 4px solid #28a745;
        }
        .milestone.rejected .milestone-content {
            border-left: 4px solid #dc3545;
        }
        .evidence-gallery {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        .evidence-image {
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    
    <div class="container-fluid py-4">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-3 mb-4">
                <?php include 'donor_sidebar.php'; ?>
            </div>

            <!-- Main Content -->
            <div class="col-lg-9">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Donation Tracking - #<?= $donation['id'] ?></h5>
                        <div>
                            <?php if ($donation['status'] === 'approved'): ?>
                                <a href="generate-receipt.php?id=<?= $donation['id'] ?>" class="btn btn-success btn-sm me-2">
                                    <i class="bi bi-download me-1"></i> Download Receipt
                                </a>
                            <?php endif; ?>
                            <a href="my_donations.php" class="btn btn-sm btn-light">
                                <i class="bi bi-arrow-left"></i> Back to Donations
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <!-- Donation Summary -->
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <h6>Donation Information</h6>
                                <dl class="row">
                                    <dt class="col-sm-4">Date</dt>
                                    <dd class="col-sm-8"><?= date('F j, Y', strtotime($donation['created_at'])) ?></dd>

                                    <dt class="col-sm-4">Type</dt>
                                    <dd class="col-sm-8"><?= ucfirst($donation['type']) ?></dd>

                                    <dt class="col-sm-4">Amount/Quantity</dt>
                                    <dd class="col-sm-8">
                                        <?php if ($donation['type'] === 'money'): ?>
                                            $<?= number_format($donation['amount'], 2) ?>
                                        <?php else: ?>
                                            <?= $donation['quantity'] ?> items
                                        <?php endif; ?>
                                    </dd>

                                    <dt class="col-sm-4">Campaign</dt>
                                    <dd class="col-sm-8"><?= $donation['campaign_name'] ?: 'General Donation' ?></dd>
                                </dl>
                            </div>
                            <div class="col-md-6">
                                <h6>Tracking Information</h6>
                                <dl class="row">
                                    <dt class="col-sm-4">Status</dt>
                                    <dd class="col-sm-8">
                                        <span class="badge bg-<?= 
                                            $trackingStatus === 'distributed' ? 'success' : 
                                            ($trackingStatus === 'in_progress' ? 'info' : 
                                            ($trackingStatus === 'assigned' ? 'primary' : 
                                            ($donation['status'] === 'pending' ? 'warning' : 'danger'))) 
                                        ?>">
                                            <?= ucfirst(str_replace('_', ' ', $trackingStatus)) ?>
                                        </span>
                                    </dd>

                                    <?php if ($donation['field_officer_name']): ?>
                                        <dt class="col-sm-4">Field Officer</dt>
                                        <dd class="col-sm-8">
                                            <?= htmlspecialchars($donation['field_officer_name']) ?>
                                            <?php if ($donation['field_officer_phone']): ?>
                                                <br><small class="text-muted"><?= $donation['field_officer_phone'] ?></small>
                                            <?php endif; ?>
                                        </dd>
                                    <?php endif; ?>

                                    <?php if ($donation['distribution_date']): ?>
                                        <dt class="col-sm-4">Distributed On</dt>
                                        <dd class="col-sm-8"><?= date('F j, Y', strtotime($donation['distribution_date'])) ?></dd>
                                    <?php endif; ?>

                                    <?php if ($donation['beneficiary_name']): ?>
                                        <dt class="col-sm-4">Beneficiary</dt>
                                        <dd class="col-sm-8">
                                            <?= htmlspecialchars($donation['beneficiary_name']) ?>
                                            <?php if ($donation['beneficiary_location']): ?>
                                                <br><small class="text-muted"><?= $donation['beneficiary_location'] ?></small>
                                            <?php endif; ?>
                                        </dd>
                                    <?php endif; ?>
                                </dl>
                            </div>
                        </div>

                        <!-- Tracking History -->
                        <?php if (!empty($trackingHistory)): ?>
                        <div class="mb-4">
                            <h6>Tracking History</h6>
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Field Officer</th>
                                            <th>Beneficiary</th>
                                            <th>Distribution Date</th>
                                            <th>Notes</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($trackingHistory as $tracking): ?>
                                        <tr>
                                            <td><?= date('M j, Y', strtotime($tracking['created_at'])) ?></td>
                                            <td><?= $tracking['field_officer_name'] ?: 'N/A' ?></td>
                                            <td><?= $tracking['beneficiary_name'] ?: 'N/A' ?></td>
                                            <td>
                                                <?php if ($tracking['distribution_date']): ?>
                                                    <?= date('M j, Y', strtotime($tracking['distribution_date'])) ?>
                                                <?php else: ?>
                                                    Not distributed
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($tracking['notes']): ?>
                                                    <small><?= nl2br(htmlspecialchars($tracking['notes'])) ?></small>
                                                <?php else: ?>
                                                    <span class="text-muted">No notes</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Enhanced Tracking Timeline -->
                        <h6 class="mb-3">Delivery Progress</h6>
                        <?php 
                        $milestones = [
                            ['status' => 'pending', 'title' => 'Donation Received', 'description' => 'Your donation has been received and is awaiting processing.'],
                            ['status' => 'assigned', 'title' => 'Assigned for Distribution', 'description' => 'Your donation has been assigned to a field officer for distribution.'],
                            ['status' => 'in_progress', 'title' => 'Distribution in Progress', 'description' => 'Field officer is currently delivering your donation to beneficiaries.'],
                            ['status' => 'distributed', 'title' => 'Successfully Distributed', 'description' => 'Your donation has been successfully delivered to beneficiaries.']
                        ];
                        
                        $currentMilestoneIndex = 0;
                        foreach ($milestones as $index => $milestone) {
                            if ($trackingStatus === $milestone['status']) {
                                $currentMilestoneIndex = $index;
                                break;
                            }
                        }
                        ?>
                        
                        <div class="tracking-timeline">
                            <?php foreach ($milestones as $index => $milestone): 
                                $isActive = $index <= $currentMilestoneIndex;
                                $position = $index % 2 === 0 ? 'left' : 'right';
                            ?>
                            <div class="milestone <?= $position ?> <?= $isActive ? 'active' : '' ?>">
                                <div class="milestone-content">
                                    <h6><?= $milestone['title'] ?></h6>
                                    <p class="mb-2"><?= $milestone['description'] ?></p>
                                    
                                    <!-- Additional info for specific milestones -->
                                    <?php if ($isActive && $milestone['status'] === 'assigned' && $donation['field_officer_name']): ?>
                                        <small class="text-muted">
                                            <i class="bi bi-person-check me-1"></i>
                                            Assigned to: <?= $donation['field_officer_name'] ?>
                                        </small>
                                    <?php elseif ($isActive && $milestone['status'] === 'distributed' && $donation['distribution_date']): ?>
                                        <small class="text-muted">
                                            <i class="bi bi-calendar-check me-1"></i>
                                            Distributed on: <?= date('F j, Y', strtotime($donation['distribution_date'])) ?>
                                        </small>
                                    <?php endif; ?>
                                    
                                    <div class="mt-2">
                                        <?php if ($isActive): ?>
                                            <?php if ($index === $currentMilestoneIndex): ?>
                                                <span class="badge bg-success">
                                                    <i class="bi bi-check-circle-fill me-1"></i> Current Status
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">
                                                    <i class="bi bi-check-circle-fill me-1"></i> Completed
                                                </span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="badge bg-light text-dark">
                                                <i class="bi bi-clock me-1"></i> Pending
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Distribution Evidence -->
                        <?php if (!empty($donation['evidence_images'])): 
                            $evidenceImages = json_decode($donation['evidence_images'], true);
                            if (is_array($evidenceImages) && !empty($evidenceImages)):
                        ?>
                        <div class="mt-5">
                            <h6>Distribution Evidence</h6>
                            <div class="evidence-gallery">
                                <?php foreach ($evidenceImages as $image): ?>
                                <div class="evidence-image">
                                    <img src="../<?= htmlspecialchars($image) ?>" 
                                         class="img-fluid w-100" 
                                         alt="Distribution Evidence"
                                         style="height: 200px; object-fit: cover;">
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; endif; ?>

                        <!-- Tracking Notes -->
                        <?php if (!empty($donation['tracking_notes'])): ?>
                        <div class="mt-4">
                            <h6>Distribution Notes</h6>
                            <div class="card">
                                <div class="card-body">
                                    <p class="mb-0"><?= nl2br(htmlspecialchars($donation['tracking_notes'])) ?></p>
                                </div>
                            </div>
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