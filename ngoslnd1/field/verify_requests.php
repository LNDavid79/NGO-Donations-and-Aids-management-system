<?php
session_start();

// Check if user is logged in and is a field agent
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'field_officer') {
    header("Location: ../login.php");
    exit();
}

require '../includes/config.php';

$field_agent_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Handle verification
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['verify_request'])) {
    $request_id = $_POST['request_id'];
    $verification_status = $_POST['verification_status'];
    $verification_notes = trim($_POST['verification_notes']);
    
    try {
        if ($verification_status === 'verified') {
            $new_status = 'verified';
            $message = "Request verified successfully!";
        } else {
            $new_status = 'rejected';
            $message = "Request rejected.";
        }
        
        $stmt = $pdo->prepare("
            UPDATE aid_requests 
            SET status = ?, verified_by = ?, verification_date = NOW(), verification_notes = ?
            WHERE id = ?
        ");
        $stmt->execute([$new_status, $field_agent_id, $verification_notes, $request_id]);
        
        $success = $message;
        
    } catch(PDOException $e) {
        $error = "Failed to update request: " . $e->getMessage();
    }
}

// Handle field agent submitting request on behalf of beneficiary
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_for_beneficiary'])) {
    $beneficiary_id = $_POST['beneficiary_id'];
    $type = $_POST['assistance_type'];
    $urgency = $_POST['urgency'];
    $description = trim($_POST['description']);
    $quantity_requested = intval($_POST['quantity_requested']);
    
    try {
        // Get beneficiary vulnerability score
        $stmt = $pdo->prepare("SELECT vulnerability_score FROM beneficiaries WHERE id = ?");
        $stmt->execute([$beneficiary_id]);
        $beneficiary = $stmt->fetch();
        
        $priority_score = $beneficiary['vulnerability_score'];
        switch($urgency) {
            case 'high': $priority_score += 30; break;
            case 'medium': $priority_score += 20; break;
            case 'low': $priority_score += 10; break;
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO aid_requests 
            (beneficiary_id, type, description, request_date, status, urgency, priority_score, submitted_by, verified_by, verification_date, created_at) 
            VALUES (?, ?, ?, CURDATE(), 'verified', ?, ?, 'field_agent', ?, NOW(), NOW())
        ");
        $stmt->execute([$beneficiary_id, $type, $description, $urgency, $priority_score, $field_agent_id]);
        
        $success = "Assistance request submitted and verified!";
        
    } catch(PDOException $e) {
        $error = "Failed to submit request: " . $e->getMessage();
    }
}

// Get pending verification requests for this field agent's beneficiaries
$stmt = $pdo->prepare("
    SELECT ar.*, b.name as beneficiary_name, b.location, b.vulnerability_score, b.family_size
    FROM aid_requests ar
    JOIN beneficiaries b ON ar.beneficiary_id = b.id
    WHERE b.field_agent_id = ? 
    AND ar.status = 'pending_verification'
    ORDER BY ar.priority_score DESC, ar.created_at ASC
");
$stmt->execute([$field_agent_id]);
$pending_requests = $stmt->fetchAll();

// Get field agent's beneficiaries for quick submission
$stmt = $pdo->prepare("
    SELECT id, name, location, vulnerability_score 
    FROM beneficiaries 
    WHERE field_agent_id = ? 
    AND status = 'approved'
    ORDER BY name
");
$stmt->execute([$field_agent_id]);
$beneficiaries = $stmt->fetchAll();

// Get verified requests count for stats
$stmt = $pdo->prepare("
    SELECT COUNT(*) as count 
    FROM aid_requests ar
    JOIN beneficiaries b ON ar.beneficiary_id = b.id
    WHERE b.field_agent_id = ? 
    AND ar.verified_by = ?
    AND ar.status = 'verified'
");
$stmt->execute([$field_agent_id, $field_agent_id]);
$verified_count = $stmt->fetch()['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Assistance Requests | TOUMAI NGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .header {
            background: linear-gradient(135deg, #1e6b52 0%, #2d8c6c 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }
        .request-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .priority-high { border-left: 4px solid #dc3545; }
        .priority-medium { border-left: 4px solid #ffc107; }
        .priority-low { border-left: 4px solid #198754; }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="../index.php">
                <i class="fas fa-hands-helping me-2"></i>TOUMAI NGO
            </a>
            <div class="navbar-nav ms-auto">
                <div class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle me-1"></i><?= htmlspecialchars($_SESSION['name']) ?>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a></li>
                        <li><a class="dropdown-item" href="verify_requests.php"><i class="fas fa-clipboard-check me-2"></i>Verify Requests</a></li>
                        <li><a class="dropdown-item" href="beneficiaries.php"><i class="fas fa-users me-2"></i>My Beneficiaries</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="../logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <!-- Header -->
    <div class="header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="display-5 fw-bold">Verify Assistance Requests</h1>
                    <p class="lead mb-0">Review and verify beneficiary assistance requests</p>
                </div>
                <div class="col-md-4 text-md-end">
                    <span class="badge bg-light text-dark fs-6 p-2">
                        <i class="fas fa-user-tie me-1"></i>Field Agent
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container">
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i><?= $success ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i><?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Quick Stats -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card bg-primary text-white">
                    <div class="card-body text-center">
                        <h4><?= count($pending_requests) ?></h4>
                        <p class="mb-0">Pending Verification</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-success text-white">
                    <div class="card-body text-center">
                        <h4><?= $verified_count ?></h4>
                        <p class="mb-0">Verified Requests</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-info text-white">
                    <div class="card-body text-center">
                        <h4><?= count($beneficiaries) ?></h4>
                        <p class="mb-0">My Beneficiaries</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Pending Verification Requests -->
            <div class="col-lg-8 mb-4">
                <div class="card request-card">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-clock me-2"></i>Pending Verification
                            <span class="badge bg-dark ms-2"><?= count($pending_requests) ?></span>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($pending_requests)): ?>
                            <div class="alert alert-info">
                                <i class="fas fa-check-circle me-2"></i>
                                No pending requests requiring verification.
                            </div>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($pending_requests as $request): ?>
                                    <div class="list-group-item priority-<?= $request['urgency'] ?>">
                                        <div class="row">
                                            <div class="col-md-8">
                                                <h6 class="mb-1 text-capitalize"><?= $request['type'] ?></h6>
                                                <p class="mb-1"><strong>Beneficiary:</strong> <?= htmlspecialchars($request['beneficiary_name']) ?></p>
                                                <p class="mb-1"><strong>Location:</strong> <?= htmlspecialchars($request['location']) ?></p>
                                                <p class="mb-1 small"><?= htmlspecialchars($request['description']) ?></p>
                                                <small class="text-muted">
                                                    Requested: <?= date('M j, Y', strtotime($request['request_date'])) ?>
                                                    • Family: <?= $request['family_size'] ?> members
                                                    • Vulnerability: <?= $request['vulnerability_score'] ?>/10
                                                </small>
                                            </div>
                                            <div class="col-md-4">
                                                <form method="POST" class="verification-form">
                                                    <input type="hidden" name="request_id" value="<?= $request['id'] ?>">
                                                    
                                                    <div class="mb-3">
                                                        <label class="form-label"><small>Verification Decision</small></label>
                                                        <select class="form-select form-select-sm" name="verification_status" required>
                                                            <option value="">Select action...</option>
                                                            <option value="verified">✓ Verify Request</option>
                                                            <option value="rejected">✗ Reject Request</option>
                                                        </select>
                                                    </div>
                                                    
                                                    <div class="mb-3">
                                                        <label class="form-label"><small>Verification Notes</small></label>
                                                        <textarea class="form-control form-control-sm" name="verification_notes" rows="2" 
                                                                  placeholder="Add verification notes..."></textarea>
                                                    </div>
                                                    
                                                    <button type="submit" name="verify_request" class="btn btn-sm btn-primary w-100">
                                                        <i class="fas fa-check me-1"></i>Submit Verification
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                        <div class="mt-2 d-flex justify-content-between">
                                            <span class="badge bg-<?= 
                                                $request['urgency'] == 'high' ? 'danger' : 
                                                ($request['urgency'] == 'medium' ? 'warning' : 'success')
                                            ?>">
                                                <?= strtoupper($request['urgency']) ?> PRIORITY
                                            </span>
                                            <small class="text-muted">Score: <?= $request['priority_score'] ?></small>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Quick Request Submission -->
            <div class="col-lg-4">
                <div class="card request-card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-plus-circle me-2"></i>Submit for Beneficiary
                        </h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="beneficiary_id" class="form-label">Beneficiary *</label>
                                <select class="form-select" id="beneficiary_id" name="beneficiary_id" required>
                                    <option value="">Select beneficiary...</option>
                                    <?php foreach ($beneficiaries as $beneficiary): ?>
                                        <option value="<?= $beneficiary['id'] ?>">
                                            <?= htmlspecialchars($beneficiary['name']) ?> (<?= htmlspecialchars($beneficiary['location']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="assistance_type" class="form-label">Assistance Type *</label>
                                <select class="form-select" id="assistance_type" name="assistance_type" required>
                                    <option value="">Select type...</option>
                                    <option value="food">Food Supplies</option>
                                    <option value="water">Clean Water</option>
                                    <option value="shelter">Shelter Materials</option>
                                    <option value="medical">Medical Assistance</option>
                                    <option value="clothing">Clothing</option>
                                    <option value="hygiene">Hygiene Kits</option>
                                    <option value="education">Educational Support</option>
                                    <option value="cash">Cash Assistance</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="urgency" class="form-label">Urgency Level *</label>
                                <select class="form-select" id="urgency" name="urgency" required>
                                    <option value="low">Low</option>
                                    <option value="medium" selected>Medium</option>
                                    <option value="high">High</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="description" class="form-label">Description *</label>
                                <textarea class="form-control" id="description" name="description" rows="3" 
                                          placeholder="Describe the assistance needed..." required></textarea>
                            </div>
                            
                            <button type="submit" name="submit_for_beneficiary" class="btn btn-success w-100">
                                <i class="fas fa-check-double me-2"></i>Submit & Verify
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <p class="mb-0">&copy; 2024 TOUMAI NGO - Chad Operations. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="../contact.php" class="text-white text-decoration-none me-3">Contact Support</a>
                    <a href="../privacy.php" class="text-white text-decoration-none">Privacy Policy</a>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>