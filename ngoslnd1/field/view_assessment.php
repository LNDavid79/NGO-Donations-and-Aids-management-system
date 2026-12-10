<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Check if user is a field agent
if (!isset($_SESSION['user_id']) && !isset($_SESSION['agent_id'])) {
    header('Location: ../login.php');
    exit();
}

$agent_id = $_SESSION['user_id'] ?? $_SESSION['agent_id'];
$assessment_id = $_GET['id'] ?? null;

if (!$assessment_id) {
    header('Location: needs-assessment.php');
    exit();
}

// Fetch assessment details
try {
    $stmt = $pdo->prepare("
        SELECT na.*, b.name as beneficiary_name, b.phone, b.address 
        FROM needs_assessments na 
        LEFT JOIN beneficiaries b ON na.beneficiary_id = b.id 
        WHERE na.id = ? AND na.field_agent_id = ?
    ");
    $stmt->execute([$assessment_id, $agent_id]);
    $assessment = $stmt->fetch();
    
    if (!$assessment) {
        header('Location: needs-assessment.php?error=Assessment not found');
        exit();
    }
} catch (Exception $e) {
    header('Location: needs-assessment.php?error=' . urlencode($e->getMessage()));
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Assessment - Field Agent</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="css/field_agent.css" rel="stylesheet">
</head>
<body>
    <?php include 'field_sidebar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="bi bi-clipboard-data"></i> Assessment Details</h2>
                <a href="needs-assessment.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Back to Assessments
                </a>
            </div>
            
            <div class="row">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Assessment Information</h5>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <strong>Assessment ID:</strong> <?php echo htmlspecialchars($assessment['id']); ?>
                                </div>
                                <div class="col-md-6">
                                    <strong>Date:</strong> <?php echo date('M j, Y g:i A', strtotime($assessment['created_at'])); ?>
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <strong>Beneficiary:</strong> <?php echo htmlspecialchars($assessment['beneficiary_name'] ?? 'N/A'); ?>
                                </div>
                                <div class="col-md-6">
                                    <strong>Priority:</strong> 
                                    <span class="badge bg-<?php echo $assessment['priority'] == 'high' ? 'danger' : ($assessment['priority'] == 'medium' ? 'warning' : 'success'); ?>">
                                        <?php echo ucfirst($assessment['priority']); ?>
                                    </span>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <strong>Assessment Type:</strong> <?php echo htmlspecialchars($assessment['assessment_type']); ?>
                            </div>
                            
                            <div class="mb-3">
                                <strong>Needs Identified:</strong>
                                <div class="mt-2">
                                    <?php 
                                    $needs = json_decode($assessment['needs_identified'], true);
                                    if ($needs && is_array($needs)) {
                                        foreach ($needs as $need) {
                                            echo '<span class="badge bg-info me-1">' . htmlspecialchars($need) . '</span>';
                                        }
                                    } else {
                                        echo '<span class="text-muted">No specific needs recorded</span>';
                                    }
                                    ?>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <strong>Findings:</strong>
                                <div class="mt-2 p-3 bg-light rounded">
                                    <?php echo nl2br(htmlspecialchars($assessment['findings'])); ?>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <strong>Recommendations:</strong>
                                <div class="mt-2 p-3 bg-light rounded">
                                    <?php echo nl2br(htmlspecialchars($assessment['recommendations'])); ?>
                                </div>
                            </div>
                            
                            <?php if ($assessment['gps_location']): ?>
                            <div class="mb-3">
                                <strong>GPS Location:</strong> <?php echo htmlspecialchars($assessment['gps_location']); ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0">Beneficiary Details</h5>
                        </div>
                        <div class="card-body">
                            <?php if ($assessment['beneficiary_name']): ?>
                                <p><strong>Name:</strong> <?php echo htmlspecialchars($assessment['beneficiary_name']); ?></p>
                                <p><strong>Phone:</strong> <?php echo htmlspecialchars($assessment['phone'] ?? 'N/A'); ?></p>
                                <p><strong>Address:</strong> <?php echo htmlspecialchars($assessment['address'] ?? 'N/A'); ?></p>
                            <?php else: ?>
                                <p class="text-muted">No beneficiary linked to this assessment</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="card mt-3">
                        <div class="card-header">
                            <h5 class="mb-0">Evidence Photos</h5>
                        </div>
                        <div class="card-body">
                            <?php 
                            $evidence_files = json_decode($assessment['evidence_files'], true);
                            if ($evidence_files && is_array($evidence_files) && !empty($evidence_files)): 
                            ?>
                                <?php foreach ($evidence_files as $file): ?>
                                    <img src="<?php echo htmlspecialchars($file); ?>" class="img-fluid mb-2 rounded" alt="Evidence">
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-muted">No evidence photos available</p>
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