<?php
session_start();
require '../includes/config.php';
require '../includes/auth.php';
checkAdminAccess();

if (!isset($_GET['id']) || !isset($_GET['status'])) {
    $_SESSION['error'] = "Invalid parameters.";
    header("Location: communication_hub.php");
    exit();
}

$messageId = (int)$_GET['id'];
$status = $_GET['status'];
$adminId = (int)$_SESSION['user_id'];

$allowedStatuses = ['unread', 'read', 'in_progress', 'resolved'];
if (!in_array($status, $allowedStatuses)) {
    $_SESSION['error'] = "Invalid status.";
    header("Location: communication_hub.php");
    exit();
}

try {
    // Update message status
    $stmt = $pdo->prepare("UPDATE messages SET status = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$status, $messageId]);
    
    // Log the action
    $logStmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
    $logStmt->execute([
        $adminId,
        'message_status_update',
        "Changed status of message #$messageId to $status",
        $_SERVER['REMOTE_ADDR']
    ]);
    
    $_SESSION['success'] = "Message status updated to " . $status . "!";
    
} catch (PDOException $e) {
    error_log("Database error in update-status.php: " . $e->getMessage());
    $_SESSION['error'] = "Unable to update status. Please try again.";
}

header("Location: view_message.php?id=" . $messageId);
exit();
?>