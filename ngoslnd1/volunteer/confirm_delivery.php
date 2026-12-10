<?php
session_start();
require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

if ($_SESSION['role'] !== 'volunteer') {
    header("Location: ../login.php");
    exit();
}

$uid = (int)($_SESSION['user_id'] ?? 0);
$assignmentId = (int)($_POST['assignment_id'] ?? 0);
$notes = trim($_POST['notes'] ?? '');
$hours = (float)($_POST['hours'] ?? 0.0);

// Verify assignment ownership
$assignment = getAssignmentDetails($assignmentId);
if (!$assignment) {
    http_response_code(404);
    exit("Error: Assignment not found.");
}
if ((int)$assignment['volunteer_id'] !== $uid) {
    http_response_code(403);
    exit("Error: Access denied.");
}

// Handle file uploads
$uploadedFiles = [];
if (!empty($_FILES['evidence']) && is_array($_FILES['evidence']['tmp_name'])) {
    $targetDir = __DIR__ . '/../uploads/deliveries/';
    if (!is_dir($targetDir)) mkdir($targetDir, 0755, true);
    $allowed = ['image/jpeg','image/png','image/webp'];
    $max = 3;
    $count = 0;

    foreach ($_FILES['evidence']['tmp_name'] as $i => $tmp) {
        if ($count >= $max) break;
        if (!is_uploaded_file($tmp)) continue;

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $tmp);
        finfo_close($finfo);

        if (!in_array($mime, $allowed)) continue;

        $ext = $mime === 'image/png' ? 'png' : ($mime === 'image/webp' ? 'webp' : 'jpg');
        $name = $assignmentId . '_' . time() . '_' . $i . '.' . $ext;
        $dest = $targetDir . $name;

        if (move_uploaded_file($tmp, $dest)) {
            $uploadedFiles[] = 'uploads/deliveries/' . $name;
            $count++;
        }
    }
}

// Confirm delivery
$ok = confirmAssignmentDelivery($assignmentId, $uid, $notes, $uploadedFiles, $hours);

// Feedback to volunteer
if ($ok) {
    $_SESSION['flash_success'] = "✅ Delivery successfully confirmed!";
    header("Location: assignment-details.php?id=" . $assignmentId);
} else {
    $_SESSION['flash_error'] = "❌ Error: Delivery could not be confirmed. Please try again.";
    header("Location: assignment-details.php?id=" . $assignmentId);
}
exit;
