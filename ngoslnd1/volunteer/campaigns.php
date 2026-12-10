<?php
session_start();
require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$uid = (int)($_SESSION['user_id'] ?? 0);
$campaigns = getAwarenessCampaignsForVolunteer($uid);
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Awareness Campaigns</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body>
<?php include __DIR__ . '/../includes/navbar.php'; ?>
<div class="container-fluid">
  <div class="row">
    <aside class="col-md-3 col-lg-2 pt-4"><?php include __DIR__ . '/sidebar.php'; ?></aside>
    <main class="col-md-9 ms-sm-auto col-lg-10 px-4 pt-4">
        <h2>Awareness Campaigns</h2>
        <?php foreach ($campaigns as $c): ?>
            <div class="card mb-3">
                <div class="card-body">
                    <h5><?= htmlspecialchars($c['title'] ?? $c['name'] ?? '') ?></h5>
                    <p class="mb-1"><?= htmlspecialchars($c['description'] ?? '') ?></p>
                    <small class="text-muted">Start: <?= htmlspecialchars($c['start_date'] ?? '') ?></small>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if (empty($campaigns)) echo '<div class="text-muted">No campaigns assigned.</div>'; ?>
    </main>
  </div>
</div>
</body></html>