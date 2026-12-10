<?php
session_start();
require '../includes/config.php';
require '../includes/auth.php';
checkAdminAccess();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$source = $_POST['source'] ?? 'donation';
	$movement = $_POST['movement_type'] ?? 'in';
	$itemType = $_POST['item_type'] ?? 'other';
	$quantity = max(1, intval($_POST['quantity'] ?? 1));
	$notes = trim($_POST['notes'] ?? '');
	$pdo->prepare("INSERT INTO inventory_movements (source, movement_type, item_type, quantity, notes) VALUES (?, ?, ?, ?, ?)")->execute([$source, $movement, $itemType, $quantity, $notes]);
	header('Location: inventory.php');
	exit();
}

$rows = $pdo->query("SELECT * FROM inventory_movements ORDER BY created_at DESC LIMIT 200")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Inventory | Admin</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
	<?php include '../includes/navbar.php'; ?>
	<div class="container py-4">
		<div class="d-flex justify-content-between mb-3">
			<h3>Inventory</h3>
			<a href="dashboard.php" class="btn btn-outline-secondary">Back</a>
		</div>
		<div class="card mb-4">
			<div class="card-header">Add Movement</div>
			<div class="card-body">
				<form method="POST" class="row g-2">
					<div class="col-md-2">
						<label class="form-label">Source</label>
						<select name="source" class="form-select">
							<option value="donation">Donation</option>
							<option value="purchase">Purchase</option>
							<option value="adjustment">Adjustment</option>
						</select>
					</div>
					<div class="col-md-2">
						<label class="form-label">Movement</label>
						<select name="movement_type" class="form-select">
							<option value="in">In</option>
							<option value="out">Out</option>
						</select>
					</div>
					<div class="col-md-3">
						<label class="form-label">Item</label>
						<select name="item_type" class="form-select">
							<option value="food">Food</option>
							<option value="medicine">Medicine</option>
							<option value="clothing">Clothing</option>
							<option value="other">Other</option>
						</select>
					</div>
					<div class="col-md-2">
						<label class="form-label">Quantity</label>
						<input type="number" min="1" name="quantity" class="form-control" value="1">
					</div>
					<div class="col-md-3">
						<label class="form-label">Notes</label>
						<input name="notes" class="form-control" placeholder="Notes (optional)">
					</div>
					<div class="col-md-2">
						<label class="form-label d-block">&nbsp;</label>
						<button class="btn btn-primary w-100">Add</button>
					</div>
				</form>
			</div>
		</div>

		<div class="card">
			<div class="card-header">Recent Movements</div>
			<div class="card-body">
				<div class="table-responsive">
					<table class="table table-striped">
						<thead><tr><th>ID</th><th>Source</th><th>Movement</th><th>Item</th><th>Quantity</th><th>When</th></tr></thead>
						<tbody>
							<?php foreach ($rows as $r): ?>
							<tr>
								<td><?= (int)$r['id'] ?></td>
								<td><?= htmlspecialchars($r['source']) ?></td>
								<td><?= htmlspecialchars($r['movement_type']) ?></td>
								<td><?= htmlspecialchars($r['item_type']) ?></td>
								<td><?= (int)$r['quantity'] ?></td>
								<td><?= date('M j, Y g:i A', strtotime($r['created_at'])) ?></td>
							</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>
	</div>
	
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
