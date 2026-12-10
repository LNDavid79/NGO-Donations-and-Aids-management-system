<?php
session_start();
require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$uid = (int)($_SESSION['user_id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $assignmentId = (int)($_POST['assignment_id'] ?? 0);
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $ok = createSupportRequest($uid, $assignmentId ?: null, $subject, $message);
    header('Location: support.php?created=' . ($ok ? '1' : '0'));
    exit;
}
$assignments = getVolunteerAssignments($uid, 100);
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Request Support</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body>
<?php include __DIR__ . '/../includes/navbar.php'; ?>
<div class="container-fluid">
 <div class="row">
  <aside class="col-md-3 col-lg-2 pt-4"><?php include __DIR__ . '/sidebar.php'; ?></aside>
  <main class="col-md-9 ms-sm-auto col-lg-10 px-4 pt-4">
    <h2>Request Support / Clarification</h2>
    <?php if (isset($_GET['created'])): ?>
        <div class="alert alert-<?= ($_GET['created']==='1'?'success':'danger') ?>"><?= ($_GET['created']==='1'?'Support request created.':'Failed to create request.') ?></div>
    <?php endif; ?>
    <form method="post">
        <div class="mb-3"><label class="form-label">Assignment (optional)</label>
            <select name="assignment_id" class="form-select"><option value="">-- None --</option>
            <?php foreach ($assignments as $a): ?><option value="<?= (int)$a['id'] ?>"><?= htmlspecialchars($a['title']) ?> (<?= htmlspecialchars($a['assignment_date']) ?>)</option><?php endforeach; ?></select>
        </div>
        <div class="mb-3"><label class="form-label">Subject</label><input name="subject" class="form-control" required></div>
        <div class="mb-3"><label class="form-label">Message</label><textarea name="message" class="form-control" rows="5" required></textarea></div>
        <button class="btn btn-primary">Send Request</button>
    </form>
  </main>
 </div>
</div>
</body></html>