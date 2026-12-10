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
$assessment_id = $_GET['id'] ?? null;

if (!$assessment_id) {
    header('Location: needs-assessment.php');
    exit();
}

// Get assessment details - Fixed SQL query to use correct column names
try {
    $stmt = $pdo->prepare("
        SELECT fa.*, b.name as beneficiary_name, b.phone, b.address, b.gps_location as beneficiary_gps,
               u.name as agent_name
        FROM field_assessments fa
        LEFT JOIN beneficiaries b ON fa.beneficiary_id = b.id
        LEFT JOIN users u ON fa.field_agent_id = u.id
        WHERE fa.id = ? AND fa.field_agent_id = ?
    ");
    $stmt->execute([$assessment_id, $user_id]);
    $assessment = $stmt->fetch();

    if (!$assessment) {
        header('Location: needs-assessment.php?error=Assessment not found');
        exit();
    }
} catch (PDOException $e) {
    $error = "Error loading assessment: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Assessment - Field Agent</title>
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
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h2><i class="fas fa-clipboard-list"></i> Assessment Details</h2>
                        <a href="needs-assessment.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Back to Assessments
                        </a>
                    </div>

                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php else: ?>
                        <div class="row">
                            <div class="col-md-8">
                                <div class="card">
                                    <div class="card-header">
                                        <h5>Assessment Information</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <p><strong>Assessment ID:</strong> #<?php echo $assessment['id']; ?></p>
                                                <p><strong>Type:</strong> <?php echo ucfirst($assessment['assessment_type']); ?></p>
                                                <p><strong>Date:</strong> <?php echo date('M d, Y', strtotime($assessment['assessment_date'])); ?></p>
                                                <p><strong>Status:</strong> 
                                                    <span class="badge bg-<?php 
                                                        echo $assessment['status'] == 'approved' ? 'success' : 
                                                            ($assessment['status'] == 'rejected' ? 'danger' : 
                                                            ($assessment['status'] == 'submitted' ? 'warning' : 'secondary')); 
                                                    ?>">
                                                        <?php echo ucfirst($assessment['status']); ?>
                                                    </span>
                                                </p>
                                            </div>
                                            <div class="col-md-6">
                                                <p><strong>Urgency:</strong> 
                                                    <span class="badge bg-<?php 
                                                        echo $assessment['urgency_level'] == 'critical' ? 'danger' : 
                                                            ($assessment['urgency_level'] == 'high' ? 'warning' : 
                                                            ($assessment['urgency_level'] == 'medium' ? 'info' : 'secondary')); 
                                                    ?>">
                                                        <?php echo ucfirst($assessment['urgency_level']); ?>
                                                    </span>
                                                </p>
                                                <p><strong>Household Size:</strong> <?php echo $assessment['household_size']; ?></p>
                                                <p><strong>Agent:</strong> <?php echo htmlspecialchars($assessment['agent_name']); ?></p>
                                                <p><strong>Location:</strong> <?php echo htmlspecialchars($assessment['gps_location'] ?? 'Not specified'); ?></p>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="card mt-3">
                                    <div class="card-header">
                                        <h5>Identified Needs</h5>
                                    </div>
                                    <div class="card-body">
                                        <?php 
                                        $needs = json_decode($assessment['identified_needs'], true);
                                        if ($needs && is_array($needs)): 
                                        ?>
                                            <ul class="list-group list-group-flush">
                                                <?php foreach ($needs as $need): ?>
                                                    <li class="list-group-item"><?php echo htmlspecialchars($need); ?></li>
                                                <?php endforeach; ?>
                                            </ul>
                                        <?php else: ?>
                                            <p class="text-muted">No specific needs identified.</p>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <?php if ($assessment['vulnerability_factors']): ?>
                                <div class="card mt-3">
                                    <div class="card-header">
                                        <h5>Vulnerability Factors</h5>
                                    </div>
                                    <div class="card-body">
                                        <p><?php echo nl2br(htmlspecialchars($assessment['vulnerability_factors'])); ?></p>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <?php if ($assessment['recommendations']): ?>
                                <div class="card mt-3">
                                    <div class="card-header">
                                        <h5>Recommendations</h5>
                                    </div>
                                    <div class="card-body">
                                        <p><?php echo nl2br(htmlspecialchars($assessment['recommendations'])); ?></p>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>

                            <div class="col-md-4">
                                <div class="card">
                                    <div class="card-header">
                                        <h5>Beneficiary Information</h5>
                                    </div>
                                    <div class="card-body">
                                        <p><strong>Name:</strong> <?php echo htmlspecialchars($assessment['beneficiary_name'] ?? 'Not linked'); ?></p>
                                        <p><strong>Phone:</strong> <?php echo htmlspecialchars($assessment['phone'] ?? 'Not provided'); ?></p>
                                        <p><strong>Address:</strong> <?php echo htmlspecialchars($assessment['address'] ?? 'Not provided'); ?></p>
                                        <?php if ($assessment['beneficiary_gps']): ?>
                                            <p><strong>GPS:</strong> <?php echo htmlspecialchars($assessment['beneficiary_gps']); ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <?php if ($assessment['evidence_photos']): ?>
                                <div class="card mt-3">
                                    <div class="card-header">
                                        <h5>Evidence Photos</h5>
                                    </div>
                                    <div class="card-body">
                                        <?php 
                                        $photos = json_decode($assessment['evidence_photos'], true);
                                        if ($photos && is_array($photos)): 
                                        ?>
                                            <div class="row">
                                                <?php foreach ($photos as $photo): ?>
                                                    <div class="col-6 mb-2">
                                                        <img src="../uploads/assessments/<?php echo htmlspecialchars($photo); ?>" 
                                                             class="img-fluid rounded" alt="Evidence photo">
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <?php if ($assessment['admin_notes']): ?>
                                <div class="card mt-3">
                                    <div class="card-header">
                                        <h5>Admin Notes</h5>
                                    </div>
                                    <div class="card-body">
                                        <p><?php echo nl2br(htmlspecialchars($assessment['admin_notes'])); ?></p>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>