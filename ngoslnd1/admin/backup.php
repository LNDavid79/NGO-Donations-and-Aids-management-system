<?php
session_start();
require '../includes/config.php';
require '../includes/auth.php';
checkAdminAccess();

$message = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$action = $_POST['action'] ?? '';
	$backupDir = __DIR__ . '/../backups';
	if (!is_dir($backupDir)) { mkdir($backupDir, 0755, true); }
	$filename = $backupDir . '/toumai_' . date('Ymd_His') . '.sql';
	if ($action === 'backup') {
		// Adjust paths for XAMPP Windows as needed
		$cmd = '"' . (getenv('MYSQL_BIN') ?: 'C:\\xampp\\mysql\\bin\\mysqldump.exe') . '" --user=root --password= --host=localhost toumai > "' . $filename . '"';
		shell_exec($cmd);
		$message = 'Backup created: ' . basename($filename);
	}
	if ($action === 'restore' && isset($_FILES['sql_file']) && $_FILES['sql_file']['error'] === UPLOAD_ERR_OK) {
		$uploaded = $backupDir . '/' . basename($_FILES['sql_file']['name']);
		move_uploaded_file($_FILES['sql_file']['tmp_name'], $uploaded);
		$cmd = '"' . (getenv('MYSQL_BIN') ?: 'C:\\xampp\\mysql\\bin\\mysql.exe') . '" --user=root --password= --host=localhost toumai < "' . $uploaded . '"';
		shell_exec($cmd);
		$message = 'Restore completed from: ' . basename($uploaded);
	}
}

$existing = glob(__DIR__ . '/../backups/*.sql') ?: [];
rsort($existing);
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Backup & Restore | Admin</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<style>
	.container{
		margin: 80px;
	}
</style>
<body>
	<?php include '../includes/navbar.php'; ?>
	<div class="container py-4">
		<div class="d-flex justify-content-between mb-3">
			<h3>Backup & Restore</h3>
			<a href="dashboard.php" class="btn btn-outline-secondary">Back</a>
		</div>
		<?php if ($message): ?><div class="alert alert-info"><?= htmlspecialchars($message) ?></div><?php endif; ?>
		<div class="card mb-4">
			<div class="card-header">Create Backup</div>
			<div class="card-body">
				<form method="POST">
					<input type="hidden" name="action" value="backup">
					<button class="btn btn-primary">Create Backup</button>
				</form>
				<small class="text-muted d-block mt-2">Ensure MySQL bin path is correct. You can set env var MYSQL_BIN to override default XAMPP path.</small>
			</div>
		</div>
		<div class="card mb-4">
			<div class="card-header">Restore</div>
			<div class="card-body">
				<form method="POST" enctype="multipart/form-data" class="row g-2">
					<input type="hidden" name="action" value="restore">
					<div class="col-md-6"><input type="file" name="sql_file" accept=".sql" class="form-control" required></div>
					<div class="col-md-2"><button class="btn btn-danger w-100">Restore</button></div>
				</form>
			</div>
		</div>
		<div class="card">
			<div class="card-header">Existing Backups</div>
			<div class="card-body">
				<ul class="list-group">
					<?php foreach ($existing as $file): ?>
					<li class="list-group-item d-flex justify-content-between"><span><?= htmlspecialchars(basename($file)) ?></span><span><?= date('M j, Y g:i A', filemtime($file)) ?></span></li>
					<?php endforeach; ?>
				</ul>
			</div>
		</div>
	</div>
	
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
