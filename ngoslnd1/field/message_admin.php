<?php
session_start();
require '../includes/config.php';
require '../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['agent_id'])) {
    $agent_id = $_SESSION['agent_id'];
    $message = $_POST['message'] ?? '';

    $stmt = $pdo->prepare("INSERT INTO messages (sender_id, recipient_id, subject, body) VALUES (?, NULL, 'Message from Field Agent', ?)");
    if ($stmt->execute([$agent_id, $message])) {
        echo "success";
    } else {
        echo "error";
    }
}
?>
