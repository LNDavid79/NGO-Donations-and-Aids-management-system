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
    // Check if message exists
    $stmt = $pdo->prepare("SELECT id, admin_id FROM messages WHERE id = ?");
    $stmt->execute([$messageId]);
    $message = $stmt->fetch();
    
    if (!$message) {
        $_SESSION['error'] = "Message not found.";
        header("Location: communication_hub.php");
        exit();
    }
    
    // Update message assignment
    $stmt = $pdo->prepare("UPDATE messages SET admin_id = ?, status = 'in_progress', updated_at = NOW() WHERE id = ?");
    $stmt->execute([$adminId, $messageId]);
    
    // Log the assignment action
    $logStmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
    $logStmt->execute([
        $adminId,
        'message_assigned',
        "Assigned message #$messageId to admin",
        $_SERVER['REMOTE_ADDR']
    ]);
    
    $_SESSION['success'] = "Message assigned to you successfully!";
    
} catch (PDOException $e) {
    $_SESSION['error'] = "Database error: " . $e->getMessage();
}

header("Location: communication_hub.php");
exit();
?>