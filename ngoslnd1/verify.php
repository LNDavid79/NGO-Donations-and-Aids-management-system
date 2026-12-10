<?php
require 'includes/config.php';

// Check if token is provided in URL
if (!isset($_GET['token']) || empty($_GET['token'])) {
    die("Invalid verification link.");
}

$token = trim($_GET['token']);

try {
    // Find user with this token
    $stmt = $pdo->prepare("SELECT id, is_verified FROM users WHERE verification_token = ?");
    $stmt->execute([$token]);
    $user = $stmt->fetch();

    if (!$user) {
        die("Invalid or expired verification link.");
    }

    if ($user['is_verified']) {
        echo "✅ Your account is already verified. You can now <a href='login.php'>login</a>.";
    } else {
        // Update user to set verified and clear token
        $update = $pdo->prepare("UPDATE users SET is_verified = 1, verification_token = NULL WHERE id = ?");
        
        if ($update->execute([$user['id']])) {
            echo "🎉 Your email has been successfully verified! You can now <a href='login.php'>login</a>.";
        } else {
            echo "❌ Something went wrong. Please try again.";
        }
    }
} catch (PDOException $e) {
    die("Database error. Please try again.");
}
?>