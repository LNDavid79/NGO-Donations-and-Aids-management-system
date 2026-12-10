<?php
session_start();
require '../includes/config.php';
require '../includes/auth.php';
checkAdminAccess();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $recipientId = $_POST['user_id'];
    $subject = $_POST['subject'];
    $message = $_POST['message'];
    $adminId = $_SESSION['user_id'];
    
    try {
        $stmt = $pdo->prepare("INSERT INTO messages (sender_id, recipient_id, recipient_type, subject, message, admin_id) 
                               VALUES (?, ?, 'specific', ?, ?, ?)");
        $stmt->execute([$adminId, $recipientId, $subject, $message, $adminId]);
        
        $_SESSION['success'] = "Message sent successfully!";
        header("Location: dashboard.php");
        exit();
        
    } catch (PDOException $e) {
        die("Database error: " . $e->getMessage());
    }
} else {
    header("Location: dashboard.php");
    exit();
}
?>