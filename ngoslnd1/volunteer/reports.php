<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/auth.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'volunteer') {
    header('Location: ../login.php');
    exit();
}

$volunteer_id = $_SESSION['user_id'];
$volunteer_name = $_SESSION['name'];

// Get report data
try {
    // Monthly hours breakdown
    $stmt = $pdo->prepare("
        SELECT 
            YEAR(assignment_date) as year,
            MONTH(assignment_date) as month,
            SUM(hours_worked) as total_hours,
            COUNT(*) as assignments_completed
        FROM volunteer_assignments 
        WHERE volunteer_id = ? 
        AND status = 'completed'
        AND assignment_date IS NOT NULL
        GROUP BY YEAR(assignment_date), MONTH(assignment_date)
        ORDER BY year DESC, month DESC
        LIMIT 12
    ");
    $stmt->execute([$volunteer_id]);
    $monthly_data = $stmt->fetchAll();

    // Assignment type breakdown
    $stmt = $pdo->prepare("
        SELECT 
            CASE 
                WHEN title LIKE '%distribution%' OR description LIKE '%distribution%' THEN 'Distributions'
                WHEN title LIKE '%visit%' OR description LIKE '%assessment%' OR description LIKE '%beneficiary%' THEN 'Field Visits'
                WHEN title LIKE '%training%' OR description LIKE '%training%' THEN 'Training'
                ELSE 'Other Activities'
            END as activity_type,
            COUNT(*) as count,
            SUM(hours_worked) as total_hours
        FROM volunteer_assignments 
        WHERE volunteer_id = ? 
        AND status = 'completed'
        GROUP BY activity_type
        ORDER BY total_hours DESC
    ");
    $stmt->execute([$volunteer_id]);
    $activity_breakdown = $stmt->fetchAll();

    // Overall statistics
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_assignments,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_assignments,
            SUM(hours_worked) as total_hours,
            AVG(hours_worked) as avg_hours_per_assignment,
            MIN(assignment_date) as first_assignment,
            MAX(assignment_date) as last_assignment
        FROM volunteer_assignments 
        WHERE volunteer_id = ?
    ");
    $stmt->execute([$volunteer_id]);
    $overall_stats = $stmt->fetch();

    // Recent activity
    $stmt = $pdo->prepare("
        SELECT title, status, assignment_date, hours_worked
        FROM volunteer_assignments 
        WHERE volunteer_id = ?
        ORDER BY updated_at DESC
        LIMIT 10
    ");
    $stmt->execute([$volunteer_id]);
    $recent_activity = $stmt->fetchAll();

} catch (Exception $e) {
    error_log("Reports error: " . $e->getMessage());
    $monthly_data = $activity_breakdown = $recent_activity = [];
    $overall_stats = ['total_assignments' => 0, 'completed_assignments' => 0, 'total_hours' => 0, 'avg_hours_per_assignment' => 0];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Volunteer Reports | TOUMAI NGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1><i class="bi bi-bar-chart"></i> Volunteer Reports & Analytics</h1>
                    <a href="dashboard.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> Back to Dashboard
                    </a>
                </div>

                <!-- Overall Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-white bg-primary">
                            <div class="card-body text-center">
                                <h3><?= $overall_stats['total_assignments'] ?></h3>
                                <p class="mb-0">Total Assignments</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-success">
                            <div class="card-body text-center">
                                <h3><?= $overall_stats['completed_assignments'] ?></h3>
                                <p class="mb-0">Completed</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-info">
                            <div class="card-body text-center">
                                <h3><?= number_format($overall_stats['total_hours'], 1) ?></h3>
                                <p class="mb-0">Total Hours</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-warning">
                            <div class="card-body text-center">
                                <h3><?= number_format($overall_stats['avg_hours_per_assignment'], 1) ?></h3>
                                <p class="mb-0">Avg Hours/Assignment</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Left Column -->
                    <div class="col-lg-8">
                        <!-- Monthly Hours Chart -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="bi bi-graph-up"></i> Monthly Hours Breakdown</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="monthlyHoursChart" height="150"></canvas>
                            </div>
                        </div>

                        <!-- Activity Breakdown -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="bi bi-pie-chart"></i> Activity Breakdown</h5>
                            </div>
                            <div class="card-body">
                                <canvas id="activityChart" height="200"></canvas>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column -->
                    <div class="col-lg-4">
                        <!-- Activity Breakdown Table -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="bi bi-list-check"></i> Activity Summary</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Activity Type</th>
                                                <th>Count</th>
                                                <th>Hours</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($activity_breakdown as $activity): ?>
                                                <tr>
                                                    <td><?= htmlspecialchars($activity['activity_type']) ?></td>
                                                    <td><?= $activity['count'] ?></td>
                                                    <td><?= number_format($activity['total_hours'], 1) ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- Recent Activity -->
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="bi bi-clock-history"></i> Recent Activity</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($recent_activity)): ?>
                                    <p class="text-muted text-center">No recent activity.</p>
                                <?php else: ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($recent_activity as $activity): ?>
                                            <div class="list-group-item px-0">
                                                <div class="d-flex w-100 justify-content-between">
                                                    <h6 class="mb-1"><?= htmlspecialchars($activity['title']) ?></h6>
                                                    <small class="text-muted">
                                                        <?= $activity['assignment_date'] ? date('M j', strtotime($activity['assignment_date'])) : 'N/A' ?>
                                                    </small>
                                                </div>
                                                <p class="mb-1 small">
                                                    <span class="badge bg-<?= $activity['status'] === 'completed' ? 'success' : 'warning' ?>">
                                                        <?= ucfirst($activity['status']) ?>
                                                    </span>
                                                    <?php if ($activity['hours_worked'] > 0): ?>
                                                        <span class="text-muted">• <?= $activity['hours_worked'] ?> hours</span>
                                                    <?php endif; ?>
                                                </p>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Export Options -->
                      
                        <div class="card mt-4">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="bi bi-download"></i> Export Reports</h5>
                            </div>
                            <div class="card-body">
                                <div class="d-grid gap-2">
                                    <button class="btn btn-outline-primary" onclick="exportAsPDF()">
                                        <i class="bi bi-file-earmark-pdf"></i> Export as PDF
                                    </button>
                                    <button class="btn btn-outline-success" onclick="exportAsExcel()">
                                        <i class="bi bi-file-earmark-excel"></i> Export as Excel
                                    </button>
                                    <button class="btn btn-outline-secondary" onclick="printReport()">
                                        <i class="bi bi-printer"></i> Print Report
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Monthly Hours Chart
        const monthlyCtx = document.getElementById('monthlyHoursChart').getContext('2d');
        new Chart(monthlyCtx, {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_map(function($item) {
                    return date('M Y', mktime(0, 0, 0, $item['month'], 1, $item['year']));
                }, $monthly_data)) ?>,
                datasets: [{
                    label: 'Hours Worked',
                    data: <?= json_encode(array_column($monthly_data, 'total_hours')) ?>,
                    backgroundColor: 'rgba(54, 162, 235, 0.8)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Hours'
                        }
                    }
                }
            }
        });

        // Activity Breakdown Chart
        const activityCtx = document.getElementById('activityChart').getContext('2d');
        new Chart(activityCtx, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode(array_column($activity_breakdown, 'activity_type')) ?>,
                datasets: [{
                    data: <?= json_encode(array_column($activity_breakdown, 'total_hours')) ?>,
                    backgroundColor: [
                        '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40'
                    ]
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
    </script>
    <script>
    // Export and Print Functions
    function exportAsPDF() {
        // For now, this will print the page which can be saved as PDF
        // In a real implementation, you might want to use a library like jsPDF
        window.print();
    }

    function exportAsExcel() {
        // Create a simple CSV export of the report data
        const csvContent = generateExcelContent();
        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        const url = URL.createObjectURL(blob);
        
        link.setAttribute('href', url);
        link.setAttribute('download', 'volunteer_report_' + new Date().toISOString().split('T')[0] + '.csv');
        link.style.visibility = 'hidden';
        
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }

    function generateExcelContent() {
        // Create CSV content with report data
        let csv = 'Volunteer Report,' + new Date().toLocaleDateString() + '\n\n';
        csv += 'Overall Statistics\n';
        csv += 'Total Assignments,' + <?= $overall_stats['total_assignments'] ?> + '\n';
        csv += 'Completed Assignments,' + <?= $overall_stats['completed_assignments'] ?> + '\n';
        csv += 'Total Hours,' + <?= number_format($overall_stats['total_hours'], 1) ?> + '\n';
        csv += 'Average Hours per Assignment,' + <?= number_format($overall_stats['avg_hours_per_assignment'], 1) ?> + '\n\n';
        
        csv += 'Monthly Breakdown\n';
        csv += 'Month,Total Hours,Assignments Completed\n';
        <?php foreach ($monthly_data as $month): ?>
        csv += '<?= date('M Y', mktime(0, 0, 0, $month['month'], 1, $month['year'])) ?>,<?= $month['total_hours'] ?>,<?= $month['assignments_completed'] ?>\n';
        <?php endforeach; ?>
        
        csv += '\nActivity Breakdown\n';
        csv += 'Activity Type,Count,Total Hours\n';
        <?php foreach ($activity_breakdown as $activity): ?>
        csv += '<?= $activity['activity_type'] ?>,<?= $activity['count'] ?>,<?= $activity['total_hours'] ?>\n';
        <?php endforeach; ?>
        
        return csv;
    }

    function printReport() {
        window.print();
    }
</script>
    

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>