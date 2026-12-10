
<?php
session_start();
require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();


if ($_SESSION['role'] !== 'volunteer') { header("Location: ../login.php"); exit(); }

$uid = (int)($_SESSION['user_id'] ?? 0);
$id = (int)($_GET['id'] ?? 0);
$assignment = getAssignmentDetails($id);

if (!$assignment) {
    http_response_code(404); 
    exit('Assignment not found.');
}

// If the user is a volunteer, they can only see their own assignments
if ($_SESSION['role'] === 'volunteer' && (int)$assignment['volunteer_id'] !== $uid) {
    http_response_code(403); 
    exit('Access denied.');
}


?>
<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Assignment</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body>
<?php include __DIR__ . '/../includes/navbar.php'; ?>
<div class="container-fluid">
<div class="row">
<aside class="col-md-3 col-lg-2 pt-4"><?php include __DIR__ . '/sidebar.php'; ?></aside>
<main class="col-md-9 ms-sm-auto col-lg-10 px-4 pt-4">
    <h3><?= htmlspecialchars($assignment['title'] ?? '') ?></h3>
    <?php if (isset($_GET['confirmed'])): ?>
        <?php if ($_GET['confirmed'] == '1'): ?>
            <div class="alert alert-success">Delivery has been confirmed successfully!</div>
        <?php else: ?>
            <div class="alert alert-danger">Error: Delivery could not be confirmed. Please try again.</div>
        <?php endif; ?>
    <?php endif; ?>

    <p class="text-muted"><?= htmlspecialchars($assignment['description'] ?? '') ?></p>

    <dl class="row">
        <dt class="col-sm-3">Location</dt><dd class="col-sm-9"><?= htmlspecialchars($assignment['location'] ?? '') ?></dd>
        <dt class="col-sm-3">Date / Time</dt><dd class="col-sm-9"><?= htmlspecialchars($assignment['assignment_date'] ?? '') ?> <?= htmlspecialchars($assignment['start_time'] ?? '') ?> - <?= htmlspecialchars($assignment['end_time'] ?? '') ?></dd>
        <dt class="col-sm-3">Assigned By</dt><dd class="col-sm-9"><?= htmlspecialchars($assignment['assigned_by'] ?? '') ?></dd>
        <dt class="col-sm-3">Status</dt><dd class="col-sm-9"><?= htmlspecialchars($assignment['status'] ?? '') ?></dd>
        <dt class="col-sm-3">Notes</dt><dd class="col-sm-9"><?= nl2br(htmlspecialchars($assignment['notes'] ?? '')) ?></dd>
    </dl>

    <?php if ($assignment['status'] !== 'completed'): ?>
    <div class="card mb-4">
        <div class="card-header">Confirm Delivery / Mark Completed</div>
        <div class="card-body">
            <form method="post" action="confirm_delivery.php" enctype="multipart/form-data">
                <input type="hidden" name="assignment_id" value="<?= (int)$assignment['id'] ?>">
                <div class="mb-3">
                    <label class="form-label">Notes / Comments</label>
                    <textarea name="notes" class="form-control" rows="3"></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label">Hours Worked (optional)</label>
                    <input name="hours" type="number" step="0.1" class="form-control" />
                </div>
                <div class="mb-3">
                    <label class="form-label">Upload Photos (e.g. proof) - up to 3</label>
                    <input type="file" name="evidence[]" accept="image/*" multiple class="form-control" />
                </div>
                <button class="btn btn-success">Confirm & Upload</button>
            </form>
        </div>
    </div>
    <?php else: ?>
        <div class="alert alert-success">This assignment has been completed.</div>
    <?php endif; ?>

</main>
</div>
</div>
</body>
</html>