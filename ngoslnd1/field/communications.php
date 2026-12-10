<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Check if user is a field agent
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'field_officer') {
    header('Location: ../login.php');
    exit();
}

$agent_id = $_SESSION['user_id'];

// Handle message sending
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $recipient_id = $_POST['recipient_id'];
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);
    $priority = $_POST['priority'];
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO messages (sender_id, recipient_id, subject, message, priority, created_at) 
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$agent_id, $recipient_id, $subject, $message, $priority]);
        
        header("Location: communications.php?sent=1");
        exit();
    } catch (Exception $e) {
        $error = "Error sending message: " . $e->getMessage();
    }
}

// Get messages
try {
    $stmt = $pdo->prepare("
        SELECT m.*, 
               sender.name as sender_name, 
               recipient.name as recipient_name
        FROM messages m
        LEFT JOIN users sender ON m.sender_id = sender.id
        LEFT JOIN users recipient ON m.recipient_id = recipient.id
        WHERE m.sender_id = ? OR m.recipient_id = ?
        ORDER BY m.created_at DESC
        LIMIT 50
    ");
    $stmt->execute([$agent_id, $agent_id]);
    $messages = $stmt->fetchAll();
} catch (Exception $e) {
    $messages = [];
}

// Get admin users for messaging
try {
    $stmt = $pdo->prepare("
        SELECT id, name, email 
        FROM users 
        WHERE role IN ('admin', 'coordinator') AND status = 'active'
        ORDER BY name ASC
    ");
    $stmt->execute();
    $admin_users = $stmt->fetchAll();
} catch (Exception $e) {
    $admin_users = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Communications - Field Agent Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/field_agent.css">
</head>
<body>
    <div class="d-flex">
        <!-- Sidebar -->
        <?php include 'field_sidebar.php'; ?>
        
        <!-- Main Content -->
        <div class="main-content">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h4 class="mb-0"><i class="bi bi-chat"></i> Communications</h4>
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newMessageModal">
                                    <i class="bi bi-plus"></i> New Message
                                </button>
                            </div>
                            <div class="card-body">
                                <?php if (isset($_GET['sent'])): ?>
                                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                                        <i class="bi bi-check-circle"></i> Message sent successfully!
                                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (isset($error)): ?>
                                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                        <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (empty($messages)): ?>
                                    <div class="text-center py-5">
                                        <i class="bi bi-chat display-1 text-muted"></i>
                                        <h5 class="mt-3 text-muted">No messages</h5>
                                        <p class="text-muted">Start a conversation with your coordinators.</p>
                                    </div>
                                <?php else: ?>
                                    <div class="row">
                                        <?php foreach ($messages as $message): ?>
                                        <div class="col-12 mb-3">
                                            <div class="card <?php echo $message['sender_id'] == $agent_id ? 'border-primary' : 'border-secondary'; ?>">
                                                <div class="card-header d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <strong><?php echo htmlspecialchars($message['subject']); ?></strong>
                                                        <?php if ($message['priority'] == 'high'): ?>
                                                            <span class="badge bg-danger ms-2">High Priority</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <small class="text-muted">
                                                        <?php echo date('M j, Y H:i', strtotime($message['created_at'])); ?>
                                                    </small>
                                                </div>
                                                <div class="card-body">
                                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                                        <div>
                                                            <?php if ($message['sender_id'] == $agent_id): ?>
                                                                <small class="text-muted">To: <?php echo htmlspecialchars($message['recipient_name']); ?></small>
                                                            <?php else: ?>
                                                                <small class="text-muted">From: <?php echo htmlspecialchars($message['sender_name']); ?></small>
                                                            <?php endif; ?>
                                                        </div>
                                                        <?php if ($message['sender_id'] == $agent_id): ?>
                                                            <span class="badge bg-primary">Sent</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-success">Received</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <p class="mb-0"><?php echo nl2br(htmlspecialchars($message['message'])); ?></p>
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

    <!-- New Message Modal -->
    <div class="modal fade" id="newMessageModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-envelope"></i> New Message</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="communications.php">
                    <div class="modal-body">
                        <input type="hidden" name="send_message" value="1">
                        
                        <div class="mb-3">
                            <label class="form-label"><i class="bi bi-person"></i> Recipient</label>
                            <select class="form-select" name="recipient_id" required>
                                <option value="">Select Recipient</option>
                                <?php foreach ($admin_users as $admin): ?>
                                    <option value="<?php echo $admin['id']; ?>">
                                        <?php echo htmlspecialchars($admin['name']); ?> (<?php echo htmlspecialchars($admin['email']); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label class="form-label"><i class="bi bi-tag"></i> Subject</label>
                                    <input type="text" class="form-control" name="subject" required placeholder="Message subject">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label class="form-label"><i class="bi bi-flag"></i> Priority</label>
                                    <select class="form-select" name="priority" required>
                                        <option value="normal">Normal</option>
                                        <option value="high">High</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label"><i class="bi bi-chat-text"></i> Message</label>
                            <textarea class="form-control" name="message" rows="6" required placeholder="Type your message here..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="bi bi-x"></i> Cancel
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-send"></i> Send Message
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>