<?php
session_start();
require 'includes/config.php';
require 'includes/functions.php';

$error = '';
$success = '';

// Check if PHPMailer is available
$phpmailerAvailable = false;
$phpmailerMethod = 'none';

try {
    // First try Composer autoload
    if (file_exists('vendor/autoload.php')) {
        require 'vendor/autoload.php';
        $phpmailerAvailable = true;
        $phpmailerMethod = 'composer';
    } 
    // Fallback: manual loading if PHPMailer exists in expected location
    else if (file_exists('PHPMailer/src/PHPMailer.php')) {
        require 'PHPMailer/src/Exception.php';
        require 'PHPMailer/src/PHPMailer.php';
        require 'PHPMailer/src/SMTP.php';
        $phpmailerAvailable = true;
        $phpmailerMethod = 'manual';
    }
} catch (Exception $e) {
    error_log("PHPMailer load failed: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Invalid email format");
        }

        // Check if user exists
        $stmt = $pdo->prepare("SELECT id, name FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) {
            // Don't reveal if email exists or not for security
            $success = "If an account with that email exists, a password reset link has been sent.";
            // Still continue to show success message for security
        } else {
            // Generate reset token (expires in 1 hour)
            $reset_token = bin2hex(random_bytes(32));
            $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));

            $stmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_token_expiry = ? WHERE id = ?");
            $stmt->execute([$reset_token, $expiry, $user['id']]);

            // Send reset email if PHPMailer is available
            $site_url = defined('SITE_URL') ? SITE_URL : 'https://' . $_SERVER['HTTP_HOST'];
            $reset_link = $site_url . "/reset-password.php?token=" . $reset_token;
            
            if ($phpmailerAvailable) {
                try {
                    // Create PHPMailer instance based on loading method
                    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
                    
                    // Server settings
                    $mail->isSMTP();
                    $mail->Host       = 'smtp.gmail.com';
                    $mail->SMTPAuth   = true;
                    $mail->Username   = 'leonelnoubarebayedavid@gmail.com'; // Your email
                    $mail->Password   = 'klpq hncu yqul taua'; // Your app password
                    $mail->SMTPSecure = 'ssl';
                    $mail->Port       = 465;
                    $mail->Timeout    = 30;

                    // Recipients
                    $mail->setFrom('leonelnoubarebayedavid@gmail.com', 'Toumai NGO');
                    $mail->addAddress($email, $user['name']);
                    $mail->addReplyTo('leonelnoubarebayedavid@gmail.com', 'Toumai NGO');

                    // Content
                    $mail->isHTML(true);
                    $mail->Subject = 'Password Reset Request - Toumai NGO';
                    $mail->Body    = "
                        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
                            <h2 style='color: #2c3e50;'>Password Reset Request</h2>
                            <p>Hello {$user['name']},</p>
                            <p>You requested to reset your password for your Toumai NGO account.</p>
                            <p>Click the button below to reset your password:</p>
                            <div style='text-align: center; margin: 30px 0;'>
                                <a href='$reset_link' style='background: #3498db; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; display: inline-block; font-weight: bold;'>
                                    Reset Password
                                </a>
                            </div>
                            <p>Or copy and paste this link in your browser:</p>
                            <p style='background: #f8f9fa; padding: 10px; border-radius: 5px; word-break: break-all;'>
                                <code>$reset_link</code>
                            </p>
                            <p><strong>This link will expire in 1 hour.</strong></p>
                            <p>If you didn't request this reset, please ignore this email. Your password will remain unchanged.</p>
                            <hr style='border: none; border-top: 1px solid #eee; margin: 20px 0;'>
                            <p style='color: #666; font-size: 12px;'>
                                Toumai NGO - Making a Difference in Communities<br>
                                Email: leonelnoubarebayedavid@gmail.com
                            </p>
                        </div>
                    ";
                    
                    $mail->AltBody = "Password Reset Request\n\nHello {$user['name']},\n\nYou requested to reset your password for your Toumai NGO account.\n\nReset your password here: $reset_link\n\nThis link will expire in 1 hour.\n\nIf you didn't request this reset, please ignore this email.";

                    if ($mail->send()) {
                        $success = "Password reset link sent to your email. Please check your inbox (including spam folder).";
                    } else {
                        throw new Exception("Failed to send email. Please try again later.");
                    }
                } catch (Exception $e) {
                    // If email fails, provide manual instructions
                    $success = "We couldn't send the email, but here's your reset link: 
                                <br><strong><a href='$reset_link'>$reset_link</a></strong>
                                <br><small>This link expires in 1 hour.</small>";
                    error_log("Password reset email failed: " . $e->getMessage());
                }
            } else {
                // PHPMailer not available - show manual reset link
                $success = "Email service unavailable. Please use this reset link: 
                            <br><strong><a href='$reset_link'>$reset_link</a></strong>
                            <br><small>This link expires in 1 hour.</small>";
            }
        }

    } catch (PDOException $e) {
        $error = "Database error. Please try again.";
        error_log("Forgot password PDO error: " . $e->getMessage());
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | Toumai NGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .auth-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }
        .card-header {
            background: linear-gradient(to right, #2c3e50, #3498db);
            border-radius: 15px 15px 0 0 !important;
            padding: 25px;
            color: white;
            text-align: center;
        }
        .form-control:focus {
            border-color: #3498db;
            box-shadow: 0 0 0 0.25rem rgba(52, 152, 219, 0.25);
        }
        .btn-primary {
            background: linear-gradient(to right, #2c3e50, #3498db);
            border: none;
            padding: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .alert-success a {
            word-break: break-all;
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-6 col-lg-5">
                    <div class="card shadow">
                        <div class="card-header">
                            <h3 class="mb-2"><i class="fas fa-key me-2"></i>Reset Your Password</h3>
                            <p class="mb-0">Toumai NGO Account Recovery</p>
                        </div>
                        <div class="card-body p-4">
                            <?php if ($error): ?>
                                <div class="alert alert-danger d-flex align-items-center">
                                    <i class="fas fa-exclamation-circle me-2"></i>
                                    <div><?= $error ?></div>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($success): ?>
                                <div class="alert alert-success">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-check-circle me-2"></i>
                                        <div><?= $success ?></div>
                                    </div>
                                    <?php if (strpos($success, 'http') !== false): ?>
                                        <div class="mt-3 p-3 bg-light rounded">
                                            <small class="text-muted">
                                                <strong>Important:</strong> Copy this link if you can't click it. It will expire in 1 hour.
                                            </small>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="text-center mt-3">
                                    <a href="login.php" class="btn btn-primary">
                                        <i class="fas fa-arrow-left me-2"></i>Back to Login
                                    </a>
                                </div>
                            <?php else: ?>
                                <p class="text-muted mb-4">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Enter your email address and we'll send you a link to reset your password.
                                </p>
                                <form method="POST">
                                    <div class="mb-4">
                                        <label for="email" class="form-label">
                                            <i class="fas fa-envelope me-1"></i>Email Address
                                        </label>
                                        <input type="email" class="form-control" id="email" name="email" 
                                               required value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>"
                                               placeholder="Enter your registered email">
                                    </div>
                                    <div class="d-grid gap-2">
                                        <button type="submit" class="btn btn-primary py-2">
                                            <i class="fas fa-paper-plane me-2"></i>Send Reset Link
                                        </button>
                                    </div>
                                </form>
                                <div class="text-center mt-4">
                                    <a href="login.php" class="text-decoration-none">
                                        <i class="fas fa-arrow-left me-1"></i>Back to Login
                                    </a>
                                    <div class="mt-2">
                                        <small class="text-muted">Don't have an account? 
                                            <a href="register.php" class="text-decoration-none">Register here</a>
                                        </small>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Security Notice -->
                    <div class="text-center mt-4">
                        <small class="text-white-50">
                            <i class="fas fa-shield-alt me-1"></i>
                            For security reasons, reset links expire after 1 hour.
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Prevent form resubmission on page refresh
        if (window.history.replaceState) {
            window.history.replaceState(null, null, window.location.href);
        }
        
        // Auto-focus email field
        document.addEventListener('DOMContentLoaded', function() {
            const emailField = document.getElementById('email');
            if (emailField && !emailField.value) {
                emailField.focus();
            }
        });
    </script>
</body>
</html>