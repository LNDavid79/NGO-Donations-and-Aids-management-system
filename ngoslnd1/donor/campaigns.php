<?php
session_start();
require '../includes/config.php';
require '../includes/auth.php';
require '../includes/functions.php';

if ($_SESSION['role'] !== 'donor') {
	header("Location: ../login.php");
	exit();
}

$campaigns = getActiveCampaigns();
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Campaigns | Toumai NGO</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
	<?php include '../includes/navbar.php'; ?>
	<div class="container-fluid py-4">
		<div class="row">
			<div class="col-lg-3 mb-4">
				<?php include 'donor_sidebar.php'; ?>
			</div>
			<div class="col-lg-9">
				<div class="card shadow-sm">
					<div class="card-header bg-primary text-white">
						<h5 class="mb-0">Active Campaigns</h5>
					</div>
					<div class="card-body">
						<?php if (empty($campaigns)): ?>
							<div class="alert alert-info">No active campaigns at the moment.</div>
						<?php else: ?>
							<div class="row g-3">
								<?php foreach ($campaigns as $c): ?>
								<div class="col-md-6">
									<div class="card h-100">
										<div class="card-body">
											<h5 class="card-title mb-1"><?= htmlspecialchars($c['name']) ?></h5>
											<small class="text-muted"><?= date('M j, Y', strtotime($c['start_date'])) ?> - <?= date('M j, Y', strtotime($c['end_date'])) ?></small>
											<p class="mt-2 mb-2"><?= nl2br(htmlspecialchars($c['description'])) ?></p>
											<a href="dashboard.php" class="btn btn-sm btn-outline-primary">Donate</a>
										</div>
									</div>
								</div>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div>
	</div>
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 