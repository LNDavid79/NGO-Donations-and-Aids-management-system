<?php
// admin/donations.php
session_start();
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

// Verify admin access
if ($_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $donationId = intval($_POST['donation_id']);
    $newStatus = $_POST['status'] ?? '';
    
    if (empty($newStatus)) {
        $_SESSION['error_message'] = 'Status is required';
        header("Location: donations.php");
        exit();
    }
    
    try {
        // Get donation details first
        $stmt = $pdo->prepare("SELECT d.*, u.email as donor_email, u.name as donor_name, c.name as campaign_name 
                              FROM donations d 
                              LEFT JOIN users u ON d.donor_id = u.id 
                              LEFT JOIN campaigns c ON d.campaign_id = c.id 
                              WHERE d.id = ?");
        $stmt->execute([$donationId]);
        $donation = $stmt->fetch();
        
        if (!$donation) {
            $_SESSION['error_message'] = 'Donation not found';
            header("Location: donations.php");
            exit();
        }
        
        // Update donation status
        $updateStmt = $pdo->prepare("UPDATE donations SET status = ? WHERE id = ?");
        $updateStmt->execute([$newStatus, $donationId]);
        
        // Generate receipt number if approving
        if ($newStatus === 'approved') {
            $receiptNumber = 'TMAI-' . date('Ymd') . '-' . str_pad($donationId, 6, '0', STR_PAD_LEFT);
            $receiptStmt = $pdo->prepare("UPDATE donations SET receipt_number = ? WHERE id = ?");
            $receiptStmt->execute([$receiptNumber, $donationId]);
        }
        
        // Send email notification to donor
        send_donation_status_email(
            $donation['donor_email'],
            $donation['donor_name'],
            $donationId,
            $newStatus,
            floatval($donation['amount']),
            $donation['type'],
            $donation['campaign_name']
        );
        
        $_SESSION['success_message'] = "Donation #$donationId status updated to " . ucfirst($newStatus) . "!";
        
    } catch (PDOException $e) {
        error_log("Status update error: " . $e->getMessage());
        $_SESSION['error_message'] = 'Error updating donation: ' . $e->getMessage();
    }
    
    header("Location: donations.php");
    exit();
}

// Handle manual financial donation entry
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_financial_donation'])) {
    $donorName = $_POST['donor_name'] ?? '';
    $donorEmail = $_POST['donor_email'] ?? '';
    $amount = floatval($_POST['amount'] ?? 0);
    $campaignId = $_POST['campaign_id'] ?? null;
    $description = $_POST['description'] ?? '';
    
    if (empty($donorName) || empty($donorEmail) || $amount <= 0) {
        $_SESSION['error_message'] = 'Please fill all required fields with valid data';
        header("Location: donations.php");
        exit();
    }
    
    try {
        // Check if donor exists, if not create a placeholder user
        $userStmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $userStmt->execute([$donorEmail]);
        $donor = $userStmt->fetch();
        
        if (!$donor) {
            // Create a placeholder user for the donor
            $insertUserStmt = $pdo->prepare("INSERT INTO users (name, email, role, created_at) VALUES (?, ?, 'donor', NOW())");
            $insertUserStmt->execute([$donorName, $donorEmail]);
            $donorId = $pdo->lastInsertId();
        } else {
            $donorId = $donor['id'];
        }
        
        // Insert the financial donation
        $insertStmt = $pdo->prepare("
            INSERT INTO donations 
            (donor_id, type, amount, description, campaign_id, status, is_monetary, payment_gateway, created_at) 
            VALUES (?, 'money', ?, ?, ?, 'approved', 1, 'manual', NOW())
        ");
        $insertStmt->execute([$donorId, $amount, $description, $campaignId]);
        
        $donationId = $pdo->lastInsertId();
        
        // Generate receipt number
        $receiptNumber = 'TMAI-' . date('Ymd') . '-' . str_pad($donationId, 6, '0', STR_PAD_LEFT);
        $receiptStmt = $pdo->prepare("UPDATE donations SET receipt_number = ? WHERE id = ?");
        $receiptStmt->execute([$receiptNumber, $donationId]);
        
        $_SESSION['success_message'] = "Financial donation of $" . number_format($amount, 2) . " added successfully!";
        
    } catch (PDOException $e) {
        error_log("Manual donation error: " . $e->getMessage());
        $_SESSION['error_message'] = 'Error adding donation: ' . $e->getMessage();
    }
    
    header("Location: donations.php");
    exit();
}

// Get filter parameters
$filterType = $_GET['type'] ?? 'all';
$filterStatus = $_GET['status'] ?? 'all';

// Build query with filters
$query = "
    SELECT d.*, u.name as donor_name, u.email as donor_email, c.name as campaign_name 
    FROM donations d 
    LEFT JOIN users u ON d.donor_id = u.id 
    LEFT JOIN campaigns c ON d.campaign_id = c.id 
    WHERE 1=1
";

$params = [];

if ($filterType !== 'all') {
    $query .= " AND d.type = ?";
    $params[] = $filterType;
}

if ($filterStatus !== 'all') {
    $query .= " AND d.status = ?";
    $params[] = $filterStatus;
}

$query .= " ORDER BY d.created_at DESC";

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $donations = $stmt->fetchAll();
} catch (PDOException $e) {
    $donations = [];
    error_log("Donations fetch error: " . $e->getMessage());
}

