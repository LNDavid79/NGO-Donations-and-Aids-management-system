<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Check if user is a field agent
if (!isset($_SESSION['user_id']) && !isset($_SESSION['agent_id'])) {
    header('Location: ../login.php');
    exit();
}

$agent_id = $_SESSION['user_id'] ?? $_SESSION['agent_id'];
$success = $error = '';

// Handle message sending
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $recipient_id = $_POST['recipient_id'];
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO messages (sender_id, recipient_id, subject, message, created_at) 
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$agent_id, $recipient_id, $subject, $message]);
        $success = 'Message sent successfully!';
    } catch (Exception $e) {
        $error = 'Error sending message: ' . $e->getMessage();
    }
}

// Mark message as read
if (isset($_GET['read']) && is_numeric($_GET['read'])) {
    $message_id = $_GET['read'];
    $stmt = $pdo->prepare("UPDATE messages SET status = 'read' WHERE id = ? AND recipient_id = ?");
    $stmt->execute([$message_id, $agent_id]);
}

// Fetch messages
try {
    $stmt = $pdo->prepare("
        SELECT m.*, u.name as sender_name,
               CASE WHEN m.status = 'unread' THEN 0 ELSE 1 END as is_read
        FROM messages m 
        LEFT JOIN users u ON m.sender_id = u.id 
        WHERE m.recipient_id = ? 
        ORDER BY m.created_at DESC
    ");
    $stmt->execute([$agent_id]);
    $messages = $stmt->fetchAll();
    
    // Get admin users for sending messages
    $stmt = $pdo->prepare("SELECT id, name FROM users WHERE role = 'admin'");
    $stmt->execute();
    $admins = $stmt->fetchAll();
} catch (Exception $e) {
    $error = 'Error fetching messages: ' . $e->getMessage();
    $messages = [];
    $admins = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - Field Agent Dashboard</title>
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
                                <h5 class="mb-0"><i class="bi bi-envelope"></i> Messages</h5>
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#sendMessageModal">
                                    <i class="bi bi-plus-circle"></i> Send Message
                                </button>
                            </div>
                            
                            <?php if ($success): ?>
                                <div class="alert alert-success alert-dismissible fade show m-3" role="alert">
                                    <?php echo htmlspecialchars($success); ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($error): ?>
                                <div class="alert alert-danger alert-dismissible fade show m-3" role="alert">
                                    <?php echo htmlspecialchars($error); ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                </div>
                            <?php endif; ?>
                            
                            <div class="card-body">
                                <?php if (empty($messages)): ?>
                                    <div class="text-center py-5">
                                        <i class="bi bi-envelope-x display-1 text-muted"></i>
                                        <h4 class="mt-3">No Messages</h4>
                                        <p class="text-muted">You don't have any messages yet.</p>
                                    </div>
                                <?php else: ?>
                                    <div class="list-group list-group-flush">
                                        <?php foreach ($messages as $msg): ?>
                                            <div class="list-group-item <?php echo !$msg['is_read'] ? 'bg-light' : ''; ?>">
                                                <div class="d-flex w-100 justify-content-between">
                                                    <h6 class="mb-1">
                                                        <?php echo htmlspecialchars($msg['subject']); ?>
                                                        <?php if (!$msg['is_read']): ?>
                                                            <span class="badge bg-primary">New</span>
                                                        <?php endif; ?>
                                                    </h6>
                                                    <small><?php echo date('M j, Y g:i A', strtotime($msg['created_at'])); ?></small>
                                                </div>
                                                <p class="mb-1"><?php echo nl2br(htmlspecialchars($msg['message'])); ?></p>
                                                <small class="text-muted">From: <?php echo htmlspecialchars($msg['sender_name'] ?? 'System'); ?></small>
                                                <?php if (!$msg['is_read']): ?>
                                                    <div class="mt-2">
                                                        <a href="?read=<?php echo $msg['id']; ?>" class="btn btn-sm btn-outline-primary">Mark as Read</a>
                                                    </div>
                                                <?php endif; ?>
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

    <!-- Send Message Modal -->
    <div class="modal fade" id="sendMessageModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Send Message</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="recipient_id" class="form-label">Send to</label>
                            <select class="form-select" id="recipient_id" name="recipient_id" required>
                                <option value="">Select recipient...</option>
                                <?php foreach ($admins as $admin): ?>
                                    <option value="<?php echo $admin['id']; ?>"><?php echo htmlspecialchars($admin['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="subject" class="form-label">Subject</label>
                            <input type="text" class="form-control" id="subject" name="subject" required>
                        </div>
                        <div class="mb-3">
                            <label for="message" class="form-label">Message</label>
                            <textarea class="form-control" id="message" name="message" rows="4" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="send_message" class="btn btn-primary">Send Message</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>