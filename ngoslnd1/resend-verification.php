<?php
session_start();
require 'includes/config.php';
require 'includes/functions.php';

$email = filter_input(INPUT_GET, 'email', FILTER_SANITIZE_EMAIL);
$message = '';

if ($email) {
    try {
        // Check if user exists and isn't verified
        $stmt = $pdo->prepare("SELECT id, name, verification_token FROM users WHERE email = ? AND is_verified = 0");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            // Generate new token if none exists
            if (empty($user['verification_token'])) {
                $new_token = bin2hex(random_bytes(32));
                $pdo->prepare("UPDATE users SET verification_token = ? WHERE id = ?")
                   ->execute([$new_token, $user['id']]);
                $token = $new_token;
            } else {
                $token = $user['verification_token'];
            }

            // Resend email
            if (send_verification_email($email, $user['name'], $token)) {
                $message = "Verification email resent to $email";
            } else {
                throw new Exception("Failed to resend verification email");
            }
        } else {
            throw new Exception("No unverified account found with that email");
        }
    } catch (PDOException $e) {
        $message = "Database error: ".$e->getMessage();
    } catch (Exception $e) {
        $message = $e->getMessage();
    }
} else {
    $message = "No email provided";
}

// Simple display page
?>
<!DOCTYPE html>
<html>
<head>
    <title>Resend Verification</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body text-center">
                        <h3 class="mb-3">Resend Verification Email</h3>
                        <div class="alert <?= strpos($message, 'resent') !== false ? 'alert-success' : 'alert-danger' ?>">
                            <?= htmlspecialchars($message) ?>
                        </div>
                        <a href="login.php" class="btn btn-primary">Back to Login</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>