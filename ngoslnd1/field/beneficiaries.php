<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/auth.php';
require_once '../includes/field_functions.php';

// Check if user is a field agent
if (!isset($_SESSION['user_id']) && !isset($_SESSION['agent_id'])) {
    header('Location: ../login.php');
    exit();
}

$agent_id = $_SESSION['user_id'] ?? $_SESSION['agent_id'];
$success = $error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_beneficiary'])) {
        // Add new beneficiary
        $name = trim($_POST['name']);
        $phone = trim($_POST['phone']);
        $address = trim($_POST['address']);
        $family_size = intval($_POST['family_size']);
        $needs = $_POST['needs'] ?? [];
        $vulnerability_score = intval($_POST['vulnerability_score']);
        $gps_location = $_POST['gps_location'] ?? null;
        
        try {
            $stmt = $pdo->prepare("
                INSERT INTO beneficiaries (name, phone, address, family_size, needs, vulnerability_score, gps_location, field_agent_id, status, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW())
            ");
            $stmt->execute([$name, $phone, $address, $family_size, json_encode($needs), $vulnerability_score, $gps_location, $agent_id]);
            $success = 'Beneficiary added successfully!';
        } catch (Exception $e) {
            $error = 'Error adding beneficiary: ' . $e->getMessage();
        }
    }
    
    if (isset($_POST['update_beneficiary'])) {
        // Update existing beneficiary
        $beneficiary_id = intval($_POST['beneficiary_id']);
        $status = $_POST['status'];
        $notes = trim($_POST['notes']);
        
        try {
            $stmt = $pdo->prepare("
                UPDATE beneficiaries 
                SET status = ?, notes = ?, updated_at = NOW() 
                WHERE id = ? AND field_agent_id = ?
            ");
            $stmt->execute([$status, $notes, $beneficiary_id, $agent_id]);
            $success = 'Beneficiary updated successfully!';
        } catch (Exception $e) {
            $error = 'Error updating beneficiary: ' . $e->getMessage();
        }
    }
}

