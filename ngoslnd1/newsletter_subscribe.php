<?php
// newsletter_subscribe.php
session_start();
require_once 'includes/config.php';
require_once 'includes/newsletter_subscriptions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['subscribe'])) {
    $email = $_POST['email'] ?? '';
    
    if (!empty($email)) {
        $result = subscribeToNewsletter($email);
        
        if ($result === "success") {
            $_SESSION['newsletter_message'] = "Thank you for subscribing to our newsletter!";
            $_SESSION['message_type'] = "success";
        } else {
            $_SESSION['newsletter_message'] = $result;
            $_SESSION['message_type'] = "error";
        }
    } else {
        $_SESSION['newsletter_message'] = "Please enter your email address";
        $_SESSION['message_type'] = "error";
    }
}

// Redirect back to the previous page
header("Location: " . ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
exit;
?>