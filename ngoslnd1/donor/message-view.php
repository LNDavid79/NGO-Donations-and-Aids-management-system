<?php
session_start();
require '../includes/config.php';
require '../includes/auth.php';
require '../includes/functions.php';

// Verify donor access
if ($_SESSION['role'] !== 'donor') {
    header("Location: ../login.php");
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: messages.php?error=invalid_id");
    exit();
}

$messageId = $_GET['id'];
$donorId = $_SESSION['user_id'];

// Debug: Check if we have the required parameters
error_log("Debug: Message ID: $messageId, Donor ID: $donorId");

// Get message and mark as read
try {
    // First verify the message exists and belongs to this donor
    $checkStmt = $pdo->prepare("SELECT id FROM messages WHERE id = ? AND (sender_id = ? OR recipient_id = ?)");
    $checkStmt->execute([$messageId, $donorId, $donorId]);
    $messageExists = $checkStmt->fetch();

    if (!$messageExists) {
        error_log("Error: Message not found or access denied. Message ID: $messageId, Donor ID: $donorId");
        header("Location: messages.php?error=message_not_found");
        exit();
    }

    // Mark as read if recipient is this donor
    $pdo->prepare("UPDATE messages SET is_read = 1 WHERE id = ? AND recipient_id = ?")
        ->execute([$messageId, $donorId]);

    // Then get the full message details - matching your getDonorMessages function structure
    $stmt = $pdo->prepare("
        SELECT m.*, 
               u.name as sender_name,
               CASE 
                   WHEN m.recipient_id IS NULL THEN 'NGO Administrators'
                   ELSE u.name 
               END as recipient_name
        FROM messages m
        LEFT JOIN users u ON m.sender_id = u.id
        WHERE m.id = ? AND (m.sender_id = ? OR m.recipient_id = ?)
    ");
    $stmt->execute([$messageId, $donorId, $donorId]);
    $message = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$message) {
        error_log("Error: Failed to fetch message details. Message ID: $messageId");
        header("Location: messages.php?error=fetch_failed");
        exit();
    }

    // Debug: Log successful message retrieval
    error_log("Success: Message retrieved for Donor ID: $donorId, Message ID: $messageId");

} catch (PDOException $e) {
    error_log("Database error in message-view.php: " . $e->getMessage());
    header("Location: messages.php?error=database_error");
    exit();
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
    <link href="../assets/css/donor-dashboard.css" rel="stylesheet">
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    
    <div class="container-fluid py-4">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-3 mb-4">
                <?php include 'donor-sidebar.php'; ?>
            </div>

            <!-- Main Content -->
            <div class="col-lg-9">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Message Details</h5>
                        <a href="messages.php" class="btn btn-sm btn-light">
                            <i class="bi bi-arrow-left"></i> Back to Messages
                        </a>
                    </div>
                    <div class="card-body">
                        <?php if (isset($_GET['error'])): ?>
                            <div class="alert alert-warning">
                                <?php
                                $error = $_GET['error'];
                                switch($error) {
                                    case 'message_not_found':
                                        echo "Message not found or you don't have permission to view it.";
                                        break;
                                    case 'database_error':
                                        echo "A database error occurred. Please try again.";
                                        break;
                                    default:
                                        echo "An error occurred while loading the message.";
                                }
                                ?>
                            </div>
                        <?php endif; ?>

                        <div class="mb-4">
                            <h4 class="text-primary"><?= htmlspecialchars($message['subject'] ?? 'No Subject') ?></h4>
                            <div class="text-muted mb-3">
                                <small>
                                    <strong>From:</strong> 
                                    <?= htmlspecialchars($message['sender_name'] ?? 'System') ?><br>
                                    <strong>To:</strong> 
                                    <?= htmlspecialchars($message['recipient_name'] ?? 'NGO Administrators') ?><br>
                                    <strong>Date:</strong> 
                                    <?= date('F j, Y \a\t g:i a', strtotime($message['created_at'] ?? 'now')) ?>
                                </small>
                            </div>
                            <div class="message-content border-top pt-3" style="min-height: 200px;">
                                <?= nl2br(htmlspecialchars($message['body'] ?? $message['message'] ?? 'No message content')) ?>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-between mt-4">
                            <a href="compose-message.php?reply_to=<?= $messageId ?>" class="btn btn-outline-primary">
                                <i class="bi bi-reply"></i> Reply
                            </a>
                            <form method="POST" action="delete-message.php" onsubmit="return confirm('Are you sure you want to delete this message? This action cannot be undone.');">
                                <input type="hidden" name="message_id" value="<?= $messageId ?>">
                                <button type="submit" class="btn btn-outline-danger">
                                    <i class="bi bi-trash"></i> Delete Message
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>