// Fetch beneficiaries - Fixed query to use correct column names
try {
    $stmt = $pdo->prepare("
        SELECT b.*, 
               COUNT(ar.id) as aid_received_count,
               MAX(ar.confirmation_date) as last_aid_date
        FROM beneficiaries b 
        LEFT JOIN aid_receipts ar ON b.id = ar.beneficiary_id 
        WHERE b.field_agent_id = ? 
        GROUP BY b.id 
        ORDER BY b.created_at DESC
    ");
    $stmt->execute([$agent_id]);
    $beneficiaries = $stmt->fetchAll();
} catch (Exception $e) {
    $error = 'Error fetching beneficiaries: ' . $e->getMessage();
    $beneficiaries = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beneficiaries - Field Agent</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="css/field_agent.css" rel="stylesheet">
</head>
<body>
    <?php include 'field_sidebar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2><i class="bi bi-people"></i> Beneficiaries Management</h2>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addBeneficiaryModal">
                    <i class="bi bi-plus-circle"></i> Add Beneficiary
                </button>
            </div>
            
            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($success); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php echo htmlspecialchars($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Beneficiaries Statistics -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body">
                            <h5>Total Beneficiaries</h5>
                            <h3><?php echo count($beneficiaries); ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <h5>Active</h5>
                            <h3><?php echo count(array_filter($beneficiaries, fn($b) => $b['status'] === 'active')); ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-warning text-white">
                        <div class="card-body">
                            <h5>Pending</h5>
                            <h3><?php echo count(array_filter($beneficiaries, fn($b) => $b['status'] === 'pending')); ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-info text-white">
                        <div class="card-body">
                            <h5>Aid Received</h5>
                            <h3><?php echo array_sum(array_column($beneficiaries, 'aid_received_count')); ?></h3>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Beneficiaries Table -->
            <div class="card">
                <div class="card-header">
                    <h5>Registered Beneficiaries</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Phone</th>
                                    <th>Family Size</th>
                                    <th>Status</th>
                                    <th>Aid Received</th>
                                    <th>Last Aid</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($beneficiaries as $beneficiary): ?>
                                <tr>
                                    <td><?php echo $beneficiary['id']; ?></td>
                                    <td><?php echo htmlspecialchars($beneficiary['name']); ?></td>
                                    <td><?php echo htmlspecialchars($beneficiary['phone'] ?? 'N/A'); ?></td>
                                    <td><?php echo $beneficiary['family_size']; ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $beneficiary['status'] === 'active' ? 'success' : ($beneficiary['status'] === 'pending' ? 'warning' : 'secondary'); ?>">
                                            <?php echo ucfirst($beneficiary['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo $beneficiary['aid_received_count']; ?></td>
                                    <td><?php echo $beneficiary['last_aid_date'] ? date('M j, Y', strtotime($beneficiary['last_aid_date'])) : 'Never'; ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary" onclick="viewBeneficiary(<?php echo $beneficiary['id']; ?>)">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-outline-success" onclick="updateBeneficiary(<?php echo $beneficiary['id']; ?>, '<?php echo $beneficiary['status']; ?>')">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Beneficiary Modal -->
    <div class="modal fade" id="addBeneficiaryModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Beneficiary</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Full Name *</label>
                                    <input type="text" class="form-control" name="name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Phone Number</label>
                                    <input type="tel" class="form-control" name="phone">
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Address</label>
                            <textarea class="form-control" name="address" rows="2"></textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Family Size *</label>
                                    <input type="number" class="form-control" name="family_size" min="1" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Vulnerability Score (1-10)</label>
                                    <input type="number" class="form-control" name="vulnerability_score" min="1" max="10" value="5">
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Primary Needs</label>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="needs[]" value="food" id="need_food">
                                        <label class="form-check-label" for="need_food">Food</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="needs[]" value="shelter" id="need_shelter">
                                        <label class="form-check-label" for="need_shelter">Shelter</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="needs[]" value="healthcare" id="need_healthcare">
                                        <label class="form-check-label" for="need_healthcare">Healthcare</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="needs[]" value="education" id="need_education">
                                        <label class="form-check-label" for="need_education">Education</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="needs[]" value="clothing" id="need_clothing">
                                        <label class="form-check-label" for="need_clothing">Clothing</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="needs[]" value="sanitation" id="need_sanitation">
                                        <label class="form-check-label" for="need_sanitation">Sanitation</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">GPS Location</label>
                            <div class="input-group">
                                <input type="text" class="form-control" name="gps_location" id="gps_location" placeholder="Click 'Get Location' to auto-fill">
                                <button type="button" class="btn btn-outline-secondary" onclick="getLocation()">
                                    <i class="bi bi-geo-alt"></i> Get Location
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="add_beneficiary" class="btn btn-primary">Add Beneficiary</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Update Beneficiary Modal -->
    <div class="modal fade" id="updateBeneficiaryModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Update Beneficiary Status</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="beneficiary_id" id="update_beneficiary_id">
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status" id="update_status" required>
                                <option value="pending">Pending</option>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="completed">Completed</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Notes</label>
                            <textarea class="form-control" name="notes" rows="3" placeholder="Add any notes about this update..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_beneficiary" class="btn btn-primary">Update</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function getLocation() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(function(position) {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;
                    document.getElementById('gps_location').value = lat + ',' + lng;
                }, function(error) {
                    alert('Error getting location: ' + error.message);
                });
            } else {
                alert('Geolocation is not supported by this browser.');
            }
        }

        function updateBeneficiary(id, currentStatus) {
            document.getElementById('update_beneficiary_id').value = id;
            document.getElementById('update_status').value = currentStatus;
            new bootstrap.Modal(document.getElementById('updateBeneficiaryModal')).show();
        }

        function viewBeneficiary(id) {
            // Implement view functionality
            alert('View beneficiary details for ID: ' + id);
        }
    </script>
</body>
</html>
