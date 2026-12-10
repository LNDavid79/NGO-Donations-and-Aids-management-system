<?php
session_start();
require '../includes/config.php';
require '../includes/auth.php';
require '../includes/functions.php';
if ($_SESSION['role'] !== 'field_officer') { header('Location: ../login.php'); exit(); }

$success = null; $errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$taskId = intval($_POST['task_id'] ?? 0);
	$note = trim($_POST['note'] ?? '');
	$progress = strlen($_POST['progress'] ?? '') ? max(0, min(100, intval($_POST['progress']))) : null;
	$images = [];
	if (!empty($_FILES['images']['name'][0])) {
		$dir = '../assets/uploads/tasks/'; if (!is_dir($dir)) mkdir($dir,0755,true);
		for ($i=0; $i<count($_FILES['images']['name']); $i++) {
			if ($_FILES['images']['error'][$i] === UPLOAD_ERR_OK) {
				$ext = pathinfo($_FILES['images']['name'][$i], PATHINFO_EXTENSION);
				$path = $dir . 'task_' . $taskId . '_' . time() . '_' . $i . '.' . $ext;
				if (move_uploaded_file($_FILES['images']['tmp_name'][$i], $path)) { $images[] = substr($path, 3); }
			}
		}
	}
	if ($taskId > 0 && $note !== '' && addTaskUpdate($taskId, $_SESSION['user_id'], $note, $progress, $images)) {
		$success = 'Update posted.';
	} else {
		$errors[] = 'Could not post update.';
	}
}

$tasks = getMyTasks($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Tasks | Field</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
	<div class="container py-4">
		<div class="d-flex justify-content-between mb-3">
			<h3>My Tasks</h3>
			<a href="dashboard.php" class="btn btn-outline-secondary">Back</a>
		</div>
		<?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
		<?php if ($errors): ?><div class="alert alert-danger"><?= htmlspecialchars(implode('\n', $errors)) ?></div><?php endif; ?>
		<div class="accordion" id="tasks">
			<?php foreach ($tasks as $t): ?>
			<div class="accordion-item">
				<h2 class="accordion-header" id="h<?= (int)$t['id'] ?>">
					<button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#c<?= (int)$t['id'] ?>">
						#<?= (int)$t['id'] ?> • <?= htmlspecialchars($t['title']) ?> (<?= htmlspecialchars($t['status']) ?>)
					</button>
				</h2>
				<div id="c<?= (int)$t['id'] ?>" class="accordion-collapse collapse" data-bs-parent="#tasks">
					<div class="accordion-body">
						<p><?= nl2br(htmlspecialchars($t['description'])) ?></p>
						<form method="POST" enctype="multipart/form-data" class="row g-2">
							<input type="hidden" name="task_id" value="<?= (int)$t['id'] ?>">
							<div class="col-md-8"><label class="form-label">Note</label><input name="note" class="form-control" required></div>
							<div class="col-md-2"><label class="form-label">Progress %</label><input type="number" name="progress" min="0" max="100" class="form-control"></div>
							<div class="col-md-12"><label class="form-label">Images</label><input type="file" name="images[]" class="form-control" multiple></div>
							<div class="col-md-2"><label class="form-label d-block">&nbsp;</label><button class="btn btn-primary w-100">Post</button></div>
						</form>
					</div>
				</div>
			</div>
			<?php endforeach; ?>
		</div>
	</div>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
