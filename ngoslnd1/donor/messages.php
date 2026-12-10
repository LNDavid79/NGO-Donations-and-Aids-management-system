<?php
session_start();
require '../includes/config.php';
require '../includes/auth.php';
require '../includes/functions.php';

// Verify donor access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'donor') {
    header("Location: ../login.php");
    exit();
}

// Get donor's messages
$donorId = $_SESSION['user_id'] ?? null;
$messages = $donorId ? (getDonorMessages($donorId) ?? []) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages | Toumai NGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/donor-dashboard.css" rel="stylesheet">
</head>
<style>
    .row{
        margin-top: 150px;
    }
</style>
<body>
    <?php include '../includes/navbar.php'; ?>
    
    <div class="container-fluid py-4">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-3 mb-4">
                <?php include 'donor_sidebar.php'; ?>
            </div>

            <!-- Main Content -->
            <div class="col-lg-9">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">My Messages</h5>
                        <a href="compose-message.php" class="btn btn-sm btn-light">
                            <i class="bi bi-pencil-square"></i> New Message
                        </a>
                        <a href="message-view.php" class="btn btn-sm btn-light">
                            <i class="bi bi-pencil-square"></i>View
                        </a>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($messages)): ?>
                            <div class="list-group">
                               <?php foreach ($messages as $message): ?>
                                    <?php
                                        $id = isset($message['id']) ? (int)$message['id'] : 0;
                                        $isRead = !empty($message['is_read']);
                                        $itemClasses = 'list-group-item list-group-item-action';
                                        if (!$isRead) { $itemClasses .= ' fw-bold'; }

                                        $subject = htmlspecialchars($message['subject'] ?? 'No subject', ENT_QUOTES, 'UTF-8');
                                        $createdAt = !empty($message['created_at']) ? date('M j, Y', strtotime($message['created_at'])) : '';
                                        $previewRaw = $message['body'] ?? $message['message'] ?? ''; // Use body or message column
                                        $preview = htmlspecialchars(substr(strip_tags($previewRaw), 0, 100), ENT_QUOTES, 'UTF-8');
                                        $from = htmlspecialchars($message['sender_name'] ?? 'System', ENT_QUOTES, 'UTF-8');
                                    ?>
                                    <a href="message-view.php?id=<?php echo $id; ?>" class="<?php echo $itemClasses; ?>">
                                        <div class="d-flex justify-content-between">
                                            <h6 class="mb-1"><?php echo $subject; ?></h6>
                                            <small><?php echo $createdAt; ?></small>
                                        </div>
                                        <p class="mb-1 text-truncate"><?php echo $preview; ?></p>
                                        <small>From: <?php echo $from; ?></small>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info mb-0">No messages found.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
