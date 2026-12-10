<?php
session_start();
require '../includes/config.php';
require '../includes/auth.php';
checkAdminAccess();

$success = null; $errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$action = $_POST['action'] ?? '';
	
	if ($action === 'create') {
		$title = trim($_POST['title'] ?? '');
		$description = trim($_POST['description'] ?? '');
		$assignedTo = intval($_POST['assigned_to'] ?? 0);
		$dueDate = $_POST['due_date'] ?? null;
		
		if ($title !== '' && $assignedTo > 0) {
			$stmt = $pdo->prepare("INSERT INTO field_tasks (title, description, assigned_to, due_date, created_by) VALUES (?, ?, ?, ?, ?)");
			if ($stmt->execute([$title, $description, $assignedTo, $dueDate, $_SESSION['user_id']])) {
				$success = 'Task assigned successfully.';
			} else {
				$errors[] = 'Could not assign task.';
			}
		} else {
			$errors[] = 'Please provide title and assignee.';
		}
	}
}

$fieldAgents = $pdo->query("SELECT id, name FROM users WHERE role='field_officer' ORDER BY name")->fetchAll();
$allTasks = $pdo->query("SELECT t.*, u.name as assigned_to_name, c.name as created_by_name FROM field_tasks t JOIN users u ON u.id = t.assigned_to LEFT JOIN users c ON c.id = t.created_by ORDER BY t.created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Field Tasks | Admin</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
</head>
  <style>
	.ln{
	margin: auto;
	}
	#lnd{
		margin-left: 150px;

	}
	.row{
		margin-top: 40px;
	}
  </style>
<body>
	<div>
		<?php include "../includes/navbar.php" ?>
	</div>
	<div class="container-fluid">
		<div class="row">
			 <div id="lnd">
               <a href="dashboard.php" class="btn btn-outline-secondary m-1 mb-4 ">
                   <i class="bi bi-arrow-left me-1"></i> Back to Dashboard
                </a>
            </div>
			<div class="ln col-lg-9">
				<div class="d-flex justify-content-between mb-3">
					<h3>Field Tasks</h3>
					<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#assignTaskModal">
						<i class="bi bi-plus-circle me-2"></i>Assign Task
					</button>
				</div>
				
				<?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
				<?php if ($errors): ?><div class="alert alert-danger"><?= htmlspecialchars(implode('\n', $errors)) ?></div><?php endif; ?>
				
				<div class="card">
					<div class="card-header">
						<h5 class="mb-0">All Tasks</h5>
					</div>
					<div class="card-body">
						<div class="table-responsive">
							<table class="table table-striped">
								<thead>
									<tr>
										<th>ID</th>
										<th>Title</th>
										<th>Assigned To</th>
										<th>Status</th>
										<th>Due Date</th>
										<th>Created</th>
										<th>Actions</th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ($allTasks as $task): ?>
									<tr>
										<td><?= (int)$task['id'] ?></td>
										<td>
											<strong><?= htmlspecialchars($task['title']) ?></strong>
											<?php if (!empty($task['description'])): ?>
												<br><small class="text-muted"><?= htmlspecialchars(substr($task['description'], 0, 50)) ?>...</small>
											<?php endif; ?>
										</td>
										<td><?= htmlspecialchars($task['assigned_to_name']) ?></td>
										<td>
											<span class="badge bg-<?= 
												$task['status'] === 'completed' ? 'success' : 
												($task['status'] === 'in_progress' ? 'warning' : 
												($task['status'] === 'blocked' ? 'danger' : 'secondary')) 
											?>">
												<?= htmlspecialchars(ucfirst(str_replace('_', ' ', $task['status']))) ?>
											</span>
										</td>
										<td>
											<?= $task['due_date'] ? date('M j, Y', strtotime($task['due_date'])) : 'No due date' ?>
										</td>
										<td><?= date('M j, Y', strtotime($task['created_at'])) ?></td>
										<td>
											<button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#taskDetailsModal<?= (int)$task['id'] ?>">
												View Details
											</button>
										</td>
									</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
	
	<!-- Assign Task Modal -->
	<div class="modal fade" id="assignTaskModal" tabindex="-1">
		<div class="modal-dialog">
			<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title">Assign Task</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
				</div>
				<form method="POST">
					<div class="modal-body">
						<input type="hidden" name="action" value="create">
						<div class="mb-3">
							<label class="form-label">Task Title</label>
							<input name="title" class="form-control" required>
						</div>
						<div class="mb-3">
							<label class="form-label">Description</label>
							<textarea name="description" class="form-control" rows="3"></textarea>
						</div>
						<div class="mb-3">
							<label class="form-label">Assign To</label>
							<select name="assigned_to" class="form-select" required>
								<option value="">Select Field Agent</option>
								<?php foreach ($fieldAgents as $agent): ?>
								<option value="<?= (int)$agent['id'] ?>"><?= htmlspecialchars($agent['name']) ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="mb-3">
							<label class="form-label">Due Date (optional)</label>
							<input type="date" name="due_date" class="form-control">
						</div>
					</div>
					<div class="modal-footer">
						<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
						<button type="submit" class="btn btn-primary">Assign Task</button>
					</div>
				</form>
			</div>
		</div>
	</div>
	
	<!-- Task Details Modals -->
	<?php foreach ($allTasks as $task): ?>
	<div class="modal fade" id="taskDetailsModal<?= (int)$task['id'] ?>" tabindex="-1">
		<div class="modal-dialog modal-lg">
			<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title">Task #<?= (int)$task['id'] ?> Details</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
				</div>
				<div class="modal-body">
					<h6><?= htmlspecialchars($task['title']) ?></h6>
					<p><?= nl2br(htmlspecialchars($task['description'])) ?></p>
					
					<div class="row mb-3">
						<div class="col-md-6">
							<strong>Assigned to:</strong> <?= htmlspecialchars($task['assigned_to_name']) ?>
						</div>
						<div class="col-md-6">
							<strong>Status:</strong> 
							<span class="badge bg-<?= 
								$task['status'] === 'completed' ? 'success' : 
								($task['status'] === 'in_progress' ? 'warning' : 
								($task['status'] === 'blocked' ? 'danger' : 'secondary')) 
							?>">
								<?= htmlspecialchars(ucfirst(str_replace('_', ' ', $task['status']))) ?>
							</span>
						</div>
					</div>
					
					<?php
					$updates = $pdo->prepare("SELECT u.*, u2.name as updater_name FROM field_task_updates u JOIN users u2 ON u2.id = u.updater_id WHERE u.task_id = ? ORDER BY u.created_at DESC");
					$updates->execute([$task['id']]);
					$taskUpdates = $updates->fetchAll();
					?>
					
					<h6>Updates</h6>
					<?php if (empty($taskUpdates)): ?>
						<p class="text-muted">No updates yet.</p>
					<?php else: ?>
						<div class="list-group">
							<?php foreach ($taskUpdates as $update): ?>
							<div class="list-group-item">
								<div class="d-flex justify-content-between">
									<strong><?= htmlspecialchars($update['updater_name']) ?></strong>
									<small><?= date('M j, Y g:i A', strtotime($update['created_at'])) ?></small>
								</div>
								<p class="mb-1"><?= nl2br(htmlspecialchars($update['note'])) ?></p>
								<?php if ($update['progress_percent']): ?>
									<small class="text-muted">Progress: <?= (int)$update['progress_percent'] ?>%</small>
								<?php endif; ?>
							</div>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
				</div>
			</div>
		</div>
	</div>

	<?php endforeach; ?>
	
	
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
