<?php
session_start();
require 'includes/config.php';
require 'includes/auth.php';
require 'includes/functions.php';

if (!isLoggedIn()) {
	header('Location: login.php');
	exit();
}

$success = null; $errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$action = $_POST['action'] ?? '';
	
	if ($action === 'mark_read') {
		$notificationId = intval($_POST['notification_id'] ?? 0);
		if ($notificationId > 0) {
			markNotificationAsRead($notificationId, $_SESSION['user_id']);
			$success = 'Notification marked as read.';
		}
	} elseif ($action === 'mark_all_read') {
		markAllNotificationsAsRead($_SESSION['user_id']);
		$success = 'All notifications marked as read.';
	} elseif ($action === 'update_preferences') {
		$preferences = [
			'email_notifications' => isset($_POST['email_notifications']),
			'in_app_notifications' => isset($_POST['in_app_notifications']),
			'sms_notifications' => isset($_POST['sms_notifications']),
			'notification_types' => $_POST['notification_types'] ?? ['info', 'warning', 'success', 'error', 'urgent']
		];
		if (updateNotificationPreferences($_SESSION['user_id'], $preferences)) {
			$success = 'Preferences updated successfully.';
		} else {
			$errors[] = 'Could not update preferences.';
		}
	}
}

$notifications = getUserNotifications($_SESSION['user_id']);
$unreadCount = getUnreadNotificationCount($_SESSION['user_id']);
$preferences = getUserNotificationPreferences($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Notifications | Toumai NGO</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
	<?php include 'includes/navbar.php'; ?>
	
	<div class="container py-4">
		<div class="d-flex justify-content-between align-items-center mb-4">
			<h3>
				<i class="bi bi-bell me-2"></i>Notifications
				<?php if ($unreadCount > 0): ?>
					<span class="badge bg-danger ms-2"><?= $unreadCount ?></span>
				<?php endif; ?>
			</h3>
			<div>
				<?php if ($unreadCount > 0): ?>
				<form method="POST" class="d-inline">
					<input type="hidden" name="action" value="mark_all_read">
					<button type="submit" class="btn btn-outline-secondary btn-sm">
						<i class="bi bi-check-all me-1"></i>Mark All Read
					</button>
				</form>
				<?php endif; ?>
				<button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#preferencesModal">
					<i class="bi bi-gear me-1"></i>Preferences
				</button>
			</div>
		</div>
		
		<?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
		<?php if ($errors): ?><div class="alert alert-danger"><?= htmlspecialchars(implode('\n', $errors)) ?></div><?php endif; ?>
		
		<div class="row">
			<div class="col-lg-8">
				<div class="card">
					<div class="card-header">
						<h5 class="mb-0">Your Notifications</h5>
					</div>
					<div class="card-body">
						<?php if (empty($notifications)): ?>
							<div class="text-center py-4">
								<i class="bi bi-bell-slash text-muted" style="font-size: 3rem;"></i>
								<p class="text-muted mt-2">No notifications yet.</p>
							</div>
						<?php else: ?>
							<div class="list-group list-group-flush">
								<?php foreach ($notifications as $notif): ?>
								<div class="list-group-item <?= !$notif['is_read'] ? 'list-group-item-primary' : '' ?>">
									<div class="d-flex justify-content-between align-items-start">
										<div class="flex-grow-1">
											<div class="d-flex align-items-center mb-1">
												<h6 class="mb-0"><?= htmlspecialchars($notif['title']) ?></h6>
												<?php if (!$notif['is_read']): ?>
													<span class="badge bg-primary ms-2">New</span>
												<?php endif; ?>
											</div>
											<p class="mb-1"><?= nl2br(htmlspecialchars($notif['message'])) ?></p>
											<small class="text-muted">
												From: <?= htmlspecialchars($notif['sender_name'] ?? 'System') ?> • 
												<?= date('M j, Y g:i A', strtotime($notif['created_at'])) ?>
											</small>
										</div>
										<div class="d-flex flex-column align-items-end">
											<span class="badge bg-<?= 
												$notif['type'] === 'urgent' ? 'danger' : 
												($notif['type'] === 'warning' ? 'warning' : 
												($notif['type'] === 'success' ? 'success' : 
												($notif['type'] === 'error' ? 'danger' : 'info'))) 
											?> mb-2">
												<?= htmlspecialchars(ucfirst($notif['type'])) ?>
											</span>
											<?php if (!$notif['is_read']): ?>
											<form method="POST" class="d-inline">
												<input type="hidden" name="action" value="mark_read">
												<input type="hidden" name="notification_id" value="<?= (int)$notif['id'] ?>">
												<button type="submit" class="btn btn-sm btn-outline-secondary">
													<i class="bi bi-check"></i>
												</button>
											</form>
											<?php endif; ?>
										</div>
									</div>
								</div>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>
				</div>
			</div>
			
			<div class="col-lg-4">
				<div class="card">
					<div class="card-header">
						<h5 class="mb-0">Notification Summary</h5>
					</div>
					<div class="card-body">
						<div class="d-flex justify-content-between mb-2">
							<span>Total Notifications:</span>
							<strong><?= count($notifications) ?></strong>
						</div>
						<div class="d-flex justify-content-between mb-2">
							<span>Unread:</span>
							<strong class="text-danger"><?= $unreadCount ?></strong>
						</div>
						<div class="d-flex justify-content-between mb-2">
							<span>Read:</span>
							<strong class="text-success"><?= count($notifications) - $unreadCount ?></strong>
						</div>
						<hr>
						<div class="d-flex justify-content-between mb-2">
							<span>Email Notifications:</span>
							<span class="badge bg-<?= $preferences['email_notifications'] ? 'success' : 'secondary' ?>">
								<?= $preferences['email_notifications'] ? 'On' : 'Off' ?>
							</span>
						</div>
						<div class="d-flex justify-content-between">
							<span>In-App Notifications:</span>
							<span class="badge bg-<?= $preferences['in_app_notifications'] ? 'success' : 'secondary' ?>">
								<?= $preferences['in_app_notifications'] ? 'On' : 'Off' ?>
							</span>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
	
	<!-- Preferences Modal -->
	<div class="modal fade" id="preferencesModal" tabindex="-1">
		<div class="modal-dialog">
			<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title">Notification Preferences</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
				</div>
				<form method="POST">
					<div class="modal-body">
						<input type="hidden" name="action" value="update_preferences">
						
						<h6>Notification Channels</h6>
						<div class="mb-3">
							<div class="form-check">
								<input class="form-check-input" type="checkbox" name="email_notifications" id="email_notifications" <?= $preferences['email_notifications'] ? 'checked' : '' ?>>
								<label class="form-check-label" for="email_notifications">
									Email Notifications
								</label>
							</div>
							<div class="form-check">
								<input class="form-check-input" type="checkbox" name="in_app_notifications" id="in_app_notifications" <?= $preferences['in_app_notifications'] ? 'checked' : '' ?>>
								<label class="form-check-label" for="in_app_notifications">
									In-App Notifications
								</label>
							</div>
							<div class="form-check">
								<input class="form-check-input" type="checkbox" name="sms_notifications" id="sms_notifications" <?= $preferences['sms_notifications'] ? 'checked' : '' ?>>
								<label class="form-check-label" for="sms_notifications">
									SMS Notifications
								</label>
							</div>
						</div>
						
						<h6>Notification Types</h6>
						<div class="mb-3">
							<?php 
							$types = json_decode($preferences['notification_types'], true) ?: ['info', 'warning', 'success', 'error', 'urgent'];
							$allTypes = ['info', 'warning', 'success', 'error', 'urgent'];
							?>
							<?php foreach ($allTypes as $type): ?>
							<div class="form-check">
								<input class="form-check-input" type="checkbox" name="notification_types[]" value="<?= $type ?>" id="type_<?= $type ?>" <?= in_array($type, $types) ? 'checked' : '' ?>>
								<label class="form-check-label" for="type_<?= $type ?>">
									<?= ucfirst($type) ?> Notifications
								</label>
							</div>
							<?php endforeach; ?>
						</div>
					</div>
					<div class="modal-footer">
						<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
						<button type="submit" class="btn btn-primary">Save Preferences</button>
					</div>
				</form>
			</div>
		</div>
	</div>
	
	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
