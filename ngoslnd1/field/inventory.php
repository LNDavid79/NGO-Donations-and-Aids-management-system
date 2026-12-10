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

// Handle supply request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_supplies'])) {
    $item_name = $_POST['item_name'] ?? '';
    $item_type = $_POST['item_type'] ?? '';
    $quantity = $_POST['quantity'] ?? 1;
    $urgency = $_POST['urgency'] ?? 'medium';
    $justification = $_POST['justification'] ?? '';
    $location = $_POST['location'] ?? '';
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO supply_requests (field_agent_id, item_name, item_type, quantity_requested, urgency, justification, location) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$user_id, $item_name, $item_type, $quantity, $urgency, $justification, $location]);
        $success_message = "Supply request submitted successfully!";
    } catch (PDOException $e) {
        $error_message = "Error submitting request: " . $e->getMessage();
    }
}

// Get current inventory
try {
    $stmt = $pdo->prepare("
        SELECT item_name, item_type, SUM(quantity) as total_quantity, unit, location
        FROM field_inventory 
        WHERE field_agent_id = ? 
        GROUP BY item_name, item_type, unit, location
        HAVING total_quantity > 0
        ORDER BY item_name
    ");
    $stmt->execute([$user_id]);
    $current_inventory = $stmt->fetchAll();
} catch (PDOException $e) {
    $current_inventory = [];
}

// Get supply requests
try {
    $stmt = $pdo->prepare("SELECT * FROM supply_requests WHERE field_agent_id = ? ORDER BY requested_at DESC LIMIT 20");
    $stmt->execute([$user_id]);
    $supply_requests = $stmt->fetchAll();
} catch (PDOException $e) {
    $supply_requests = [];
}

// Get recent inventory movements
try {
    $stmt = $pdo->prepare("
        SELECT * FROM field_inventory_movements 
        WHERE field_agent_id = ? 
        ORDER BY created_at DESC 
        LIMIT 20
    ");
    $stmt->execute([$user_id]);
    $recent_movements = $stmt->fetchAll();
} catch (PDOException $e) {
    $recent_movements = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Management - Field Agent</title>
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
                        <h2><i class="fas fa-boxes"></i> Inventory Management</h2>
                        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#requestSuppliesModal">
                            <i class="fas fa-plus"></i> Request Supplies
                        </button>
                    </div>

                    <?php if (isset($success_message)): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?php echo $success_message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($error_message)): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php echo $error_message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Current Inventory -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h5><i class="fas fa-warehouse"></i> Current Inventory</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($current_inventory)): ?>
                                <p class="text-muted">No inventory items available.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>Item Name</th>
                                                <th>Type</th>
                                                <th>Quantity</th>
                                                <th>Unit</th>
                                                <th>Location</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($current_inventory as $item): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                                    <td>
                                                        <span class="badge bg-secondary">
                                                            <?php echo ucfirst($item['item_type']); ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo $item['total_quantity']; ?></td>
                                                    <td><?php echo htmlspecialchars($item['unit']); ?></td>
                                                    <td><?php echo htmlspecialchars($item['location'] ?? 'Not specified'); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="row">
                        <!-- Supply Requests -->
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-clipboard-list"></i> Supply Requests</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($supply_requests)): ?>
                                        <p class="text-muted">No supply requests found.</p>
                                    <?php else: ?>
                                        <div class="table-responsive">
                                            <table class="table table-sm">
                                                <thead>
                                                    <tr>
                                                        <th>Item</th>
                                                        <th>Qty</th>
                                                        <th>Status</th>
                                                        <th>Date</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($supply_requests as $request): ?>
                                                        <tr>
                                                            <td><?php echo htmlspecialchars($request['item_name']); ?></td>
                                                            <td><?php echo $request['quantity_requested']; ?></td>
                                                            <td>
                                                                <span class="badge bg-<?php 
                                                                    echo $request['status'] == 'approved' ? 'success' : 
                                                                        ($request['status'] == 'rejected' ? 'danger' : 
                                                                        ($request['status'] == 'fulfilled' ? 'info' : 'warning')); 
                                                                ?>">
                                                                    <?php echo ucfirst($request['status']); ?>
                                                                </span>
                                                            </td>
                                                            <td><?php echo date('M d', strtotime($request['requested_at'])); ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Recent Movements -->
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5><i class="fas fa-exchange-alt"></i> Recent Movements</h5>
                                </div>
                                <div class="card-body">
                                    <?php if (empty($recent_movements)): ?>
                                        <p class="text-muted">No recent movements found.</p>
                                    <?php else: ?>
                                        <div class="table-responsive">
                                            <table class="table table-sm">
                                                <thead>
                                                    <tr>
                                                        <th>Item</th>
                                                        <th>Type</th>
                                                        <th>Qty</th>
                                                        <th>Date</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($recent_movements as $movement): ?>
                                                        <tr>
                                                            <td><?php echo htmlspecialchars($movement['item_name']); ?></td>
                                                            <td>
                                                                <span class="badge bg-<?php echo $movement['movement_type'] == 'received' ? 'success' : 'warning'; ?>">
                                                                    <?php echo ucfirst($movement['movement_type']); ?>
                                                                </span>
                                                            </td>
                                                            <td><?php echo $movement['quantity']; ?></td>
                                                            <td><?php echo date('M d', strtotime($movement['created_at'])); ?></td>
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
    </div>

    <!-- Request Supplies Modal -->
    <div class="modal fade" id="requestSuppliesModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Request Supplies</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="item_name" class="form-label">Item Name</label>
                            <input type="text" class="form-control" id="item_name" name="item_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="item_type" class="form-label">Item Type</label>
                            <select class="form-select" id="item_type" name="item_type" required>
                                <option value="">Select type...</option>
                                <option value="food">Food</option>
                                <option value="medicine">Medicine</option>
                                <option value="clothing">Clothing</option>
                                <option value="shelter">Shelter</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="quantity" class="form-label">Quantity Needed</label>
                            <input type="number" class="form-control" id="quantity" name="quantity" min="1" required>
                        </div>
                        <div class="mb-3">
                            <label for="urgency" class="form-label">Urgency Level</label>
                            <select class="form-select" id="urgency" name="urgency" required>
                                <option value="low">Low</option>
                                <option value="medium" selected>Medium</option>
                                <option value="high">High</option>
                                <option value="critical">Critical</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="location" class="form-label">Location</label>
                            <input type="text" class="form-control" id="location" name="location" placeholder="Where supplies are needed">
                        </div>
                        <div class="mb-3">
                            <label for="justification" class="form-label">Justification</label>
                            <textarea class="form-control" id="justification" name="justification" rows="3" required placeholder="Explain why these supplies are needed..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="request_supplies" class="btn btn-primary">Submit Request</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
