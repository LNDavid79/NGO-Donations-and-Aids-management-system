<?php
session_start();
require '../includes/config.php';
require '../includes/auth.php';
if ($_SESSION['role'] !== 'field_officer') { header('Location: ../login.php'); exit(); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Field Dashboard</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
	<div class="container py-4">
		<h3 class="mb-3">Field Agent Dashboard</h3>
		<div class="row g-3">
			<div class="col-md-3"><a class="btn btn-outline-primary w-100" href="beneficiaries.php"><i class="bi bi-people me-1"></i> Beneficiaries</a></div>
			<div class="col-md-3"><a class="btn btn-outline-primary w-100" href="distributions.php"><i class="bi bi-box-arrow-down me-1"></i> Distributions</a></div>
			<div class="col-md-3"><a class="btn btn-outline-primary w-100" href="tasks.php"><i class="bi bi-list-check me-1"></i> Tasks</a></div>
			<div class="col-md-3"><a class="btn btn-outline-primary w-100" href="issues.php"><i class="bi bi-exclamation-triangle me-1"></i> Issues</a></div>
			<div class="col-md-3"><a class="btn btn-outline-primary w-100" href="inventory.php"><i class="bi bi-box-seam me-1"></i> Inventory</a></div>
			<div class="col-md-3"><a class="btn btn-outline-primary w-100" href="sync.php"><i class="bi bi-cloud-upload me-1"></i> Offline Sync</a></div>
		</div>
	</div>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
