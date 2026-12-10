<?php
// admin/campaign_proposals.php
session_start();
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

// Verify admin access
if ($_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Handle campaign approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['approve_campaign'])) {
        $campaignId = intval($_POST['campaign_id']);
        
        try {
            $updateStmt = $pdo->prepare("
                UPDATE campaigns 
                SET status = 'active', approved_by = ?, approved_at = NOW() 
                WHERE id = ?
            ");
            $updateStmt->execute([$_SESSION['user_id'], $campaignId]);
            
            $_SESSION['success_message'] = "Campaign approved successfully!";
            
        } catch (PDOException $e) {
            error_log("Campaign approval error: " . $e->getMessage());
            $_SESSION['error_message'] = 'Error approving campaign: ' . $e->getMessage();
        }
        
    } elseif (isset($_POST['reject_campaign'])) {
        $campaignId = intval($_POST['campaign_id']);
        $rejectionReason = $_POST['rejection_reason'] ?? '';
        
        if (empty($rejectionReason)) {
            $_SESSION['error_message'] = 'Please provide a reason for rejection';
            header("Location: campaign_proposals.php");
            exit();
        }
        
        try {
            $updateStmt = $pdo->prepare("
                UPDATE campaigns 
                SET status = 'cancelled', rejection_reason = ? 
                WHERE id = ?
            ");
            $updateStmt->execute([$rejectionReason, $campaignId]);
            
            $_SESSION['success_message'] = "Campaign rejected successfully!";
            
        } catch (PDOException $e) {
            error_log("Campaign rejection error: " . $e->getMessage());
            $_SESSION['error_message'] = 'Error rejecting campaign: ' . $e->getMessage();
        }
    }
    
    header("Location: campaign_proposals.php");
    exit();
}

// Get filter parameter
$filterStatus = $_GET['status'] ?? 'pending';

// Build query based on filter
if ($filterStatus === 'pending') {
    $query = "SELECT c.*, u.name as proposer_name, u.email as proposer_email 
              FROM campaigns c 
              JOIN users u ON c.proposed_by = u.id 
              WHERE c.status = 'pending' 
              ORDER BY c.created_at DESC";
} else {
    $query = "SELECT c.*, u.name as proposer_name, u.email as proposer_email, 
                     admin.name as approver_name
              FROM campaigns c 
              JOIN users u ON c.proposed_by = u.id 
              LEFT JOIN users admin ON c.approved_by = admin.id 
              WHERE c.status != 'pending' 
              ORDER BY c.created_at DESC";
}

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $campaigns = $stmt->fetchAll();
} catch (PDOException $e) {
    $campaigns = [];
    error_log("Campaigns fetch error: " . $e->getMessage());
}

// Get statistics
$pendingCount = 0;
$approvedCount = 0;
$rejectedCount = 0;

