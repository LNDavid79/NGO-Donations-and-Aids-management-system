<?php
session_start();
require '../includes/config.php';
require '../includes/auth.php';
require '../includes/functions.php';

// Verify donor access
if ($_SESSION['role'] !== 'donor') {
    header("Location: ../login.php");
    exit();
}

// Process form submissions BEFORE any HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_donation'])) {
    // Process donation form submission
    $donorId = $_SESSION['user_id'];
    $donationType = $_POST['donation_type'] ?? '';
    $amount = $_POST['amount'] ?? 0;
    $description = $_POST['description'] ?? '';
    $campaignId = !empty($_POST['campaign_id']) ? $_POST['campaign_id'] : null;
    $isAnonymous = isset($_POST['is_anonymous']) ? 1 : 0;
    $isRecurring = isset($_POST['is_recurring']) ? 1 : 0;
    $recurrenceInterval = $isRecurring ? ($_POST['recurrence_interval'] ?? null) : null;

    // Validate inputs
    $errors = [];
    
    if (empty($donationType)) {
        $errors[] = "Please select a donation type.";
    }
    
    if ($donationType === 'money' && empty($amount)) {
        $errors[] = "Please enter an amount for monetary donation.";
    }
    
    if ($donationType !== 'money' && empty($description)) {
        $errors[] = "Please describe the items you're donating.";
    }

    if (empty($errors)) {
        try {
            global $pdo;
            
            $stmt = $pdo->prepare("
                INSERT INTO donations 
                (donor_id, type, amount, description, campaign_id, is_anonymous, 
                 is_recurring, recurrence_interval, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')
            ");
            
            $success = $stmt->execute([
                $donorId,
                $donationType,
                $donationType === 'money' ? $amount : 0,
                $description,
                $campaignId,
                $isAnonymous,
                $isRecurring,
                $recurrenceInterval
            ]);
            
            if ($success) {
                $_SESSION['donation_success'] = "Thank you! Your donation has been submitted successfully and is pending approval.";
                
                // Send notification to admin
                sendNotification(
                    'New Donation Submission',
                    "A new donation has been submitted by donor ID: $donorId",
                    'info',
                    $donorId,
                    null,
                    'admin'
                );
                
                // Redirect to avoid form resubmission
                header("Location: dashboard.php");
                exit();
            } else {
                $_SESSION['donation_errors'] = ["Failed to process your donation. Please try again."];
            }
            
        } catch (PDOException $e) {
            error_log("Donation submission error: " . $e->getMessage());
            $_SESSION['donation_errors'] = ["An error occurred while processing your donation. Please try again."];
        }
    } else {
        $_SESSION['donation_errors'] = $errors;
    }
    
    // Store form data in session to repopulate form after redirect
    $_SESSION['form_data'] = $_POST;
    
    // Redirect to avoid form resubmission
    header("Location: dashboard.php");
    exit();
}

// Get donor data
$donorId = $_SESSION['user_id'];
$donations = getDonorDonations($donorId);
$campaigns = getActiveCampaigns();
$totalDonated = getTotalDonated($donorId);
$messages = getDonorMessages($donorId);

// Calculate additional statistics
$donationCount = count($donations);
$pendingDonations = 0;
$approvedDonations = 0;
$rejectedDonations = 0;
$distributedDonations = 0;

foreach ($donations as $donation) {
    switch ($donation['status']) {
        case 'pending': $pendingDonations++; break;
        case 'approved': $approvedDonations++; break;
        case 'rejected': $rejectedDonations++; break;
        case 'distributed': $distributedDonations++; break;
    }
}

// Initialize donation timeline data
$donationTimeline = [];
foreach ($donations as $donation) {
    $month = date('M Y', strtotime($donation['created_at']));
    if (!isset($donationTimeline[$month])) {
        $donationTimeline[$month] = 0;
    }
    $donationTimeline[$month] += $donation['amount'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Donor Dashboard | Toumai NGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/donor-dashboard.css" rel="stylesheet">
    <style>
        .impact-card {
            padding: 20px;
            border-radius: 8px;
            background: white;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            height: 100%;
        }
        .impact-icon {
            width: 60px;
            height: 60px;
            margin: 0 auto 15px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 24px;
        }
        .donation-status-card {
            border-left: 4px solid;
            padding: 15px;
            margin-bottom: 15px;
            background: #f8f9fa;
            border-radius: 4px;
        }
       
        .status-pending { border-left-color: #ffc107; }
        .status-approved { border-left-color: #28a745; }
        .status-rejected { border-left-color: #dc3545; }
        .status-distributed { border-left-color: #17a2b8; }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    
    <div class="container-fluid py-4">
        <div class="row">
            <!-- Sidebar -->
            <div class="ln col-lg-3 mb-4">
                <?php include 'donor_sidebar.php'; ?>
            </div>

            <!-- Main Content -->
            <div class="ln col-lg-9 ">
                <!-- Welcome Alert -->
                <?php if (isset($_SESSION['donation_success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show mb-4">
                        <i class="bi bi-check-circle-fill me-2"></i>
                        <?= htmlspecialchars($_SESSION['donation_success']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['donation_success']); ?>
                <?php endif; ?>
                <?php
                // Display errors from donation form submission
                if (isset($_SESSION['donation_errors']) && is_array($_SESSION['donation_errors'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show mb-4">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>
                        <ul class="mb-0">
                            <?php foreach ($_SESSION['donation_errors'] as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['donation_errors']);
                endif;
                ?>
                <!-- Impact Summary Cards -->
                <div class="row text-center mb-4">
                    <div class="col-md-3">
                        <div class="impact-card">
                            <div class="impact-icon bg-primary">
                                <i class="bi bi-currency-dollar"></i>
                            </div>
                            <h3>$<?= number_format($totalDonated, 2) ?></h3>
                            <p>Total Contributed</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="impact-card">
                            <div class="impact-icon bg-success">
                                <i class="bi bi-people-fill"></i>
                            </div>
                            <h3><?= calculateLivesImpacted($totalDonated) ?></h3>
                            <p>Lives Impacted</p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="impact-card">
                            <div class="impact-icon bg-warning">
                                <i class="bi bi-heart-fill"></i>
                            </div>
                            <h3><?= $donationCount ?></h3>
                            <p>Donations Made</p>
                        </div>
                    </div>
                    
                </div>

                <!-- Donation Status Overview -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Your Donation Status</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="donation-status-card status-pending">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-0">Pending</h6>
                                            <p class="text-muted mb-0">Awaiting approval</p>
                                        </div>
                                        <span class="badge bg-warning rounded-pill"><?= $pendingDonations ?></span>
                                    </div>
                                </div>
                                <div class="donation-status-card status-approved">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-0">Approved</h6>
                                            <p class="text-muted mb-0">Ready for distribution</p>
                                        </div>
                                        <span class="badge bg-success rounded-pill"><?= $approvedDonations ?></span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="donation-status-card status-distributed">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-0">Distributed</h6>
                                            <p class="text-muted mb-0">Reached beneficiaries</p>
                                        </div>
                                        <span class="badge bg-info rounded-pill"><?= $distributedDonations ?></span>
                                    </div>
                                </div>
                                <div class="donation-status-card status-rejected">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-0">Rejected</h6>
                                            <p class="text-muted mb-0">Not accepted</p>
                                        </div>
                                        <span class="badge bg-danger rounded-pill"><?= $rejectedDonations ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Donation Timeline Chart -->
                <div class="card mb-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">Your Donation Timeline</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="donationTimelineChart" height="150"></canvas>
                    </div>
                </div>

                <!-- Recent Donations -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Recent Donations</h5>
                        <a href="my_donations.php" class="btn btn-sm btn-light">View All</a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($donations)): ?>
                            <p class="text-center">You haven't made any donations yet.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Type</th>
                                            <th>Details</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $recentDonations = array_slice($donations, 0, 3); // Show only 3 most recent
                                        foreach ($recentDonations as $donation): 
                                            $statusClass = [
                                                'pending' => 'warning',
                                                'approved' => 'success',
                                                'rejected' => 'danger',
                                                'distributed' => 'info'
                                            ][$donation['status']];
                                        ?>
                                        <tr>
                                            <td><?= date('M j, Y', strtotime($donation['created_at'])) ?></td>
                                            <td><?= ucfirst($donation['type']) ?></td>
                                            <td>
                                                <?php if ($donation['type'] === 'money'): ?>
                                                    <strong>$<?= number_format($donation['amount'], 2) ?></strong>
                                                <?php else: ?>
                                                    <?= htmlspecialchars($donation['description']) ?>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?= $statusClass ?>">
                                                    <?= ucfirst($donation['status']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="donation-details.php?id=<?= $donation['id'] ?>" class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-eye"></i> View
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Donation Form -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Make a New Donation</h5>
                    </div>
                    <div class="card-body">
                        <?php 
                        if (file_exists('donation-form.php')) {
                            include 'donation-form.php';
                        } else {
                            echo '<div class="alert alert-warning">Donation form not available at this time.</div>';
                        }
                        ?>
                    </div>
                </div>

                <!-- Impact Visualization -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">Your Impact Visualization</h5>
                    </div>
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-md-6">
                                <canvas id="impactChart" height="200"></canvas>
                            </div>
                            <div class="col-md-6">
                                <h5>Your Contribution Makes a Difference</h5>
                                <p>Your donations have helped:</p>
                                <ul class="list-group list-group-flush">
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        Provide meals
                                        <span class="badge bg-primary rounded-pill"><?= floor($totalDonated / 10) ?></span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        Supply medicine
                                        <span class="badge bg-primary rounded-pill"><?= floor($totalDonated / 25) ?></span>
                                    </li>
                                    <li class="list-group-item d-flex justify-content-between align-items-center">
                                        Provide shelter
                                        <span class="badge bg-primary rounded-pill"><?= floor($totalDonated / 100) ?></span>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Badges and Achievements -->
                
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
    // Chart.js Implementation
    document.addEventListener('DOMContentLoaded', function() {
        // Donation Timeline Chart
        const timelineCtx = document.getElementById('donationTimelineChart').getContext('2d');
        if (timelineCtx) {
            new Chart(timelineCtx, {
                type: 'line',
                data: {
                    labels: <?= json_encode(array_keys($donationTimeline)) ?>,
                    datasets: [{
                        label: 'Your Donations ($)',
                        data: <?= json_encode(array_values($donationTimeline)) ?>,
                        backgroundColor: 'rgba(13, 110, 253, 0.2)',
                        borderColor: 'rgba(13, 110, 253, 1)',
                        tension: 0.3
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return '$' + context.parsed.y.toFixed(2);
                                }
                            }
                        }
                    }
                }
            });
        }
        
        // Impact Chart
        const impactCtx = document.getElementById('impactChart').getContext('2d');
        if (impactCtx) {
            new Chart(impactCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Meals', 'Medicine', 'Shelter', 'Education'],
                    datasets: [{
                        data: [
                            <?= floor($totalDonated / 10) ?>,
                            <?= floor($totalDonated / 25) ?>,
                            <?= floor($totalDonated / 100) ?>,
                            <?= floor($totalDonated / 50) ?>
                        ],
                        backgroundColor: [
                            'rgba(255, 99, 132, 0.7)',
                            'rgba(54, 162, 235, 0.7)',
                            'rgba(255, 206, 86, 0.7)',
                            'rgba(75, 192, 192, 0.7)'
                        ],
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
        }
    });
    
    // Ensure form fields initialize correctly
    document.addEventListener('DOMContentLoaded', function() {
        const typeSelect = document.getElementById('donation_type');
        if (typeSelect) {
            typeSelect.dispatchEvent(new Event('change'));
        }
    });
    </script>
</body>
</html>