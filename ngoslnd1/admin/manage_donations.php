<?php
session_start();
require '../includes/config.php';
require '../includes/auth.php';
require '../includes/functions.php';
require '../includes/email_functions.php';

// Verify admin access
if ($_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Process status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $donationId = intval($_POST['donation_id']);
    $newStatus = $_POST['status'];
    $distributionDate = null;
    $notes = null;
    
    // Validate status
    $validStatuses = ['pending', 'approved', 'rejected', 'distributed'];
    if (!in_array($newStatus, $validStatuses)) {
        $_SESSION['admin_error'] = 'Invalid status selected.';
        header("Location: manage_donations.php");
        exit();
    }
    
    // Get additional data for distributed status
    if ($newStatus === 'distributed') {
        $distributionDate = $_POST['distribution_date'] ?? null;
        $notes = htmlspecialchars($_POST['notes'] ?? '');
        
        if (empty($distributionDate)) {
            $_SESSION['admin_error'] = 'Distribution date is required for distributed status.';
            header("Location: manage_donations.php");
            exit();
        }
    }
    
    try {
        // Begin transaction
        $pdo->beginTransaction();
        
        // Update donation status
        $stmt = $pdo->prepare("UPDATE donations SET status = ? WHERE id = ?");
        $stmt->execute([$newStatus, $donationId]);
        
        // If distributed, update or insert tracking record
        if ($newStatus === 'distributed') {
            // Check if tracking record exists
            $stmt = $pdo->prepare("SELECT id FROM donation_tracking WHERE donation_id = ?");
            $stmt->execute([$donationId]);
            $trackingExists = $stmt->fetch();
            
            if ($trackingExists) {
                $stmt = $pdo->prepare("UPDATE donation_tracking SET distribution_date = ?, notes = ? WHERE donation_id = ?");
                $stmt->execute([$distributionDate, $notes, $donationId]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO donation_tracking (donation_id, distribution_date, notes) VALUES (?, ?, ?)");
                $stmt->execute([$donationId, $distributionDate, $notes]);
            }
        }
        
        // Get donation details for email notification
        $stmt = $pdo->prepare("SELECT d.*, u.name as donor_name, u.email as donor_email, c.name as campaign_name 
                              FROM donations d 
                              JOIN users u ON d.donor_id = u.id 
                              LEFT JOIN campaigns c ON d.campaign_id = c.id 
                              WHERE d.id = ?");
        $stmt->execute([$donationId]);
        $donation = $stmt->fetch();
        
        // Commit transaction
        $pdo->commit();
        
        // Send email notification
        if ($donation) {
            // Status update notification
            send_donation_status_email(
                $donation['donor_email'],
                $donation['donor_name'],
                $donationId,
                $newStatus,
                $donation['amount'],
                $donation['type'],
                $donation['campaign_name']
            );
            
            // Distribution date notification if applicable
            if ($newStatus === 'distributed' && $distributionDate) {
                send_distribution_notification(
                    $donation['donor_email'],
                    $donation['donor_name'],
                    $donationId,
                    $distributionDate,
                    $donation['campaign_name']
                );
            }
        }
        
        $_SESSION['admin_success'] = 'Donation status updated successfully.';
    } catch (PDOException $e) {
        // Rollback transaction on error
        $pdo->rollBack();
        $_SESSION['admin_error'] = 'Error updating donation status: ' . $e->getMessage();
    }
    
    header("Location: manage_donations.php");
    exit();
}

// Get all donations with donor information
try {
    $stmt = $pdo->prepare("SELECT d.*, u.name as donor_name, c.name as campaign_name 
                          FROM donations d 
                          JOIN users u ON d.donor_id = u.id 
                          LEFT JOIN campaigns c ON d.campaign_id = c.id 
                          ORDER BY d.created_at DESC");
    $stmt->execute();
    $donations = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Donations | Toumai NGO Admin</title>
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
                <?php if (isset($_SESSION['admin_success'])): ?>
                    <div class="alert alert-success mb-4">
                        <?= htmlspecialchars($_SESSION['admin_success']) ?>
                        <?php unset($_SESSION['admin_success']); ?>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['admin_error'])): ?>
                    <div class="alert alert-danger mb-4">
                        <?= htmlspecialchars($_SESSION['admin_error']) ?>
                        <?php unset($_SESSION['admin_error']); ?>
                    </div>
                <?php endif; ?>

                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Manage Donations</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Donor</th>
                                        <th>Type</th>
                                        <th>Amount/Quantity</th>
                                        <th>Campaign</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($donations as $donation): 
                                        $statusClass = [
                                            'pending' => 'warning',
                                            'approved' => 'success',
                                            'rejected' => 'danger',
                                            'distributed' => 'info'
                                        ][$donation['status']];
                                    ?>
                                    <tr>
                                        <td><?= $donation['id'] ?></td>
                                        <td><?= htmlspecialchars($donation['donor_name']) ?></td>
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
                                        <td><?= date('M j, Y', strtotime($donation['created_at'])) ?></td>
                                        <td>
                                            <span class="badge bg-<?= $statusClass ?>">
                                                <?= ucfirst($donation['status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#updateModal<?= $donation['id'] ?>">
                                                <i class="bi bi-pencil"></i> Update
                                            </button>
                                        </td>
                                    </tr>
                                    
                                    <!-- Status Update Modal -->
                                    <div class="modal fade" id="updateModal<?= $donation['id'] ?>" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Update Donation Status</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <form method="POST">
                                                    <div class="modal-body">
                                                        <input type="hidden" name="donation_id" value="<?= $donation['id'] ?>">
                                                        
                                                        <div class="mb-3">
                                                            <label for="status<?= $donation['id'] ?>" class="form-label">Status</label>
                                                            <select class="form-select" id="status<?= $donation['id'] ?>" name="status" required>
                                                                <option value="pending" <?= $donation['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                                                <option value="approved" <?= $donation['status'] === 'approved' ? 'selected' : '' ?>>Approved</option>
                                                                <option value="rejected" <?= $donation['status'] === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                                                                <option value="distributed" <?= $donation['status'] === 'distributed' ? 'selected' : '' ?>>Distributed</option>
                                                            </select>
                                                        </div>
                                                        
                                                        <div id="distributionFields<?= $donation['id'] ?>" style="display: <?= $donation['status'] === 'distributed' ? 'block' : 'none' ?>">
                                                            <div class="mb-3">
                                                                <label for="distribution_date<?= $donation['id'] ?>" class="form-label">Distribution Date</label>
                                                                <input type="date" class="form-control" id="distribution_date<?= $donation['id'] ?>" name="distribution_date">
                                                            </div>
                                                            <div class="mb-3">
                                                                <label for="notes<?= $donation['id'] ?>" class="form-label">Notes</label>
                                                                <textarea class="form-control" id="notes<?= $donation['id'] ?>" name="notes" rows="3"></textarea>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <script>
                                    document.getElementById('status<?= $donation['id'] ?>').addEventListener('change', function() {
                                        const isDistributed = this.value === 'distributed';
                                        document.getElementById('distributionFields<?= $donation['id'] ?>').style.display = isDistributed ? 'block' : 'none';
                                    });
                                    </script>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>