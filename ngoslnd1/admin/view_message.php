<?php
session_start();
require '../includes/config.php';
require '../includes/auth.php';

// Verify admin access
checkAdminAccess();

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = "Invalid message ID.";
    header("Location: communication_hub.php");
    exit();
}

$messageId = $_GET['id'];
$adminId = $_SESSION['user_id'];

try {
    // Get message details with sender and recipient info
    $stmt = $pdo->prepare("
        SELECT m.*, 
               sender.name as sender_name, 
               sender.email as sender_email,
               sender.role as sender_role,
               recipient.name as recipient_name,
               recipient.email as recipient_email,
               recipient.role as recipient_role,
               admin.name as assigned_admin_name
        FROM messages m
        LEFT JOIN users sender ON m.sender_id = sender.id
        LEFT JOIN users recipient ON m.recipient_id = recipient.id
        LEFT JOIN users admin ON m.admin_id = admin.id
        WHERE m.id = ?
    ");
    $stmt->execute([$messageId]);
    $message = $stmt->fetch();
    
    if (!$message) {
        $_SESSION['error'] = "Message not found.";
        header("Location: communication_hub.php");
        exit();
    }
    
    // Mark as read if current admin is assigned
    if ($message['admin_id'] == $adminId && $message['status'] == 'unread') {
        $updateStmt = $pdo->prepare("UPDATE messages SET status = 'read', updated_at = NOW() WHERE id = ?");
        $updateStmt->execute([$messageId]);
        $message['status'] = 'read';
    }
    
    // Get message thread (replies)
    $repliesStmt = $pdo->prepare("
        SELECT m.*, u.name as sender_name, u.role as sender_role
        FROM messages m
        JOIN users u ON m.sender_id = u.id
        WHERE m.parent_message_id = ? OR m.id = ?
        ORDER BY m.created_at ASC
    ");
    $repliesStmt->execute([$messageId, $messageId]);
    $messageThread = $repliesStmt->fetchAll();

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Message | Toumai NGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .message-header {
            background-color: #f8f9fa;
            border-left: 4px solid #0d6efd;
            padding: 1rem;
        }
        .message-body {
            background-color: white;
            border: 1px solid #dee2e6;
            border-radius: 0.375rem;
            padding: 1.5rem;
        }
        .reply-section {
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 0.375rem;
            padding: 1.5rem;
        }
        .message-thread {
            max-height: 400px;
            overflow-y: auto;
        }
        .message-bubble {
            border-radius: 1rem;
            padding: 1rem;
            margin-bottom: 1rem;
            max-width: 80%;
        }
        .message-incoming {
            background-color: #e9ecef;
            border-bottom-left-radius: 0.25rem;
        }
        .message-outgoing {
            background-color: #d1e7ff;
            border-bottom-right-radius: 0.25rem;
            margin-left: auto;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-2 d-none d-md-block sidebar py-3" style="background: #212529; min-height: 100vh;">
                <div class="text-center mb-4">
                    <h4 class="text-white">Toumai NGO</h4>
                    <p class="text-muted small">Admin Panel</p>
                </div>
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            <i class="bi bi-speedometer2 me-2"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="communication_hub.php">
                            <i class="bi bi-arrow-left me-2"></i> Back to Hub
                        </a>
                    </li>
                    <li class="nav-item mt-3">
                        <a class="nav-link" href="../logout.php">
                            <i class="bi bi-box-arrow-right me-2"></i> Logout
                        </a>
                    </li>
                </ul>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1 class="h2">Message Details</h1>
                    <div>
                        <span class="badge bg-<?= getStatusBadge($message['status']) ?> me-2">
                            <?= ucfirst($message['status']) ?>
                        </span>
                        <a href="communication_hub.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Back
                        </a>
                    </div>
                </div>

                <!-- Message Header -->
                <div class="card mb-4">
                    <div class="card-header message-header">
                        <div class="row">
                            <div class="col-md-6">
                                <h5 class="card-title mb-1"><?= htmlspecialchars($message['subject']) ?></h5>
                                <p class="text-muted mb-0">
                                    From: <strong><?= htmlspecialchars($message['sender_name']) ?></strong>
                                    <span class="badge bg-secondary ms-2"><?= ucfirst($message['sender_role']) ?></span>
                                </p>
                                <?php if ($message['recipient_name']): ?>
                                <p class="text-muted mb-0">
                                    To: <strong><?= htmlspecialchars($message['recipient_name']) ?></strong>
                                    <span class="badge bg-secondary ms-2"><?= ucfirst($message['recipient_role']) ?></span>
                                </p>
                                <?php elseif ($message['recipient_type'] === 'all'): ?>
                                <p class="text-muted mb-0">To: <strong>All Users</strong></p>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6 text-md-end">
                                <p class="text-muted mb-1">
                                    <small>Received: <?= date('M j, Y g:i A', strtotime($message['created_at'])) ?></small>
                                </p>
                                <?php if ($message['assigned_admin_name']): ?>
                                <p class="text-muted mb-0">
                                    <small>Assigned to: <?= htmlspecialchars($message['assigned_admin_name']) ?></small>
                                </p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Message Body -->
                    <div class="card-body message-body">
                        <div class="message-content">
                            <?= nl2br(htmlspecialchars($message['message'])) ?>
                        </div>
                    </div>
                </div>

                <!-- Message Thread (Replies) -->
                <?php if (count($messageThread) > 1): ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <h6 class="mb-0"><i class="bi bi-chat-dots me-2"></i>Message Thread</h6>
                    </div>
                    <div class="card-body message-thread">
                        <?php foreach ($messageThread as $threadMessage): ?>
                            <?php if ($threadMessage['id'] != $messageId): ?>
                            <div class="d-flex mb-3 <?= $threadMessage['sender_id'] == $adminId ? 'justify-content-end' : '' ?>">
                                <div class="message-bubble <?= $threadMessage['sender_id'] == $adminId ? 'message-outgoing' : 'message-incoming' ?>">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <strong><?= htmlspecialchars($threadMessage['sender_name']) ?></strong>
                                        <small class="text-muted"><?= date('M j, g:i A', strtotime($threadMessage['created_at'])) ?></small>
                                    </div>
                                    <p class="mb-0"><?= nl2br(htmlspecialchars($threadMessage['message'])) ?></p>
                                </div>
                            </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Reply Section -->
                <div class="card reply-section">
                    <div class="card-header">
                        <h6 class="mb-0"><i class="bi bi-reply me-2"></i>Reply to Message</h6>
                    </div>
                    <div class="card-body">
                        <form action="send-reply.php" method="POST">
                            <input type="hidden" name="parent_message_id" value="<?= $message['id'] ?>">
                            <input type="hidden" name="recipient_id" value="<?= $message['sender_id'] ?>">
                            
                            <div class="mb-3">
                                <label class="form-label">Subject</label>
                                <input type="text" class="form-control" name="subject" value="Re: <?= htmlspecialchars($message['subject']) ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Your Response</label>
                                <textarea class="form-control" name="message" rows="5" placeholder="Type your response here..." required></textarea>
                            </div>
                            
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <button type="submit" class="btn btn-primary me-2">
                                        <i class="bi bi-send"></i> Send Reply
                                    </button>
                                    <button type="button" class="btn btn-success" onclick="markAsResolved(<?= $message['id'] ?>)">
                                        <i class="bi bi-check-circle"></i> Mark as Resolved
                                    </button>
                                </div>
                                
                                <?php if ($message['admin_id'] == $adminId || $message['admin_id'] === null): ?>
                                <div>
                                    <?php if ($message['admin_id'] === null): ?>
                                        <a href="assign_message.php?id=<?= $message['id'] ?>" class="btn btn-warning">
                                            <i class="bi bi-person-check"></i> Assign to Me
                                        </a>
                                    <?php endif; ?>
                                    
                                    <?php if ($message['status'] != 'resolved'): ?>
                                        <a href="update-status.php?id=<?= $message['id'] ?>&status=in_progress" class="btn btn-info">
                                            <i class="bi bi-arrow-repeat"></i> In Progress
                                        </a>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function markAsResolved(messageId) {
            if (confirm('Are you sure you want to mark this message as resolved?')) {
                window.location.href = 'update-status.php?id=' + messageId + '&status=resolved';
            }
        }
    </script>
</body>
</html>

<?php
function getStatusBadge($status) {
    switch ($status) {
        case 'unread': return 'warning';
        case 'read': return 'info';
        case 'in_progress': return 'primary';
        case 'resolved': return 'success';
        default: return 'secondary';
    }
}
?>