try {
    $statsStmt = $pdo->prepare("
        SELECT status, COUNT(*) as count 
        FROM campaigns 
        GROUP BY status
    ");
    $statsStmt->execute();
    $stats = $statsStmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    $pendingCount = $stats['pending'] ?? 0;
    $approvedCount = $stats['active'] ?? 0;
    $rejectedCount = $stats['cancelled'] ?? 0;
} catch (PDOException $e) {
    error_log("Stats fetch error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Campaign Proposals | Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .sidebar-col {
            max-width: 250px;
            padding-right: 0;
        }
        .main-content-col {
            padding-left: 15px;
            margin-left: 250px;
            max-width: calc(100% - 250px);
        }
        .campaign-card {
            transition: transform 0.2s;
        }
        .campaign-card:hover {
            transform: translateY(-2px);
        }
        .status-badge {
            font-size: 0.8em;
        }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-2 sidebar-col">
                <?php include 'admin_sidebar.php'; ?>
            </div>

            <!-- Main Content -->
            <div class="col-lg-10 main-content-col">
                <div class="container-fluid py-4">
                    <!-- Statistics Cards -->
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="card bg-warning text-dark">
                                <div class="card-body text-center">
                                    <h4><?= $pendingCount ?></h4>
                                    <p class="mb-0">Pending Proposals</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card bg-success text-white">
                                <div class="card-body text-center">
                                    <h4><?= $approvedCount ?></h4>
                                    <p class="mb-0">Approved Campaigns</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card bg-danger text-white">
                                <div class="card-body text-center">
                                    <h4><?= $rejectedCount ?></h4>
                                    <p class="mb-0">Rejected Proposals</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card shadow-sm">
                        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">
                                <?= $filterStatus === 'pending' ? 'Pending Campaign Proposals' : 'Campaign Decision History' ?>
                            </h5>
                            <div>
                                <div class="btn-group">
                                    <button type="button" class="btn btn-light btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                                        <i class="bi bi-filter"></i> View: <?= ucfirst($filterStatus) ?>
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li><a class="dropdown-item <?= $filterStatus === 'pending' ? 'active' : '' ?>" 
                                               href="?status=pending">Pending Proposals</a></li>
                                        <li><a class="dropdown-item <?= $filterStatus === 'history' ? 'active' : '' ?>" 
                                               href="?status=history">Decision History</a></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <?php if (isset($_SESSION['success_message'])): ?>
                                <div class="alert alert-success"><?= $_SESSION['success_message'] ?></div>
                                <?php unset($_SESSION['success_message']); ?>
                            <?php endif; ?>

                            <?php if (isset($_SESSION['error_message'])): ?>
                                <div class="alert alert-danger"><?= $_SESSION['error_message'] ?></div>
                                <?php unset($_SESSION['error_message']); ?>
                            <?php endif; ?>

                            <?php if (empty($campaigns)): ?>
                                <div class="alert alert-info text-center">
                                    <i class="bi bi-inbox display-4 d-block mb-2"></i>
                                    No <?= $filterStatus === 'pending' ? 'pending' : 'processed' ?> campaign proposals found.
                                </div>
                            <?php else: ?>
                                <div class="row">
                                    <?php foreach ($campaigns as $campaign): ?>
                                    <div class="col-md-6 mb-4">
                                        <div class="card campaign-card h-100">
                                            <div class="card-header d-flex justify-content-between align-items-center">
                                                <h6 class="mb-0"><?= htmlspecialchars($campaign['name']) ?></h6>
                                                <span class="badge bg-<?= 
                                                    $campaign['status'] === 'active' ? 'success' : 
                                                    ($campaign['status'] === 'pending' ? 'warning' : 'danger')
                                                ?> status-badge">
                                                    <?= ucfirst($campaign['status']) ?>
                                                </span>
                                            </div>
                                            <div class="card-body">
                                                <p class="card-text"><?= htmlspecialchars(substr($campaign['description'], 0, 150)) ?>...</p>
                                                
                                                <div class="mb-2">
                                                    <strong>Category:</strong>
                                                    <span class="badge bg-info"><?= ucfirst($campaign['category']) ?></span>
                                                </div>
                                                
                                                <div class="mb-2">
                                                    <strong>Target Amount:</strong>
                                                    $<?= number_format($campaign['target_amount'], 2) ?>
                                                </div>
                                                
                                                <div class="mb-2">
                                                    <strong>Proposed By:</strong>
                                                    <?= htmlspecialchars($campaign['proposer_name']) ?>
                                                    <br><small class="text-muted"><?= htmlspecialchars($campaign['proposer_email']) ?></small>
                                                </div>
                                                
                                                <div class="mb-2">
                                                    <strong>Duration:</strong>
                                                    <?= date('M j, Y', strtotime($campaign['start_date'])) ?> - 
                                                    <?= date('M j, Y', strtotime($campaign['end_date'])) ?>
                                                </div>
                                                
                                                <?php if ($campaign['status'] === 'pending'): ?>
                                                    <div class="mt-3">
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="campaign_id" value="<?= $campaign['id'] ?>">
                                                            <button type="submit" name="approve_campaign" class="btn btn-success btn-sm">
                                                                <i class="bi bi-check-circle"></i> Approve
                                                            </button>
                                                        </form>
                                                        
                                                        <button type="button" class="btn btn-danger btn-sm" 
                                                                data-bs-toggle="modal" 
                                                                data-bs-target="#rejectModal<?= $campaign['id'] ?>">
                                                            <i class="bi bi-x-circle"></i> Reject
                                                        </button>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="mt-2">
                                                        <small class="text-muted">
                                                            <?php if ($campaign['status'] === 'active'): ?>
                                                                Approved by <?= htmlspecialchars($campaign['approver_name']) ?> 
                                                                on <?= date('M j, Y', strtotime($campaign['approved_at'])) ?>
                                                            <?php else: ?>
                                                                Rejected - <?= htmlspecialchars($campaign['rejection_reason']) ?>
                                                            <?php endif; ?>
                                                        </small>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Reject Modal for each campaign -->
                                    <?php if ($campaign['status'] === 'pending'): ?>
                                    <div class="modal fade" id="rejectModal<?= $campaign['id'] ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Reject Campaign Proposal</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form method="POST">
                                                    <div class="modal-body">
                                                        <p>You are about to reject the campaign: <strong><?= htmlspecialchars($campaign['name']) ?></strong></p>
                                                        <div class="mb-3">
                                                            <label class="form-label">Reason for Rejection *</label>
                                                            <textarea class="form-control" name="rejection_reason" rows="4" 
                                                                      placeholder="Please provide a reason for rejecting this campaign proposal..." 
                                                                      required></textarea>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <input type="hidden" name="campaign_id" value="<?= $campaign['id'] ?>">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" name="reject_campaign" class="btn btn-danger">Reject Campaign</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>