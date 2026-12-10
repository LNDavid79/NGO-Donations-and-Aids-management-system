<?php
session_start();
require '../includes/config.php';
require '../includes/auth.php';
require '../includes/functions.php';

// Verify admin access
checkAdminAccess();

// Basic time-based reports
try {
    $donationReport = $pdo->query("
        SELECT 
            DATE_FORMAT(created_at, '%Y-%m') as month,
            COUNT(*) as donation_count,
            SUM(amount) as total_amount,
            AVG(amount) as average_donation
        FROM donations 
        WHERE status = 'approved' AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(created_at, '%Y-%m')
        ORDER BY month DESC
    ")->fetchAll();

    $campaignReport = $pdo->query("
        SELECT 
            c.name,
            COUNT(d.id) as donation_count,
            COALESCE(SUM(d.amount), 0) as total_raised,
            (SELECT COUNT(*) FROM aid_requests WHERE campaign_id = c.id) as requests_served
        FROM campaigns c
        LEFT JOIN donations d ON d.campaign_id = c.id AND d.status = 'approved'
        GROUP BY c.id
        ORDER BY total_raised DESC
    ")->fetchAll();

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports | Toumai NGO Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary: #3b5d50;
            --secondary: #f9bf29;
            --light: #f5f5f5;
            --dark: #2f2f2f;
        }
        main{
            margin-left: 130px;
        }
        
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .report-container {
            max-width: 1200px;
            margin: 2rem auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .report-header {
            background: var(--primary);
            color: white;
            padding: 2rem;
            text-align: center;
        }
        
        .report-content {
            padding: 2rem;
        }
        
        .report-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            margin-bottom: 1.5rem;
        }
        
        .report-card .card-header {
            background: white;
            border-bottom: 1px solid #eee;
            font-weight: 600;
            padding: 1rem 1.5rem;
        }
        
        .report-card .card-body {
            padding: 1.5rem;
        }
        
        .table-responsive {
            border-radius: 0.375rem;
            overflow: hidden;
        }
        
        .table th {
            background-color: var(--primary);
            color: white;
        }
        
        .stats-card {
            background: linear-gradient(135deg, var(--primary) 0%, #49519dff 100%);
            color: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .stats-number {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }
        
        .stats-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        #ln{
           
            text-align: right;
        }
        
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    
    <div class="container-fluid">
            <div id="ln">
               <a href="dashboard.php" class="btn btn-outline-secondary m-1 ">
                   <i class="bi bi-arrow-left me-1"></i> Back to Dashboard
                </a>
            </div>
            <main class="col-md-10 px-4 py-4">
                <div class="report-container">
                    <div class="report-header">
                        <h2><i class="fas fa-chart-bar me-2"></i>Reports & Analytics</h2>
                        <p class="mb-0">Comprehensive overview of Toumai NGO operations</p>
                    </div>
                    
                    <div class="report-content">
                        <!-- Quick Stats -->
                        <div class="row mb-4">
                            <div class="col-md-3">
                                <div class="stats-card text-center">
                                    <div class="stats-number"><?= array_sum(array_column($donationReport, 'donation_count')) ?></div>
                                    <div class="stats-label">Total Donations (6 months)</div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stats-card text-center">
                                    <div class="stats-number">$<?= number_format(array_sum(array_column($donationReport, 'total_amount')), 2) ?></div>
                                    <div class="stats-label">Total Amount Raised</div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stats-card text-center">
                                    <div class="stats-number">$<?= number_format(array_sum(array_column($donationReport, 'total_amount')) / max(1, array_sum(array_column($donationReport, 'donation_count'))), 2) ?></div>
                                    <div class="stats-label">Average Donation</div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="stats-card text-center">
                                    <div class="stats-number"><?= count($campaignReport) ?></div>
                                    <div class="stats-label">Active Campaigns</div>
                                </div>
                            </div>
                        </div>

                        <!-- Donation Report -->
                        <div class="report-card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-donate me-2"></i>Donation Report (Last 6 Months)</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-striped table-hover">
                                        <thead>
                                            <tr>
                                                <th>Month</th>
                                                <th>Donation Count</th>
                                                <th>Total Amount</th>
                                                <th>Average Donation</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($donationReport as $report): ?>
                                            <tr>
                                                <td><?= $report['month'] ?></td>
                                                <td><?= $report['donation_count'] ?></td>
                                                <td>$<?= number_format($report['total_amount'], 2) ?></td>
                                                <td>$<?= number_format($report['average_donation'], 2) ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                        <tfoot>
                                            <tr class="table-primary">
                                                <th>Total</th>
                                                <th><?= array_sum(array_column($donationReport, 'donation_count')) ?></th>
                                                <th>$<?= number_format(array_sum(array_column($donationReport, 'total_amount')), 2) ?></th>
                                                <th>$<?= number_format(array_sum(array_column($donationReport, 'total_amount')) / max(1, array_sum(array_column($donationReport, 'donation_count'))), 2) ?></th>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- Campaign Report -->
                        <div class="report-card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-bullhorn me-2"></i>Campaign Performance</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-striped table-hover">
                                        <thead>
                                            <tr>
                                                <th>Campaign</th>
                                                <th>Donations</th>
                                                <th>Total Raised</th>
                                                <th>Requests Served</th>
                                                <th>Avg per Donation</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($campaignReport as $report): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($report['name']) ?></td>
                                                <td><?= $report['donation_count'] ?></td>
                                                <td>$<?= number_format($report['total_raised'], 2) ?></td>
                                                <td><?= $report['requests_served'] ?></td>
                                                <td>$<?= number_format($report['total_raised'] / max(1, $report['donation_count']), 2) ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- Export Buttons -->
                        <div class="row mt-4">
                            <div class="col-12 text-center">
                                <button class="btn btn-primary me-2" onclick="exportToCSV('donation-report')">
                                    <i class="fas fa-download me-2"></i>Export Donation Report
                                </button>
                                <button class="btn btn-success" onclick="exportToCSV('campaign-report')">
                                    <i class="fas fa-download me-2"></i>Export Campaign Report
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    <?php include '../includes/footer.php'; ?>
    <script>
    function exportToCSV(type) {
        // Simple CSV export implementation
        if (type === 'donation-report') {
            let csv = 'Month,Donation Count,Total Amount,Average Donation\n';
            <?php foreach ($donationReport as $report): ?>
            csv += '<?= $report['month'] ?>,<?= $report['donation_count'] ?>,<?= $report['total_amount'] ?>,<?= $report['average_donation'] ?>\n';
            <?php endforeach; ?>
            downloadCSV(csv, 'donation-report-<?= date('Y-m-d') ?>.csv');
        } else if (type === 'campaign-report') {
            let csv = 'Campaign,Donations,Total Raised,Requests Served,Average per Donation\n';
            <?php foreach ($campaignReport as $report): ?>
            csv += '"<?= addslashes($report['name']) ?>",<?= $report['donation_count'] ?>,<?= $report['total_raised'] ?>,<?= $report['requests_served'] ?>,<?= $report['total_raised'] / max(1, $report['donation_count']) ?>\n';
            <?php endforeach; ?>
            downloadCSV(csv, 'campaign-report-<?= date('Y-m-d') ?>.csv');
        }
    }

    function downloadCSV(csv, filename) {
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        const url = URL.createObjectURL(blob);
        
        link.setAttribute('href', url);
        link.setAttribute('download', filename);
        link.style.visibility = 'hidden';
        
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>