<?php
session_start();
require '../includes/config.php';
require '../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['agent_id'])) {
    $agent_id = $_SESSION['agent_id'];
    $item = $_POST['item_name'] ?? '';
    $qty = $_POST['quantity'] ?? 1;
    $reason = $_POST['reason'] ?? '';

    $stmt = $pdo->prepare("INSERT INTO issues (reported_by, title, description, issue_type, priority) VALUES (?, ?, ?, 'resources', 'medium')");
    if ($stmt->execute([$agent_id, "Supply Request: $item", $reason . " | Qty: " . intval($qty)])) {
        echo "success";
    } else {
        echo "error";
    }
}
?>
