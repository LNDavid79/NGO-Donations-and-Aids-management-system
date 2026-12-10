<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/field_functions.php';

// Check if user is a field agent
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'field_officer') {
    header('Location: ../login.php');
    exit();
}

$agent_id = $_SESSION['user_id'];

// Handle confirmation submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_confirmation'])) {
    $beneficiary_id = $_POST['beneficiary_id'];
    $distribution_id = $_POST['distribution_id'];
    $confirmation_type = $_POST['confirmation_type'];
    $notes = $_POST['notes'];
    
    // Create uploads directory if it doesn't exist
    $upload_dir = "../uploads/confirmations/";
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    // Handle file upload
    $confirmation_images = null;
    if (!empty($_FILES['confirmation_images']['name'][0])) {
        $uploaded_files = [];
        foreach ($_FILES['confirmation_images']['tmp_name'] as $key => $tmp_name) {
            if (!empty($tmp_name)) {
                $file_name = $_FILES['confirmation_images']['name'][$key];
                $file_extension = pathinfo($file_name, PATHINFO_EXTENSION);
                $safe_filename = time() . "_" . uniqid() . "." . $file_extension;
                $file_path = $upload_dir . $safe_filename;
                
                if (move_uploaded_file($tmp_name, $file_path)) {
                    $uploaded_files[] = $file_path;
                }
            }
        }
        $confirmation_images = json_encode($uploaded_files);
    }
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO delivery_confirmations (beneficiary_id, distribution_id, field_agent_id, confirmation_type, confirmation_images, notes, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$beneficiary_id, $distribution_id, $agent_id, $confirmation_type, $confirmation_images, $notes]);
        
        header("Location: confirmations.php?submitted=1");
        exit();
    } catch (Exception $e) {
        $error = "Error submitting confirmation: " . $e->getMessage();
    }
}

// Get recent confirmations
try {
    $stmt = $pdo->prepare("
        SELECT dc.*, b.name as beneficiary_name, d.type as distribution_type 
        FROM delivery_confirmations dc
        LEFT JOIN beneficiaries b ON dc.beneficiary_id = b.id
        LEFT JOIN donations d ON dc.distribution_id = d.id
        WHERE dc.field_agent_id = ?
        ORDER BY dc.created_at DESC
        LIMIT 20
    ");
    $stmt->execute([$agent_id]);
    $confirmations = $stmt->fetchAll();
} catch (Exception $e) {
    $confirmations = [];
}

// Get active distributions for confirmation
try {
    $stmt = $pdo->prepare("
        SELECT d.id, d.type, d.description, dt.status
        FROM donations d
        JOIN donation_tracking dt ON d.id = dt.donation_id
        WHERE dt.field_officer_id = ? AND dt.status IN ('assigned', 'in_progress')
        ORDER BY d.created_at DESC
    ");
    $stmt->execute([$agent_id]);
    $active_distributions = $stmt->fetchAll();
} catch (Exception $e) {
    $active_distributions = [];
}

// Get beneficiaries
try {
    $stmt = $pdo->prepare("
        SELECT id, name, phone, address 
        FROM beneficiaries 
        WHERE field_agent_id = ? AND status = 'active'
        ORDER BY name ASC
    ");
    $stmt->execute([$agent_id]);
    $beneficiaries = $stmt->fetchAll();
} catch (Exception $e) {
    $beneficiaries = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delivery Confirmations - Field Agent Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/field_agent.css">
</head>
<body>
    <div class="d-flex">
        <!-- Sidebar -->
        <?php include 'field_sidebar.php'; ?>
        
        <!-- Main Content -->
        <div class="main-content">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h4 class="mb-0"><i class="bi bi-camera"></i> Delivery Confirmations</h4>
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newConfirmationModal">
                                    <i class="bi bi-plus"></i> New Confirmation
                                </button>
                            </div>
                            <div class="card-body">
                                <?php if (isset($_GET['submitted'])): ?>
                                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                                        <i class="bi bi-check-circle"></i> Confirmation submitted successfully!
                                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (isset($error)): ?>
                                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                        <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (empty($confirmations)): ?>
                                    <div class="text-center py-5">
                                        <i class="bi bi-camera display-1 text-muted"></i>
                                        <h5 class="mt-3 text-muted">No confirmations yet</h5>
                                        <p class="text-muted">Start by submitting your first delivery confirmation.</p>
                                    </div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-striped table-hover">
                                            <thead class="table-dark">
                                                <tr>
                                                    <th><i class="bi bi-person"></i> Beneficiary</th>
                                                    <th><i class="bi bi-box"></i> Distribution</th>
                                                    <th><i class="bi bi-tag"></i> Type</th>
                                                    <th><i class="bi bi-calendar"></i> Date</th>
                                                    <th><i class="bi bi-eye"></i> Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($confirmations as $confirmation): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($confirmation['beneficiary_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($confirmation['distribution_type']); ?></td>
                                                    <td>
                                                        <span class="badge bg-info"><?php echo ucfirst($confirmation['confirmation_type']); ?></span>
                                                    </td>
                                                    <td><?php echo date('M j, Y H:i', strtotime($confirmation['created_at'])); ?></td>
                                                    <td>
                                                        <button class="btn btn-sm btn-outline-primary" 
                                                                onclick="viewConfirmation(<?php echo $confirmation['id']; ?>)">
                                                            <i class="bi bi-eye"></i> View
                                                        </button>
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
    </div>

    <!-- New Confirmation Modal -->
    <div class="modal fade" id="newConfirmationModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-camera"></i> New Delivery Confirmation</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="confirmations.php" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="submit_confirmation" value="1">
                        
                        <div class="mb-3">
                            <label class="form-label"><i class="bi bi-person"></i> Beneficiary</label>
                            <select class="form-select" name="beneficiary_id" required>
                                <option value="">Select Beneficiary</option>
                                <?php foreach ($beneficiaries as $beneficiary): ?>
                                    <option value="<?php echo $beneficiary['id']; ?>">
                                        <?php echo htmlspecialchars($beneficiary['name']); ?> - <?php echo htmlspecialchars($beneficiary['phone']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label"><i class="bi bi-box"></i> Distribution</label>
                            <select class="form-select" name="distribution_id" required>
                                <option value="">Select Distribution</option>
                                <?php foreach ($active_distributions as $distribution): ?>
                                    <option value="<?php echo $distribution['id']; ?>">
                                        <?php echo htmlspecialchars($distribution['type']); ?> - <?php echo htmlspecialchars($distribution['description']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label"><i class="bi bi-tag"></i> Confirmation Type</label>
                            <select class="form-select" name="confirmation_type" required>
                                <option value="">Select Type</option>
                                <option value="delivery">Delivery Confirmation</option>
                                <option value="receipt">Receipt Confirmation</option>
                                <option value="usage">Usage Verification</option>
                                <option value="feedback">Beneficiary Feedback</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label"><i class="bi bi-camera"></i> Confirmation Images</label>
                            <input type="file" class="form-control" name="confirmation_images[]" multiple accept="image/*" required>
                            <div class="form-text">Upload photos as proof of delivery/receipt</div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label"><i class="bi bi-chat-text"></i> Notes</label>
                            <textarea class="form-control" name="notes" rows="3" placeholder="Add any additional notes..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="bi bi-x"></i> Cancel
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check"></i> Submit Confirmation
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function viewConfirmation(confirmationId) {
            // You can implement a detailed view modal or redirect to a details page
            alert('View confirmation details for ID: ' + confirmationId);
        }
    </script>
</body>
</html>