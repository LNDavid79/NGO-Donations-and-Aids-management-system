<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/auth.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'volunteer') {
    header('Location: ../login.php');
    exit();
}

$volunteer_id = $_SESSION['user_id'];
$volunteer_name = $_SESSION['name'];

// Get messages for the volunteer
try {
    // Get received messages
    $stmt = $pdo->prepare("
        SELECT m.*, u.name as sender_name, u.role as sender_role
        FROM messages m
        JOIN users u ON m.sender_id = u.id
        WHERE m.recipient_id = ? 
        AND m.recipient_type = 'specific'
        ORDER BY m.created_at DESC
    ");
    $stmt->execute([$volunteer_id]);
    $received_messages = $stmt->fetchAll();

    // Get sent messages
    $stmt = $pdo->prepare("
        SELECT m.*, u.name as recipient_name, u.role as recipient_role
        FROM messages m
        JOIN users u ON m.recipient_id = u.id
        WHERE m.sender_id = ?
        AND m.recipient_type = 'specific'
        ORDER BY m.created_at DESC
    ");
    $stmt->execute([$volunteer_id]);
    $sent_messages = $stmt->fetchAll();

    // Get unread count
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as unread_count
        FROM messages 
        WHERE recipient_id = ? 
        AND recipient_type = 'specific'
        AND status = 'unread'
    ");
    $stmt->execute([$volunteer_id]);
    $unread_count = $stmt->fetchColumn();

} catch (Exception $e) {
    error_log("Messages error: " . $e->getMessage());
    $received_messages = [];
    $sent_messages = [];
    $unread_count = 0;
}

// Handle message actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['mark_as_read'])) {
        $message_id = $_POST['message_id'];
        try {
            $stmt = $pdo->prepare("UPDATE messages SET status = 'read' WHERE id = ? AND recipient_id = ?");
            $stmt->execute([$message_id, $volunteer_id]);
            $_SESSION['success_message'] = "Message marked as read!";
            header("Location: messages.php");
            exit();
        } catch (Exception $e) {
            $_SESSION['error_message'] = "Error updating message: " . $e->getMessage();
        }
    }

    if (isset($_POST['delete_message'])) {
        $message_id = $_POST['message_id'];
        try {
            $stmt = $pdo->prepare("DELETE FROM messages WHERE id = ? AND (sender_id = ? OR recipient_id = ?)");
            $stmt->execute([$message_id, $volunteer_id, $volunteer_id]);
            $_SESSION['success_message'] = "Message deleted!";
            header("Location: messages.php");
            exit();
        } catch (Exception $e) {
            $_SESSION['error_message'] = "Error deleting message: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages | TOUMAI NGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .message-card {
            border-left: 4px solid;
            transition: all 0.3s ease;
        }
        .message-unread {
            border-left-color: #0d6efd;
            background-color: #f8f9fa;
        }
        .message-read {
            border-left-color: #6c757d;
        }
        .message-card:hover {
            transform: translateX(5px);
        }
        .message-priority-urgent {
            border-left-color: #dc3545 !important;
            background-color: #fff5f5;
        }
        .message-priority-high {
            border-left-color: #fd7e14;
        }
        .nav-pills .nav-link.active {
            font-weight: 600;
        }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="h3 mb-1"><i class="bi bi-chat-dots text-primary"></i> Messages</h1>
                        <p class="text-muted mb-0">Manage your communications</p>
                    </div>
                    <a href="compose-message.php" class="btn btn-primary">
                        <i class="bi bi-pencil-square"></i> Compose New
                    </a>
                </div>

                <!-- Success/Error Messages -->
                <?php if (isset($_SESSION['success_message'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="bi bi-check-circle me-2"></i>
                        <?= htmlspecialchars($_SESSION['success_message']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['success_message']); ?>
                <?php endif; ?>

                <?php if (isset($_SESSION['error_message'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="bi bi-exclamation-triangle me-2"></i>
                        <?= htmlspecialchars($_SESSION['error_message']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['error_message']); ?>
                <?php endif; ?>

                <!-- Stats Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-white bg-primary">
                            <div class="card-body text-center">
                                <h3><?= count($received_messages) ?></h3>
                                <p class="mb-0">Total Received</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-warning">
                            <div class="card-body text-center">
                                <h3><?= $unread_count ?></h3>
                                <p class="mb-0">Unread</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-success">
                            <div class="card-body text-center">
                                <h3><?= count($sent_messages) ?></h3>
                                <p class="mb-0">Sent</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-info">
                            <div class="card-body text-center">
                                <h3><?= count($received_messages) + count($sent_messages) ?></h3>
                                <p class="mb-0">Total Messages</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Messages Navigation -->
                <ul class="nav nav-pills mb-4" id="messagesTab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="inbox-tab" data-bs-toggle="tab" data-bs-target="#inbox" type="button" role="tab">
                            <i class="bi bi-inbox"></i> Inbox
                            <?php if ($unread_count > 0): ?>
                                <span class="badge bg-danger ms-1"><?= $unread_count ?></span>
                            <?php endif; ?>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="sent-tab" data-bs-toggle="tab" data-bs-target="#sent" type="button" role="tab">
                            <i class="bi bi-send"></i> Sent Messages
                        </button>
                    </li>
                </ul>

                <!-- Messages Content -->
                <div class="tab-content" id="messagesTabContent">
                    <!-- Inbox Tab -->
                    <div class="tab-pane fade show active" id="inbox" role="tabpanel">
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="bi bi-inbox"></i> Received Messages</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($received_messages)): ?>
                                    <div class="text-center py-5">
                                        <i class="bi bi-inbox display-1 text-muted"></i>
                                        <h4 class="text-muted">No messages</h4>
                                        <p class="text-muted">You haven't received any messages yet.</p>
                                        <a href="compose-message.php" class="btn btn-primary">Compose Your First Message</a>
                                    </div>
                                <?php else: ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($received_messages as $message): ?>
                                            <div class="list-group-item message-card <?= $message['status'] === 'unread' ? 'message-unread' : 'message-read' ?>">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div class="flex-grow-1">
                                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                                            <div>
                                                                <h6 class="mb-1"><?= htmlspecialchars($message['subject']) ?></h6>
                                                                <p class="mb-1 text-muted small">
                                                                    From: <strong><?= htmlspecialchars($message['sender_name']) ?></strong> 
                                                                    (<?= ucfirst($message['sender_role']) ?>)
                                                                </p>
                                                            </div>
                                                            <div class="text-end">
                                                                <small class="text-muted"><?= date('M j, Y g:i A', strtotime($message['created_at'])) ?></small>
                                                                <?php if ($message['status'] === 'unread'): ?>
                                                                    <span class="badge bg-primary ms-2">New</span>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                        <p class="mb-2"><?= htmlspecialchars(substr($message['message'], 0, 150)) ?><?= strlen($message['message']) > 150 ? '...' : '' ?></p>
                                                    </div>
                                                    <div class="btn-group ms-3">
                                                        <?php if ($message['status'] === 'unread'): ?>
                                                            <form method="POST" class="d-inline">
                                                                <input type="hidden" name="message_id" value="<?= $message['id'] ?>">
                                                                <button type="submit" name="mark_as_read" class="btn btn-sm btn-outline-success" title="Mark as read">
                                                                    <i class="bi bi-check"></i>
                                                                </button>
                                                            </form>
                                                        <?php endif; ?>
                                                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#viewMessageModal<?= $message['id'] ?>">
                                                            <i class="bi bi-eye"></i>
                                                        </button>
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="message_id" value="<?= $message['id'] ?>">
                                                            <button type="submit" name="delete_message" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this message?')">
                                                                <i class="bi bi-trash"></i>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- View Message Modal -->
                                            <div class="modal fade" id="viewMessageModal<?= $message['id'] ?>" tabindex="-1">
                                                <div class="modal-dialog modal-lg">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title"><?= htmlspecialchars($message['subject']) ?></h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <div class="row mb-3">
                                                                <div class="col-md-6">
                                                                    <strong>From:</strong> <?= htmlspecialchars($message['sender_name']) ?> (<?= ucfirst($message['sender_role']) ?>)
                                                                </div>
                                                                <div class="col-md-6 text-end">
                                                                    <strong>Date:</strong> <?= date('F j, Y g:i A', strtotime($message['created_at'])) ?>
                                                                </div>
                                                            </div>
                                                            <div class="border-top pt-3">
                                                                <p><?= nl2br(htmlspecialchars($message['message'])) ?></p>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                            <?php if ($message['status'] === 'unread'): ?>
                                                                <form method="POST" class="d-inline">
                                                                    <input type="hidden" name="message_id" value="<?= $message['id'] ?>">
                                                                    <button type="submit" name="mark_as_read" class="btn btn-success">Mark as Read</button>
                                                                </form>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Sent Tab -->
                    <div class="tab-pane fade" id="sent" role="tabpanel">
                        <div class="card">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0"><i class="bi bi-send"></i> Sent Messages</h5>
                            </div>
                            <div class="card-body">
                                <?php if (empty($sent_messages)): ?>
                                    <div class="text-center py-5">
                                        <i class="bi bi-send display-1 text-muted"></i>
                                        <h4 class="text-muted">No sent messages</h4>
                                        <p class="text-muted">You haven't sent any messages yet.</p>
                                        <a href="compose-message.php" class="btn btn-primary">Compose Your First Message</a>
                                    </div>
                                <?php else: ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($sent_messages as $message): ?>
                                            <div class="list-group-item message-card message-read">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div class="flex-grow-1">
                                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                                            <div>
                                                                <h6 class="mb-1"><?= htmlspecialchars($message['subject']) ?></h6>
                                                                <p class="mb-1 text-muted small">
                                                                    To: <strong><?= htmlspecialchars($message['recipient_name']) ?></strong> 
                                                                    (<?= ucfirst($message['recipient_role']) ?>)
                                                                </p>
                                                            </div>
                                                            <div class="text-end">
                                                                <small class="text-muted"><?= date('M j, Y g:i A', strtotime($message['created_at'])) ?></small>
                                                                <span class="badge bg-success ms-2">Sent</span>
                                                            </div>
                                                        </div>
                                                        <p class="mb-2"><?= htmlspecialchars(substr($message['message'], 0, 150)) ?><?= strlen($message['message']) > 150 ? '...' : '' ?></p>
                                                    </div>
                                                    <div class="btn-group ms-3">
                                                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#viewSentMessageModal<?= $message['id'] ?>">
                                                            <i class="bi bi-eye"></i>
                                                        </button>
                                                        <form method="POST" class="d-inline">
                                                            <input type="hidden" name="message_id" value="<?= $message['id'] ?>">
                                                            <button type="submit" name="delete_message" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this message?')">
                                                                <i class="bi bi-trash"></i>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- View Sent Message Modal -->
                                            <div class="modal fade" id="viewSentMessageModal<?= $message['id'] ?>" tabindex="-1">
                                                <div class="modal-dialog modal-lg">
                                                    <div class="modal-content">
                                                        <div class="modal-header">
                                                            <h5 class="modal-title"><?= htmlspecialchars($message['subject']) ?></h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <div class="modal-body">
                                                            <div class="row mb-3">
                                                                <div class="col-md-6">
                                                                    <strong>To:</strong> <?= htmlspecialchars($message['recipient_name']) ?> (<?= ucfirst($message['recipient_role']) ?>)
                                                                </div>
                                                                <div class="col-md-6 text-end">
                                                                    <strong>Date:</strong> <?= date('F j, Y g:i A', strtotime($message['created_at'])) ?>
                                                                </div>
                                                            </div>
                                                            <div class="border-top pt-3">
                                                                <p><?= nl2br(htmlspecialchars($message['message'])) ?></p>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                        </div>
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
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-refresh messages every 30 seconds
        setInterval(() => {
            window.location.reload();
        }, 30000);

        // Mark all as read functionality
        document.addEventListener('DOMContentLoaded', function() {
            const markAllReadBtn = document.getElementById('markAllRead');
            if (markAllReadBtn) {
                markAllReadBtn.addEventListener('click', function() {
                    if (confirm('Mark all messages as read?')) {
                        // You can implement this functionality
                        alert('This feature can be implemented to mark all messages as read at once.');
                    }
                });
            }
        });
    </script>
</body>
</html>