<?php
session_start();
require '../includes/config.php';
require '../includes/auth.php';
checkAdminAccess();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $recipientType = $_POST['recipient_type'];
    $subject = $_POST['subject'];
    $message = $_POST['message'];
    $adminId = $_SESSION['user_id'];
    
    try {
        if ($recipientType === 'all') {
            // Send to all users
            $stmt = $pdo->prepare("INSERT INTO messages (sender_id, recipient_type, subject, message, admin_id) 
                                   VALUES (?, 'all', ?, ?, ?)");
            $stmt->execute([$adminId, $subject, $message, $adminId]);
        } else {
            // Send to specific user
            $recipientId = $_POST['recipient_id'];
            $stmt = $pdo->prepare("INSERT INTO messages (sender_id, recipient_id, recipient_type, subject, message, admin_id) 
                                   VALUES (?, ?, 'specific', ?, ?, ?)");
            $stmt->execute([$adminId, $recipientId, $subject, $message, $adminId]);
        }
        
        $_SESSION['success'] = "Message sent successfully!";
        header("Location: communication_hub.php");
        exit();
        
    } catch (PDOException $e) {
        die("Database error: " . $e->getMessage());
    }
} else {
    header("Location: communication_hub.php");
    exit();
}
?>