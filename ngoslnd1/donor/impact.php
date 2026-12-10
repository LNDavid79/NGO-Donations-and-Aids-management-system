<?php
session_start();

// Check if user is logged in and is a donor
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'donor') {
    header("Location: ../login.php");
    exit();
}

require '../includes/config.php';

$donor_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Get all donations by this donor with their tracking information
try {
    $stmt = $pdo->prepare("
        SELECT 
            d.id as donation_id,
            d.amount,
            d.type as donation_type,
            d.created_at as donation_date,
            d.status as donation_status,
            d.payment_gateway as payment_method,
            d.description,
            d.is_monetary,
            d.quantity,
            dt.id as tracking_id,
            dt.distribution_date,
            dt.evidence_images,
            dt.notes as tracking_notes,
            dt.created_at as tracking_created_at,
            fo.name as field_officer_name,
            b.name as beneficiary_name,
            b.location as beneficiary_location,
            b.vulnerability_score
        FROM donations d
        LEFT JOIN donation_tracking dt ON d.id = dt.donation_id
        LEFT JOIN users fo ON dt.field_officer_id = fo.id
        LEFT JOIN beneficiaries b ON dt.beneficiary_id = b.id
        WHERE d.donor_id = ?
        ORDER BY d.created_at DESC, dt.distribution_date DESC
    ");
    $stmt->execute([$donor_id]);
    $donations = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Error loading donation history: " . $e->getMessage();
    $donations = [];
}

// Calculate statistics
$total_donations = count($donations);
$total_amount = 0;
$distributed_count = 0;
$pending_distribution = 0;
$monetary_donations = 0;
$in_kind_donations = 0;

foreach ($donations as $donation) {
    $total_amount += $donation['amount'];
    if ($donation['tracking_id']) {
        $distributed_count++;
    } else {
        $pending_distribution++;
    }
    
    if ($donation['is_monetary']) {
        $monetary_donations++;
    } else {
        $in_kind_donations++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Donation Tracking | Donor</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .donation-card {
            border-left: 4px solid;
            transition: all 0.3s ease;
        }
        .status-distributed { border-left-color: #28a745; }
        .status-approved { border-left-color: #17a2b8; }
        .status-pending { border-left-color: #ffc107; }
        .status-rejected { border-left-color: #dc3545; }
        
        .evidence-thumbnail {
            width: 80px;
            height: 60px;
            object-fit: cover;
            border-radius: 5px;
            cursor: pointer;
            border: 2px solid #dee2e6;
            transition: all 0.3s ease;
        }
        .evidence-thumbnail:hover {
            border-color: #007bff;
            transform: scale(1.05);
        }
        
        .stat-card {
            transition: transform 0.2s ease;
        }
        .stat-card:hover {
            transform: translateY(-2px);
        }
        
        .progress {
            height: 8px;
        }
        
        .type-badge {
            font-size: 0.75em;
        }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    
    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-12">
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="h3 mb-0"><i class="fas fa-map-marker-alt text-primary me-2"></i>Donation Tracking</h1>
                        <p class="text-muted">Track how your donations are making an impact</p>
                    </div>
                    <div class="btn-group">
                        <button type="button" class="btn btn-outline-primary" onclick="window.print()">
                            <i class="fas fa-print me-1"></i>Print Report
                        </button>
                    </div>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i><?= $error ?>
                    </div>
                <?php endif; ?>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stat-card bg-primary text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title text-white-50">Total Donated</h6>
                                        <h3 class="mb-0 text-white">$<?= number_format($total_amount, 2) ?></h3>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-hand-holding-usd fa-2x text-white-50"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stat-card bg-success text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title text-white-50">Distributed</h6>
                                        <h3 class="mb-0 text-white"><?= $distributed_count ?></h3>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-check-circle fa-2x text-white-50"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stat-card bg-warning text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title text-white-50">Pending Distribution</h6>
                                        <h3 class="mb-0 text-white"><?= $pending_distribution ?></h3>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-clock fa-2x text-white-50"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card stat-card bg-info text-white">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title text-white-50">Total Donations</h6>
                                        <h3 class="mb-0 text-white"><?= $total_donations ?></h3>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-gift fa-2x text-white-50"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Donation Types -->
                <?php if ($total_donations > 0): ?>
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="card-title mb-0">
                                    <i class="fas fa-chart-pie me-2"></i>Donation Types
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="row text-center">
                                    <div class="col-6">
                                        <div class="border rounded p-3">
                                            <i class="fas fa-money-bill-wave fa-2x text-success mb-2"></i>
                                            <h4><?= $monetary_donations ?></h4>
                                            <p class="mb-0 text-muted">Monetary</p>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="border rounded p-3">
                                            <i class="fas fa-box-open fa-2x text-primary mb-2"></i>
                                            <h4><?= $in_kind_donations ?></h4>
                                            <p class="mb-0 text-muted">In-Kind</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="card-title mb-0">
                                    <i class="fas fa-tasks me-2"></i>Distribution Progress
                                </h6>
                            </div>
                            <div class="card-body">
                                <div class="mb-2">
                                    <span class="fw-bold">Distributed: <?= $distributed_count ?> of <?= $total_donations ?> donations</span>
                                    <span class="text-muted ms-2">(<?= $total_donations > 0 ? round(($distributed_count / $total_donations) * 100) : 0 ?>%)</span>
                                </div>
                                <div class="progress">
                                    <div class="progress-bar bg-success" role="progressbar" 
                                         style="width: <?= $total_donations > 0 ? ($distributed_count / $total_donations) * 100 : 0 ?>%"
                                         aria-valuenow="<?= $total_donations > 0 ? ($distributed_count / $total_donations) * 100 : 0 ?>" 
                                         aria-valuemin="0" aria-valuemax="100">
                                    </div>
                                </div>
                                <div class="row mt-2 text-center">
                                    <div class="col-6">
                                        <span class="text-success">
                                            <i class="fas fa-check-circle me-1"></i>
                                            <?= $distributed_count ?> distributed
                                        </span>
                                    </div>
                                    <div class="col-6">
                                        <span class="text-warning">
                                            <i class="fas fa-clock me-1"></i>
                                            <?= $pending_distribution ?> pending
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Donation History -->
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-history me-2"></i>Donation History
                            <span class="badge bg-primary ms-2"><?= $total_donations ?> donations</span>
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($donations)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-donate fa-4x text-muted mb-3"></i>
                                <h4 class="text-muted">No Donations Yet</h4>
                                <p class="text-muted">You haven't made any donations yet. Start making an impact today!</p>
                                <a href="../donate.php" class="btn btn-primary">
                                    <i class="fas fa-heart me-2"></i>Make Your First Donation
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Date</th>
                                            <th>Type</th>
                                            <th>Amount/Quantity</th>
                                            <th>Status</th>
                                            <th>Distribution</th>
                                            <th>Evidence</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($donations as $donation): ?>
                                            <tr class="donation-card status-<?= 
                                                $donation['tracking_id'] ? 'distributed' : 
                                                ($donation['donation_status'] == 'approved' ? 'approved' : 
                                                ($donation['donation_status'] == 'rejected' ? 'rejected' : 'pending'))
                                            ?>">
                                                <td>
                                                    <strong><?= date('M j, Y', strtotime($donation['donation_date'])) ?></strong>
                                                </td>
                                                <td>
                                                    <span class="badge type-badge bg-<?= 
                                                        $donation['is_monetary'] ? 'success' : 'primary'
                                                    ?>">
                                                        <?= ucfirst($donation['donation_type']) ?>
                                                        <?= $donation['is_monetary'] ? ' (Money)' : ' (In-Kind)' ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($donation['is_monetary']): ?>
                                                        <strong class="text-success">$<?= number_format($donation['amount'], 2) ?></strong>
                                                    <?php else: ?>
                                                        <strong class="text-primary"><?= $donation['quantity'] ?> items</strong>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php
                                                    $status_class = [
                                                        'distributed' => 'bg-success',
                                                        'approved' => 'bg-info',
                                                        'pending' => 'bg-warning',
                                                        'rejected' => 'bg-danger'
                                                    ][$donation['donation_status']] ?? 'bg-secondary';
                                                    ?>
                                                    <span class="badge <?= $status_class ?>">
                                                        <?= ucfirst($donation['donation_status']) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($donation['tracking_id']): ?>
                                                        <div class="text-success">
                                                            <i class="fas fa-check-circle me-1"></i>
                                                            <strong>Distributed</strong>
                                                            <br>
                                                            <small class="text-muted">
                                                                <?= date('M j, Y', strtotime($donation['distribution_date'])) ?>
                                                            </small>
                                                        </div>
                                                    <?php else: ?>
                                                        <div class="text-warning">
                                                            <i class="fas fa-clock me-1"></i>
                                                            <span class="text-muted">Pending Distribution</span>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($donation['evidence_images']): ?>
                                                        <?php
                                                        $evidence_images = json_decode($donation['evidence_images'], true);
                                                        if (is_array($evidence_images) && !empty($evidence_images)):
                                                            foreach (array_slice($evidence_images, 0, 2) as $image): ?>
                                                                <img src="../uploads/evidence/<?= $image ?>" 
                                                                     class="evidence-thumbnail me-1"
                                                                     data-bs-toggle="modal" 
                                                                     data-bs-target="#evidenceModal<?= $donation['donation_id'] ?>"
                                                                     onerror="this.style.display='none'">
                                                            <?php endforeach;
                                                            if (count($evidence_images) > 2): ?>
                                                                <span class="badge bg-secondary">+<?= count($evidence_images) - 2 ?></span>
                                                            <?php endif;
                                                        endif;
                                                        ?>
                                                    <?php else: ?>
                                                        <span class="text-muted">No evidence yet</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <button type="button" class="btn btn-sm btn-outline-primary" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#detailsModal<?= $donation['donation_id'] ?>">
                                                        <i class="fas fa-eye"></i> Details
                                                    </button>
                                                </td>
                                            </tr>

                                            <!-- Donation Details Modal -->
                                            <div class="modal fade" id="detailsModal<?= $donation['donation_id'] ?>" tabindex="-1">
                                                <div class="modal-dialog modal-lg">
                                                    <div class="modal-content">
                                                        <div class="modal-header bg-primary text-white">
                                                            <h5 class="modal-title">
                                                                <i class="fas fa-info-circle me-2"></i>Donation Details
                                                            </h5>
                                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <div class="row">
                                                                <div class="col-md-6">
                                                                    <h6>Donation Information</h6>
                                                                    <p><strong>Type:</strong> 
                                                                        <span class="badge bg-<?= $donation['is_monetary'] ? 'success' : 'primary' ?>">
                                                                            <?= ucfirst($donation['donation_type']) ?>
                                                                            <?= $donation['is_monetary'] ? ' (Monetary)' : ' (In-Kind)' ?>
                                                                        </span>
                                                                    </p>
                                                                    <?php if ($donation['is_monetary']): ?>
                                                                        <p><strong>Amount:</strong> $<?= number_format($donation['amount'], 2) ?></p>
                                                                    <?php else: ?>
                                                                        <p><strong>Quantity:</strong> <?= $donation['quantity'] ?> items</p>
                                                                    <?php endif; ?>
                                                                    <p><strong>Date:</strong> <?= date('F j, Y', strtotime($donation['donation_date'])) ?></p>
                                                                    <p><strong>Payment Method:</strong> <?= ucfirst($donation['payment_method'] ?: 'Not specified') ?></p>
                                                                    <p><strong>Status:</strong> 
                                                                        <span class="badge <?= $status_class ?>">
                                                                            <?= ucfirst($donation['donation_status']) ?>
                                                                        </span>
                                                                    </p>
                                                                </div>
                                                                <div class="col-md-6">
                                                                    <h6>Distribution Status</h6>
                                                                    <?php if ($donation['tracking_id']): ?>
                                                                        <p><strong>Status:</strong> <span class="badge bg-success">Distributed</span></p>
                                                                        <p><strong>Distribution Date:</strong> <?= date('F j, Y', strtotime($donation['distribution_date'])) ?></p>
                                                                        <p><strong>Field Officer:</strong> <?= htmlspecialchars($donation['field_officer_name'] ?: 'Not assigned') ?></p>
                                                                    <?php else: ?>
                                                                        <p><strong>Status:</strong> <span class="badge bg-warning">Pending Distribution</span></p>
                                                                        <p class="text-muted">Your donation is being processed and will be distributed soon.</p>
                                                                    <?php endif; ?>
                                                                </div>
                                                            </div>

                                                            <?php if ($donation['description']): ?>
                                                                <div class="mt-3">
                                                                    <h6>Description</h6>
                                                                    <div class="card bg-light">
                                                                        <div class="card-body">
                                                                            <p class="mb-0"><?= nl2br(htmlspecialchars($donation['description'])) ?></p>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            <?php endif; ?>

                                                            <?php if ($donation['tracking_id']): ?>
                                                                <hr>
                                                                <h6>Beneficiary Information</h6>
                                                                <div class="row">
                                                                    <div class="col-md-6">
                                                                        <?php if ($donation['beneficiary_name']): ?>
                                                                            <p><strong>Beneficiary:</strong> <?= htmlspecialchars($donation['beneficiary_name']) ?></p>
                                                                        <?php else: ?>
                                                                            <p><strong>Beneficiary:</strong> <span class="text-muted">Multiple beneficiaries</span></p>
                                                                        <?php endif; ?>
                                                                        <?php if ($donation['beneficiary_location']): ?>
                                                                            <p><strong>Location:</strong> <?= htmlspecialchars($donation['beneficiary_location']) ?></p>
                                                                        <?php endif; ?>
                                                                    </div>
                                                                    <div class="col-md-6">
                                                                        <?php if ($donation['vulnerability_score']): ?>
                                                                            <p><strong>Vulnerability Score:</strong> 
                                                                                <span class="badge bg-<?= 
                                                                                    $donation['vulnerability_score'] >= 8 ? 'danger' : 
                                                                                    ($donation['vulnerability_score'] >= 5 ? 'warning' : 'info')
                                                                                ?>">
                                                                                    <?= $donation['vulnerability_score'] ?>/10
                                                                                </span>
                                                                            </p>
                                                                        <?php endif; ?>
                                                                    </div>
                                                                </div>

                                                                <?php if ($donation['tracking_notes']): ?>
                                                                    <div class="mt-3">
                                                                        <h6>Distribution Notes</h6>
                                                                        <div class="card bg-light">
                                                                            <div class="card-body">
                                                                                <p class="mb-0"><?= nl2br(htmlspecialchars($donation['tracking_notes'])) ?></p>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                <?php endif; ?>

                                                                <?php if ($donation['evidence_images']): ?>
                                                                    <div class="mt-3">
                                                                        <h6>Distribution Evidence</h6>
                                                                        <div class="row">
                                                                            <?php
                                                                            $evidence_images = json_decode($donation['evidence_images'], true);
                                                                            if (is_array($evidence_images)):
                                                                                foreach ($evidence_images as $image): ?>
                                                                                    <div class="col-md-3 mb-2">
                                                                                        <img src="../uploads/evidence/<?= $image ?>" 
                                                                                             class="img-thumbnail w-100 evidence-thumbnail"
                                                                                             data-bs-toggle="modal" 
                                                                                             data-bs-target="#evidenceModal<?= $donation['donation_id'] ?>"
                                                                                             onerror="this.style.display='none'"
                                                                                             style="height: 100px; object-fit: cover;">
                                                                                    </div>
                                                                                <?php endforeach;
                                                                            endif;
                                                                            ?>
                                                                        </div>
                                                                    </div>
                                                                <?php endif; ?>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Evidence Modal -->
                                            <?php if ($donation['evidence_images']): ?>
                                            <div class="modal fade" id="evidenceModal<?= $donation['donation_id'] ?>" tabindex="-1">
                                                <div class="modal-dialog modal-xl">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title">Distribution Evidence</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <div id="evidenceCarousel<?= $donation['donation_id'] ?>" class="carousel slide" data-bs-ride="carousel">
                                                                <div class="carousel-inner">
                                                                    <?php
                                                                    $evidence_images = json_decode($donation['evidence_images'], true);
                                                                    if (is_array($evidence_images)):
                                                                        foreach ($evidence_images as $index => $image): ?>
                                                                            <div class="carousel-item <?= $index === 0 ? 'active' : '' ?>">
                                                                                <img src="../uploads/evidence/<?= $image ?>" 
                                                                                     class="d-block w-100 rounded" 
                                                                                     style="max-height: 70vh; object-fit: contain;">
                                                                            </div>
                                                                        <?php endforeach;
                                                                    endif;
                                                                    ?>
                                                                </div>
                                                                <?php if (count($evidence_images) > 1): ?>
                                                                    <button class="carousel-control-prev" type="button" data-bs-target="#evidenceCarousel<?= $donation['donation_id'] ?>" data-bs-slide="prev">
                                                                        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                                                                        <span class="visually-hidden">Previous</span>
                                                                    </button>
                                                                    <button class="carousel-control-next" type="button" data-bs-target="#evidenceCarousel<?= $donation['donation_id'] ?>" data-bs-slide="next">
                                                                        <span class="carousel-control-next-icon" aria-hidden="true"></span>
                                                                        <span class="visually-hidden">Next</span>
                                                                    </button>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php endif; ?>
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