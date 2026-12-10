<?php
// includes/newsletter_subscription.php

function subscribeToNewsletter($email) {
    global $pdo;
    
    try {
        // Clean and validate email
        $email = trim($email);
        
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return "Please enter a valid email address";
        }
        
        // Check if email already exists
        $check = $pdo->prepare("SELECT id FROM newsletter_subscriptions WHERE email = ?");
        $check->execute([$email]);
        
        if ($check->fetch()) {
            return "This email is already subscribed";
        }
        
        // Insert new subscription
        $stmt = $pdo->prepare("INSERT INTO newsletter_subscriptions (email) VALUES (?)");
        $stmt->execute([$email]);
        
        return "success"; // Return success message
        
    } catch (Exception $e) {
        return "Subscription failed. Please try again.";
    }
}

function getSubscriberCount() {
    global $pdo;
    
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM newsletter_subscriptions");
        $result = $stmt->fetch();
        return $result['count'];
    } catch (Exception $e) {
        return 0;
    }
}
?>