<?php
session_start();
require '../includes/config.php';
require '../includes/auth.php';
require '../includes/functions.php';

// Verify donor access
if ($_SESSION['role'] !== 'donor') {
    header("Location: ../login.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);

    if (empty($subject) || empty($message)) {
        $error = "Subject and message are required";
    } else {
        try {
            // Use the unified messages table - message goes to NGO admins (recipient_id NULL means to be assigned)
            $stmt = $pdo->prepare("INSERT INTO messages (sender_id, subject, message, recipient_type, status) VALUES (?, ?, ?, 'specific', 'unread')");
            $stmt->execute([$_SESSION['user_id'], $subject, $message]);
            
            $success = "Message sent successfully to NGO administrators!";
            $_POST = []; // Clear form
            
        } catch (PDOException $e) {
            $error = "Error sending message. Please try again.";
            error_log("Message send error: " . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Compose Message | Toumai NGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/css/donor-dashboard.css" rel="stylesheet">
    <style>
        .info-box {
            background: linear-gradient(135deg, #e3f2fd 0%, #bbdefb 100%);
            border-left: 4px solid #2196f3;
            border-radius: 8px;
        }
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .card-header {
            border-radius: 12px 12px 0 0 !important;
            background: linear-gradient(135deg, #1976d2 0%, #0d47a1 100%);
        }
        .btn-primary {
            background: linear-gradient(135deg, #1976d2 0%, #0d47a1 100%);
            border: none;
            padding: 10px 25px;
            font-weight: 600;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #1565c0 0%, #083c7a 100%);
            transform: translateY(-2px);
            transition: all 0.3s ease;
        }
        .form-control:focus {
            border-color: #1976d2;
            box-shadow: 0 0 0 0.2rem rgba(25, 118, 210, 0.25);
        }
    </style>
</head>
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
                <div class="card shadow-lg">
                    <div class="card-header bg-primary text-white">
                        <div class="d-flex align-items-center">
                            <i class="bi bi-chat-dots me-2" style="font-size: 1.5rem;"></i>
                            <h5 class="mb-0">Compose Message to NGO</h5>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <?php if ($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <i class="bi bi-exclamation-triangle me-2"></i>
                                <?= $error ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <i class="bi bi-check-circle me-2"></i>
                                <?= $success ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <form method="POST" class="needs-validation" novalidate>
                            <div class="mb-4">
                                <label for="subject" class="form-label fw-semibold">
                                    <i class="bi bi-chat-text me-1"></i>Subject
                                </label>
                                <input type="text" class="form-control form-control-lg" id="subject" name="subject" 
                                       value="<?= htmlspecialchars($_POST['subject'] ?? '') ?>" 
                                       placeholder="Enter message subject" required>
                                <div class="invalid-feedback">Please enter a subject for your message.</div>
                            </div>
                            
                            <div class="mb-4">
                                <label for="message" class="form-label fw-semibold">
                                    <i class="bi bi-chat-left-text me-1"></i>Message
                                </label>
                                <textarea class="form-control" id="message" name="message" rows="8" 
                                          placeholder="Type your message to the NGO administrators here..." 
                                          required><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea>
                                <div class="invalid-feedback">Please enter your message.</div>
                                <div class="form-text">Your message will be reviewed by our administration team.</div>
                            </div>
                            
                            <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                                <div>
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="bi bi-send me-2"></i>Send Message
                                    </button>
                                    <a href="messages.php" class="btn btn-outline-secondary btn-lg ms-2">
                                        <i class="bi bi-arrow-left me-2"></i>Cancel
                                    </a>
                                </div>
                                <div class="text-muted">
                                    <small><i class="bi bi-info-circle me-1"></i>All messages are secure</small>
                                </div>
                            </div>
                        </form>
                        
                        <div class="mt-5 p-4 info-box">
                            <h6 class="fw-bold mb-3">
                                <i class="bi bi-info-circle-fill me-2 text-primary"></i>
                                About Messaging
                            </h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="d-flex mb-2">
                                        <i class="bi bi-shield-check text-success me-2"></i>
                                        <span><strong>Secure:</strong> All messages are encrypted and private</span>
                                    </div>
                                    <div class="d-flex mb-2">
                                        <i class="bi bi-clock-history text-info me-2"></i>
                                        <span><strong>Response Time:</strong> Typically within 24-48 hours</span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="d-flex mb-2">
                                        <i class="bi bi-people text-primary me-2"></i>
                                        <span><strong>Recipients:</strong> NGO Administration Team</span>
                                    </div>
                                    <div class="d-flex mb-2">
                                        <i class="bi bi-chat-dots text-warning me-2"></i>
                                        <span><strong>Tracking:</strong> View responses in your message inbox</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Bootstrap form validation
        (function () {
            'use strict'
            var forms = document.querySelectorAll('.needs-validation')
            Array.prototype.slice.call(forms)
                .forEach(function (form) {
                    form.addEventListener('submit', function (event) {
                        if (!form.checkValidity()) {
                            event.preventDefault()
                            event.stopPropagation()
                        }
                        form.classList.add('was-validated')
                    }, false)
                })
        })()
        
        // Character counter for message
        const messageTextarea = document.getElementById('message');
        const charCount = document.createElement('div');
        charCount.className = 'form-text text-end';
        charCount.innerHTML = 'Character count: <span id="charCount">0</span>';
        messageTextarea.parentNode.appendChild(charCount);
        
        messageTextarea.addEventListener('input', function() {
            document.getElementById('charCount').textContent = this.value.length;
        });
    </script>
</body>
</html>