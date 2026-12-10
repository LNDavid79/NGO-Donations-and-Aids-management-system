<?php
session_start();
require '../includes/config.php';
require '../includes/auth.php';
checkAdminAccess();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate required fields
    if (!isset($_POST['parent_message_id']) || !isset($_POST['recipient_id']) || !isset($_POST['subject']) || !isset($_POST['message'])) {
        $_SESSION['error'] = "All fields are required.";
        header("Location: communication_hub.php");
        exit();
    }
    
    $parentMessageId = (int)$_POST['parent_message_id'];
    $recipientId = (int)$_POST['recipient_id'];
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);
    $adminId = (int)$_SESSION['user_id'];
    
    // Basic validation
    if (empty($subject) || empty($message)) {
        $_SESSION['error'] = "Subject and message cannot be empty.";
        header("Location: view_message.php?id=" . $parentMessageId);
        exit();
    }
    
    try {
        // Insert the reply
        $stmt = $pdo->prepare("INSERT INTO messages (sender_id, recipient_id, parent_message_id, subject, message, admin_id, status, recipient_type) 
                               VALUES (?, ?, ?, ?, ?, ?, 'read', 'specific')");
        $stmt->execute([$adminId, $recipientId, $parentMessageId, $subject, $message, $adminId]);
        
        // Update parent message status to in_progress
        $updateStmt = $pdo->prepare("UPDATE messages SET status = 'in_progress', updated_at = NOW() WHERE id = ?");
        $updateStmt->execute([$parentMessageId]);
        
        // Log the action
        $logStmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
        $logStmt->execute([
            $adminId,
            'message_reply',
            "Replied to message #$parentMessageId",
            $_SERVER['REMOTE_ADDR']
        ]);
        
        $_SESSION['success'] = "Reply sent successfully!";
        header("Location: view_message.php?id=" . $parentMessageId);
        exit();
        
    } catch (PDOException $e) {
        error_log("Database error in send-reply.php: " . $e->getMessage());
        $_SESSION['error'] = "Unable to send reply. Please try again.";
        header("Location: view_message.php?id=" . $parentMessageId);
        exit();
    }
} else {
    // Not a POST request - redirect to hub
    $_SESSION['error'] = "Invalid request method.";
    header("Location: communication_hub.php");
    exit();
}
?>