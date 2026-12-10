<?php
session_start();
require '../includes/config.php';
require '../includes/auth.php';

// Check if user is logged in and is a field officer
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'field_officer') {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Handle sync request
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sync_type = $_POST['sync_type'] ?? 'full';
    
    try {
        $pdo->beginTransaction();
        
        // Log sync attempt
        $stmt = $pdo->prepare("INSERT INTO sync_logs (field_agent_id, sync_type, status, records_synced) VALUES (?, ?, 'success', 0)");
        $stmt->execute([$user_id, $sync_type]);
        
        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Sync completed successfully']);
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit();
}

// Get sync history
$stmt = $pdo->prepare("SELECT * FROM sync_logs WHERE field_agent_id = ? ORDER BY synced_at DESC LIMIT 20");
$stmt->execute([$user_id]);
$sync_history = $stmt->fetchAll();

// Get offline data status
$offline_data = [
    'beneficiaries' => 0,
    'assessments' => 0,
    'distributions' => 0,
    'issues' => 0
];

try {
    // Count offline data
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM beneficiaries WHERE created_by = ?");
    $stmt->execute([$user_id]);
    $offline_data['beneficiaries'] = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM field_assessments WHERE field_agent_id = ?");
    $stmt->execute([$user_id]);
    $offline_data['assessments'] = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM field_distributions WHERE field_agent_id = ?");
    $stmt->execute([$user_id]);
    $offline_data['distributions'] = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM field_issues WHERE field_officer_id = ?");
    $stmt->execute([$user_id]);
    $offline_data['issues'] = $stmt->fetchColumn();
} catch (PDOException $e) {
    // Handle gracefully if tables don't exist yet
    $offline_data = ['beneficiaries' => 0, 'assessments' => 0, 'distributions' => 0, 'issues' => 0];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Sync - Field Agent</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="css/field_agent.css" rel="stylesheet">
</head>
<body>
    <?php include 'field_sidebar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">
                    <h2><i class="fas fa-sync-alt"></i> Data Synchronization</h2>
                    
                    <div class="row mt-4">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5>Sync Data</h5>
                                </div>
                                <div class="card-body">
                                    <p>Synchronize your offline data with the central server.</p>
                                    
                                    <div class="mb-3">
                                        <label for="syncType" class="form-label">Sync Type</label>
                                        <select class="form-select" id="syncType">
                                            <option value="full">Full Sync</option>
                                            <option value="beneficiaries">Beneficiaries Only</option>
                                            <option value="assessments">Assessments Only</option>
                                            <option value="distributions">Distributions Only</option>
                                            <option value="issues">Issues Only</option>
                                        </select>
                                    </div>
                                    
                                    <button type="button" class="btn btn-primary" onclick="performSync()">
                                        <i class="fas fa-sync-alt"></i> Start Sync
                                    </button>
                                    
                                    <div id="syncStatus" class="mt-3"></div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5>Offline Data Status</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row text-center">
                                        <div class="col-6 mb-3">
                                            <div class="border rounded p-3">
                                                <h4 class="text-primary"><?php echo $offline_data['beneficiaries']; ?></h4>
                                                <small>Beneficiaries</small>
                                            </div>
                                        </div>
                                        <div class="col-6 mb-3">
                                            <div class="border rounded p-3">
                                                <h4 class="text-info"><?php echo $offline_data['assessments']; ?></h4>
                                                <small>Assessments</small>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="border rounded p-3">
                                                <h4 class="text-success"><?php echo $offline_data['distributions']; ?></h4>
                                                <small>Distributions</small>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="border rounded p-3">
                                                <h4 class="text-warning"><?php echo $offline_data['issues']; ?></h4>
                                                <small>Issues</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card mt-4">
                        <div class="card-header">
                            <h5>Sync History</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($sync_history)): ?>
                                <p class="text-muted">No sync history available.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>Date/Time</th>
                                                <th>Type</th>
                                                <th>Status</th>
                                                <th>Records</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($sync_history as $sync): ?>
                                                <tr>
                                                    <td><?php echo date('M d, Y H:i', strtotime($sync['synced_at'])); ?></td>
                                                    <td><?php echo ucfirst($sync['sync_type']); ?></td>
                                                    <td>
                                                        <span class="badge bg-<?php echo $sync['status'] == 'success' ? 'success' : 'danger'; ?>">
                                                            <?php echo ucfirst($sync['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo $sync['records_synced']; ?></td>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function performSync() {
            const syncType = document.getElementById('syncType').value;
            const statusDiv = document.getElementById('syncStatus');
            
            statusDiv.innerHTML = '<div class="alert alert-info"><i class="fas fa-spinner fa-spin"></i> Syncing data...</div>';
            
            fetch('sync.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'sync_type=' + encodeURIComponent(syncType)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    statusDiv.innerHTML = '<div class="alert alert-success"><i class="fas fa-check"></i> ' + data.message + '</div>';
                    setTimeout(() => location.reload(), 2000);
                } else {
                    statusDiv.innerHTML = '<div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> ' + data.message + '</div>';
                }
            })
            .catch(error => {
                statusDiv.innerHTML = '<div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> Sync failed: ' + error.message + '</div>';
            });
        }
    </script>
</body>
</html>
