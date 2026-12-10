<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
require '../includes/config.php';

$error = '';
$success = '';

// Fetch list of field officers and volunteers for assignment selects
try {
    $stmt = $pdo->prepare("SELECT id, name FROM users WHERE role = 'field_officer' ORDER BY name");
    $stmt->execute();
    $field_officers = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT id, name FROM users WHERE role = 'volunteer' ORDER BY name");
    $stmt->execute();
    $volunteers = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = "Error loading users for assignment: " . $e->getMessage();
}

// Handle create distribution form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_distribution'])) {
    // Basic sanitization
    $distribution_type = $_POST['distribution_type'] ?? 'other';
    $distribution_date = !empty($_POST['distribution_date']) ? $_POST['distribution_date'] : null;
    $distribution_time = !empty($_POST['distribution_time']) ? $_POST['distribution_time'] : null;
    $location = trim($_POST['location'] ?? '');
    $region = trim($_POST['region'] ?? '');
    $total_items = !empty($_POST['total_items']) ? intval($_POST['total_items']) : 0;
    $total_beneficiaries = !empty($_POST['total_beneficiaries']) ? intval($_POST['total_beneficiaries']) : 0;
    $notes = trim($_POST['notes'] ?? '');
    $assign_field_officer = !empty($_POST['assign_field_officer']) ? intval($_POST['assign_field_officer']) : null;
    $assign_volunteers = !empty($_POST['assign_volunteers']) && is_array($_POST['assign_volunteers']) ? array_map('intval', $_POST['assign_volunteers']) : [];
    $created_by = $_SESSION['user_id'];

    // generate distribution code
    $code = 'DIST-' . date('Ymd') . '-' . bin2hex(random_bytes(3));

    // validate required fields
    if (empty($location) || empty($distribution_date) || empty($distribution_type)) {
        $error = "Please fill in required fields: type, date and location.";
    } else {
        try {
            $pdo->beginTransaction();

            $insert = $pdo->prepare("
                INSERT INTO distributions
                (distribution_code, distribution_type, distribution_date, distribution_time, location, region, status, total_items, total_beneficiaries, notes, created_by, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, 'pending', ?, ?, ?, ?, NOW(), NOW())
            ");
            $insert->execute([
                $code,
                $distribution_type,
                $distribution_date,
                $distribution_time,
                $location,
                $region,
                $total_items,
                $total_beneficiaries,
                $notes,
                $created_by
            ]);
            $distribution_id = (int)$pdo->lastInsertId();

            // Create a field task entry if a field officer was assigned
            if ($assign_field_officer) {
                $taskTitle = "Distribution: " . $code;
                $taskDesc = "Assigned distribution ({$distribution_type}) on {$distribution_date} at {$location}. Notes: " . $notes;
                $stmt = $pdo->prepare("
                    INSERT INTO field_tasks (title, description, assigned_to, due_date, status, created_by, created_at)
                    VALUES (?, ?, ?, ?, 'assigned', ?, NOW())
                ");
                $stmt->execute([$taskTitle, $taskDesc, $assign_field_officer, $distribution_date, $created_by]);
            }

            // Create volunteer assignments for selected volunteers
            if (!empty($assign_volunteers)) {
                $vaStmt = $pdo->prepare("
                    INSERT INTO volunteer_assignments 
                    (volunteer_id, title, description, location, assignment_date, start_time, end_time, hours_worked, status, assigned_by, notes, created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, NULL, NULL, 0, 'assigned', ?, ?, NOW(), NOW())
                ");
                foreach ($assign_volunteers as $vid) {
                    $vaTitle = "Support Distribution: " . $code;
                    $vaDesc = "Assist in distribution ({$distribution_type}) on {$distribution_date} at {$location}.";
                    $vaStmt->execute([$vid, $vaTitle, $vaDesc, $location, $distribution_date, $created_by, "Assigned via admin distribution creation."]);
                }
            }

            $pdo->commit();
            $success = "Distribution created successfully and assigned (if selections made). Distribution code: {$code}";
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = "Error creating distribution: " . $e->getMessage();
        }
    }
}

// Load recent distributions for display
$distributions = [];
try {
    $stmt = $pdo->prepare("SELECT d.*, u.name as creator_name FROM distributions d LEFT JOIN users u ON d.created_by = u.id ORDER BY d.created_at DESC LIMIT 50");
    $stmt->execute();
    $distributions = $stmt->fetchAll();
} catch (PDOException $e) {
    if (empty($error)) $error = "Error loading distributions: " . $e->getMessage();
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Distributions | Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .small-code { font-family: monospace; font-size: .9rem; }
        .modal-lg { max-width: 900px; }
        .table-responsive { overflow-x: auto; }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="container mt-4">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h1 class="h4"><i class="fas fa-truck me-2"></i>Distributions</h1>
            <div>
                <!-- Create Distribution button -->
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createDistributionModal">
                    <i class="fas fa-plus-circle me-1"></i> Create Distribution
                </button>
            </div>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="card mb-4">
            <div class="card-header bg-light">
                <strong>Recent Distributions</strong>
            </div>
            <div class="card-body p-0">
                <?php if (empty($distributions)): ?>
                    <div class="p-4 text-center text-muted">No distributions found.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped mb-0" style="table-layout: fixed; width: 100%;">
                            <thead>
                                <tr>
                                    <th style="width: 12%">Date</th>
                                    <th style="width: 15%">Code</th>
                                    <th style="width: 12%">Type</th>
                                    <th style="width: 18%">Location</th>
                                    <th style="width: 8%">Items</th>
                                    <th style="width: 10%">Status</th>
                                    <th style="width: 15%">Created By</th>
                                    <th style="width: 10%">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($distributions as $d): ?>
                                <tr>
                                    <td><?= htmlspecialchars(date('M j, Y', strtotime($d['distribution_date'] ?? $d['created_at']))) ?></td>
                                    <td class="small-code"><?= htmlspecialchars($d['distribution_code']) ?></td>
                                    <td><?= htmlspecialchars(ucfirst($d['distribution_type'])) ?></td>
                                    <td class="text-truncate" title="<?= htmlspecialchars($d['location']) ?><?= $d['region'] ? ', ' . htmlspecialchars($d['region']) : '' ?>">
                                        <?= htmlspecialchars($d['location']) ?><?= $d['region'] ? ', ' . htmlspecialchars($d['region']) : '' ?>
                                    </td>
                                    <td><?= intval($d['total_items']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $d['status'] === 'completed' ? 'success' : ($d['status'] === 'rejected' ? 'danger' : 'secondary') ?>">
                                            <?= htmlspecialchars($d['status'] ?: 'pending') ?>
                                        </span>
                                    </td>
                                    <td class="text-truncate" title="<?= htmlspecialchars($d['creator_name'] ?? 'Admin') ?>">
                                        <?= htmlspecialchars($d['creator_name'] ?? 'Admin') ?>
                                    </td>
                                    <td class="text-end">
                                        <a href="distribution_view.php?id=<?= (int)$d['id'] ?>" class="btn btn-sm btn-outline-primary">View</a>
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

    <!-- Create Distribution Modal -->
    <div class="modal fade" id="createDistributionModal"  aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <form method="POST" class="modal-content" novalidate>
                <input type="hidden" name="create_distribution" value="1">
                <div class="modal-header">
                    <h5 class="modal-title">Create New Distribution</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Type</label>
                            <select class="form-select" name="distribution_type" required>
                                <option value="food">Food</option>
                                <option value="medicine">Medicine</option>
                                <option value="clothing">Clothing</option>
                                <option value="shelter">Shelter</option>
                                <option value="hygiene">Hygiene</option>
                                <option value="education">Education</option>
                                <option value="other">Other</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Date</label>
                            <input type="date" name="distribution_date" class="form-control" required>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Time</label>
                            <input type="time" name="distribution_time" class="form-control">
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label">Location</label>
                            <input type="text" name="location" class="form-control" required>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label">Region</label>
                            <input type="text" name="region" class="form-control">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Total Items</label>
                            <input type="number" name="total_items" class="form-control" min="0" value="0">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Total Beneficiaries</label>
                            <input type="number" name="total_beneficiaries" class="form-control" min="0" value="0">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Assign Field Officer (optional)</label>
                            <select class="form-select" name="assign_field_officer">
                                <option value="">-- No assignment --</option>
                                <?php foreach ($field_officers as $fo): ?>
                                    <option value="<?= (int)$fo['id'] ?>"><?= htmlspecialchars($fo['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Assign Volunteers (optional)</label>
                            <select class="form-select" name="assign_volunteers[]" multiple size="6">
                                <?php foreach ($volunteers as $vol): ?>
                                    <option value="<?= (int)$vol['id'] ?>"><?= htmlspecialchars($vol['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-text">Hold CTRL (or CMD) to select multiple volunteers.</div>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" class="form-control" rows="3"></textarea>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Distribution</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>