<?php
session_start();
require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$uid = (int)($_SESSION['user_id'] ?? 0);
$history = getVolunteerParticipationHistory($uid, 200);
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Participation</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body>
<?php include __DIR__ . '/../includes/navbar.php'; ?>
<div class="container-fluid">
 <div class="row">
  <aside class="col-md-3 col-lg-2 pt-4"><?php include __DIR__ . '/sidebar.php'; ?></aside>
  <main class="col-md-9 ms-sm-auto col-lg-10 px-4 pt-4">
    <h2>Participation History</h2>
    <div class="table-responsive">
      <table class="table table-striped">
        <thead><tr><th>Date</th><th>Assignment</th><th>Hours</th><th>Notes</th></tr></thead>
        <tbody>
        <?php foreach ($history as $h): ?>
            <tr>
                <td><?= htmlspecialchars($h['date'] ?? '') ?></td>
                <td><?= htmlspecialchars($h['assignment_title'] ?? '') ?></td>
                <td><?= htmlspecialchars($h['hours'] ?? '') ?></td>
                <td><?= htmlspecialchars($h['notes'] ?? '') ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($history)): ?><tr><td colspan="4" class="text-muted">No participation recorded.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
 </div>
</div>
</body></html>