// Calculate statistics
$totalDonations = count($donations);
$totalAmount = 0;
$monetaryDonations = 0;
$inKindDonations = 0;

foreach ($donations as $donation) {
    if ($donation['type'] === 'money' || $donation['is_monetary'] == 1) {
        $totalAmount += floatval($donation['amount']);
        $monetaryDonations++;
    } else {
        $inKindDonations++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Donations | Admin</title>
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
        .container-fluid {
            padding-left: 0;
            padding-right: 0;
        }
        .row {
            margin-left: 0;
            margin-right: 0;
        }
        @media (max-width: 992px) {
            .sidebar-col {
                max-width: 100%;
            }
            .main-content-col {
                margin-left: 0;
                max-width: 100%;
                padding-left: 15px;
            }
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
                        <div class="col-md-3">
                            <div class="card bg-primary text-white">
                                <div class="card-body text-center">
                                    <h4><?= $totalDonations ?></h4>
                                    <p class="mb-0">Total Donations</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-success text-white">
                                <div class="card-body text-center">
                                    <h4>$<?= number_format($totalAmount, 2) ?></h4>
                                    <p class="mb-0">Total Amount</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-info text-white">
                                <div class="card-body text-center">
                                    <h4><?= $monetaryDonations ?></h4>
                                    <p class="mb-0">Financial Donations</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-warning text-dark">
                                <div class="card-body text-center">
                                    <h4><?= $inKindDonations ?></h4>
                                    <p class="mb-0">In-Kind Donations</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card shadow-sm">
                        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Manage Donations</h5>
                            <div>
                                <button class="btn btn-light btn-sm me-2" data-bs-toggle="modal" data-bs-target="#addFinancialModal">
                                    <i class="bi bi-plus-circle"></i> Add Financial Donation
                                </button>
                                <div class="btn-group">
                                    <button type="button" class="btn btn-light btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                                        <i class="bi bi-filter"></i> Filter
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li><a class="dropdown-item" href="?type=all&status=all">All Donations</a></li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li><a class="dropdown-item" href="?type=money&status=all">Financial Only</a></li>
                                        <li><a class="dropdown-item" href="?type=all&status=pending">Pending Only</a></li>
                                        <li><a class="dropdown-item" href="?type=all&status=approved">Approved Only</a></li>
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

                            <?php if (empty($donations)): ?>
                                <div class="alert alert-info">No donations found.</div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Donor</th>
                                                <th>Type</th>
                                                <th>Amount/Quantity</th>
                                                <th>Payment Method</th>
                                                <th>Campaign</th>
                                                <th>Status</th>
                                                <th>Date</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($donations as $donation): ?>
                                            <tr>
                                                <td>#<?= $donation['id'] ?></td>
                                                <td>
                                                    <?= htmlspecialchars($donation['donor_name']) ?><br>
                                                    <small class="text-muted"><?= htmlspecialchars($donation['donor_email']) ?></small>
                                                </td>
                                                <td>
                                                    <?= ucfirst($donation['type']) ?>
                                                    <?php if ($donation['is_monetary'] == 1): ?>
                                                        <br><small class="badge bg-success">Financial</small>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($donation['type'] === 'money' || $donation['is_monetary'] == 1): ?>
                                                        $<?= number_format($donation['amount'], 2) ?>
                                                    <?php else: ?>
                                                        <?= $donation['quantity'] ?> items
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($donation['paystack_reference']): ?>
                                                        <span class="badge bg-primary">Paystack</span>
                                                        <br><small><?= $donation['paystack_reference'] ?></small>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary">Manual</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= $donation['campaign_name'] ?: 'General' ?></td>
                                                <td>
                                                    <span class="badge bg-<?= 
                                                        $donation['status'] === 'approved' ? 'success' : 
                                                        ($donation['status'] === 'pending' ? 'warning' : 
                                                        ($donation['status'] === 'rejected' ? 'danger' : 'info')) 
                                                    ?>">
                                                        <?= ucfirst($donation['status']) ?>
                                                    </span>
                                                </td>
                                                <td><?= date('M j, Y', strtotime($donation['created_at'])) ?></td>
                                                <td>
                                                    <div class="dropdown">
                                                        <button class="btn btn-sm btn-outline-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                                            Actions
                                                        </button>
                                                        <ul class="dropdown-menu">
                                                            <li>
                                                                <form method="POST" class="d-inline">
                                                                    <input type="hidden" name="donation_id" value="<?= $donation['id'] ?>">
                                                                    <input type="hidden" name="status" value="approved">
                                                                    <button type="submit" name="update_status" class="dropdown-item">Approve</button>
                                                                </form>
                                                            </li>
                                                            <li>
                                                                <form method="POST" class="d-inline">
                                                                    <input type="hidden" name="donation_id" value="<?= $donation['id'] ?>">
                                                                    <input type="hidden" name="status" value="rejected">
                                                                    <button type="submit" name="update_status" class="dropdown-item">Reject</button>
                                                                </form>
                                                            </li>
                                                            <li>
                                                                <form method="POST" class="d-inline">
                                                                    <input type="hidden" name="donation_id" value="<?= $donation['id'] ?>">
                                                                    <input type="hidden" name="status" value="distributed">
                                                                    <button type="submit" name="update_status" class="dropdown-item">Mark Distributed</button>
                                                                </form>
                                                            </li>
                                                            <li><hr class="dropdown-divider"></li>
                                                            <li><a href="donation_details.php?id=<?= $donation['id'] ?>" class="dropdown-item">View Details</a></li>
                                                        </ul>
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
    </div>

    <!-- Add Financial Donation Modal -->
    <div class="modal fade" id="addFinancialModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add Financial Donation</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Donor Name *</label>
                            <input type="text" class="form-control" name="donor_name" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Donor Email *</label>
                            <input type="email" class="form-control" name="donor_email" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Amount ($) *</label>
                            <input type="number" class="form-control" name="amount" step="0.01" min="0.01" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Campaign (Optional)</label>
                            <select class="form-control" name="campaign_id">
                                <option value="">General Donation</option>
                                <?php
                                $campaignStmt = $pdo->query("SELECT id, name FROM campaigns WHERE status = 'active'");
                                $campaigns = $campaignStmt->fetchAll();
                                foreach ($campaigns as $campaign): ?>
                                    <option value="<?= $campaign['id'] ?>"><?= htmlspecialchars($campaign['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description (Optional)</label>
                            <textarea class="form-control" name="description" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_financial_donation" class="btn btn-primary">Add Donation</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>