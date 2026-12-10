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

// Handle supply request submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_request'])) {
    $item_name = trim($_POST['item_name']);
    $quantity = intval($_POST['quantity']);
    $priority = $_POST['priority'];
    $justification = trim($_POST['justification']);
    $needed_by = $_POST['needed_by'];
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO supply_requests (field_agent_id, item_name, quantity, priority, justification, needed_by, status, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())
        ");
        $stmt->execute([$agent_id, $item_name, $quantity, $priority, $justification, $needed_by]);
        
        header("Location: supplies.php?submitted=1");
        exit();
    } catch (Exception $e) {
        $error = "Error submitting request: " . $e->getMessage();
    }
}

// Get supply requests
try {
    $stmt = $pdo->prepare("
        SELECT * FROM supply_requests 
        WHERE field_agent_id = ?
        ORDER BY created_at DESC
        LIMIT 50
    ");
    $stmt->execute([$agent_id]);
    $supply_requests = $stmt->fetchAll();
} catch (Exception $e) {
    $supply_requests = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Supply Requests - Field Agent Dashboard</title>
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
                                <h4 class="mb-0"><i class="bi bi-box"></i> Supply Requests</h4>
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newRequestModal">
                                    <i class="bi bi-plus"></i> New Request
                                </button>
                            </div>
                            <div class="card-body">
                                <?php if (isset($_GET['submitted'])): ?>
                                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                                        <i class="bi bi-check-circle"></i> Supply request submitted successfully!
                                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (isset($error)): ?>
                                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                        <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (empty($supply_requests)): ?>
                                    <div class="text-center py-5">
                                        <i class="bi bi-box display-1 text-muted"></i>
                                        <h5 class="mt-3 text-muted">No supply requests</h5>
                                        <p class="text-muted">Submit your first supply request to get started.</p>
                                    </div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-striped table-hover">
                                            <thead class="table-dark">
                                                <tr>
                                                    <th><i class="bi bi-box"></i> Item</th>
                                                    <th><i class="bi bi-hash"></i> Quantity</th>
                                                    <th><i class="bi bi-flag"></i> Priority</th>
                                                    <th><i class="bi bi-calendar"></i> Needed By</th>
                                                    <th><i class="bi bi-info-circle"></i> Status</th>
                                                    <th><i class="bi bi-calendar-plus"></i> Requested</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($supply_requests as $request): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($request['item_name']); ?></strong>
                                                        <?php if (!empty($request['justification'])): ?>
                                                            <br><small class="text-muted"><?php echo htmlspecialchars(substr($request['justification'], 0, 50)); ?>...</small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><span class="fw-bold"><?php echo $request['quantity']; ?></span></td>
                                                    <td>
                                                        <?php
                                                        $priority_class = match($request['priority']) {
                                                            'high' => 'bg-danger',
                                                            'medium' => 'bg-warning',
                                                            'low' => 'bg-success',
                                                            default => 'bg-secondary'
                                                        };
                                                        ?>
                                                        <span class="badge <?php echo $priority_class; ?>">
                                                            <?php echo ucfirst($request['priority']); ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo date('M j, Y', strtotime($request['needed_by'])); ?></td>
                                                    <td>
                                                        <?php
                                                        $status_class = match($request['status']) {
                                                            'approved' => 'bg-success',
                                                            'rejected' => 'bg-danger',
                                                            'in_review' => 'bg-warning',
                                                            default => 'bg-secondary'
                                                        };
                                                        ?>
                                                        <span class="badge <?php echo $status_class; ?>">
                                                            <?php echo ucfirst(str_replace('_', ' ', $request['status'])); ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo date('M j, Y', strtotime($request['created_at'])); ?></td>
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

    <!-- New Request Modal -->
    <div class="modal fade" id="newRequestModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-plus-circle"></i> New Supply Request</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="supplies.php">
                    <div class="modal-body">
                        <input type="hidden" name="submit_request" value="1">
                        
                        <div class="mb-3">
                            <label class="form-label"><i class="bi bi-box"></i> Item Name</label>
                            <input type="text" class="form-control" name="item_name" required placeholder="e.g., Rice bags, Medical supplies, Blankets">
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label"><i class="bi bi-hash"></i> Quantity</label>
                                    <input type="number" class="form-control" name="quantity" required min="1">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label"><i class="bi bi-flag"></i> Priority</label>
                                    <select class="form-select" name="priority" required>
                                        <option value="">Select Priority</option>
                                        <option value="low">Low</option>
                                        <option value="medium">Medium</option>
                                        <option value="high">High</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label"><i class="bi bi-calendar"></i> Needed By</label>
                            <input type="date" class="form-control" name="needed_by" required min="<?php echo date('Y-m-d'); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label"><i class="bi bi-chat-text"></i> Justification</label>
                            <textarea class="form-control" name="justification" rows="4" required placeholder="Explain why this supply is needed and how it will be used..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="bi bi-x"></i> Cancel
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check"></i> Submit Request
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>