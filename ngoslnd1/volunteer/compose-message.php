<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/auth.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'volunteer') {
    header('Location: ../login.php');
    exit();
}

$volunteer_id = $_SESSION['user_id'];
$volunteer_name = $_SESSION['name'];

// Get available recipients (admins and field officers)
try {
    $stmt = $pdo->prepare("
        SELECT id, name, email, role 
        FROM users 
        WHERE role IN ('admin', 'field_officer') 
        AND is_active = 1 
        AND id != ?
        ORDER BY 
            CASE role 
                WHEN 'admin' THEN 1
                WHEN 'field_officer' THEN 2
                ELSE 3
            END,
            name
    ");
    $stmt->execute([$volunteer_id]);
    $recipients = $stmt->fetchAll();
    
    // Group recipients by role
    $admins = [];
    $field_officers = [];
    
    foreach ($recipients as $recipient) {
        if ($recipient['role'] === 'admin') {
            $admins[] = $recipient;
        } elseif ($recipient['role'] === 'field_officer') {
            $field_officers[] = $recipient;
        }
    }
    
} catch (Exception $e) {
    error_log("Recipients error: " . $e->getMessage());
    $recipients = [];
    $admins = [];
    $field_officers = [];
}

// Handle message submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $recipient_id = $_POST['recipient_id'] ?? '';
    $subject = $_POST['subject'] ?? '';
    $message = $_POST['message'] ?? '';
    $priority = $_POST['priority'] ?? 'normal';
    
    if (empty($recipient_id) || empty($subject) || empty($message)) {
        $error_message = "Please fill in all required fields.";
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO messages 
                (sender_id, recipient_id, recipient_type, subject, message, status) 
                VALUES (?, ?, 'specific', ?, ?, 'unread')
            ");
            $stmt->execute([$volunteer_id, $recipient_id, $subject, $message]);
            
            $_SESSION['success_message'] = "Message sent successfully!";
            header("Location: messages.php");
            exit();
        } catch (Exception $e) {
            $error_message = "Error sending message: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Compose Message | TOUMAI NGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .compose-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .quick-contact-card {
            transition: transform 0.2s ease;
        }
        .quick-contact-card:hover {
            transform: translateY(-2px);
        }
        .priority-urgent {
            border-left: 4px solid #dc3545;
        }
        .priority-high {
            border-left: 4px solid #fd7e14;
        }
        .priority-normal {
            border-left: 4px solid #20c997;
        }
        .priority-low {
            border-left: 4px solid #6c757d;
        }
        .very-small {
            font-size: 0.75rem;
        }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-lg-9">
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="h3 mb-1"><i class="bi bi-pencil-square text-primary"></i> Compose Message</h1>
                        <p class="text-muted mb-0">Send messages to administrators or field officers</p>
                    </div>
                    <a href="messages.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> Back to Messages
                    </a>
                </div>

                <!-- Success/Error Messages -->
                <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="bi bi-exclamation-triangle me-2"></i>
                        <?= htmlspecialchars($error_message) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['success_message'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="bi bi-check-circle me-2"></i>
                        <?= htmlspecialchars($_SESSION['success_message']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['success_message']); ?>
                <?php endif; ?>

                <div class="row">
                    <!-- Main Form -->
                    <div class="col-lg-8">
                        <div class="card compose-card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="bi bi-envelope-plus"></i> New Message</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <div class="row">
                                        <div class="col-md-8">
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold">Recipient <span class="text-danger">*</span></label>
                                                <select class="form-select" name="recipient_id" required id="recipientSelect">
                                                    <option value="">Choose a recipient...</option>
                                                    
                                                    <?php if (!empty($admins)): ?>
                                                        <optgroup label="👑 Administrators">
                                                        <?php foreach ($admins as $admin): ?>
                                                            <option value="<?= $admin['id'] ?>">
                                                                <?= htmlspecialchars($admin['name']) ?> - <?= htmlspecialchars($admin['email']) ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                        </optgroup>
                                                    <?php endif; ?>
                                                    
                                                    <?php if (!empty($field_officers)): ?>
                                                        <optgroup label="🌍 Field Officers">
                                                        <?php foreach ($field_officers as $officer): ?>
                                                            <option value="<?= $officer['id'] ?>">
                                                                <?= htmlspecialchars($officer['name']) ?> - <?= htmlspecialchars($officer['email']) ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                        </optgroup>
                                                    <?php endif; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="mb-3">
                                                <label class="form-label fw-semibold">Priority</label>
                                                <select class="form-select" name="priority" id="prioritySelect">
                                                    <option value="low">📋 Low Priority</option>
                                                    <option value="normal" selected>✅ Normal Priority</option>
                                                    <option value="high">⚠️ High Priority</option>
                                                    <option value="urgent">🚨 Urgent</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Subject <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="subject" required 
                                               placeholder="Enter a clear subject line..." id="subjectInput">
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label fw-semibold">Message <span class="text-danger">*</span></label>
                                        <textarea class="form-control" name="message" rows="8" required 
                                                  placeholder="Type your message here..." 
                                                  id="messageInput"></textarea>
                                        <div class="form-text">
                                            <span id="charCount">0</span> characters
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                                        <button type="reset" class="btn btn-outline-danger">
                                            <i class="bi bi-arrow-clockwise"></i> Reset
                                        </button>
                                        <button type="submit" name="send_message" class="btn btn-primary px-4">
                                            <i class="bi bi-send"></i> Send Message
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Sidebar -->
                    <div class="col-lg-4">
                        <!-- Quick Contacts -->
                        <div class="card compose-card mb-4">
                            <div class="card-header bg-success text-white">
                                <h6 class="mb-0"><i class="bi bi-lightning"></i> Quick Contacts</h6>
                            </div>
                            <div class="card-body p-0">
                                <?php if (!empty($admins)): ?>
                                    <div class="p-3 border-bottom">
                                        <h6 class="fw-semibold mb-2">👑 Administrators</h6>
                                        <?php foreach ($admins as $admin): ?>
                                            <div class="d-flex align-items-center mb-2 p-2 rounded quick-contact-card bg-light">
                                                <div class="flex-grow-1">
                                                    <div class="fw-medium small"><?= htmlspecialchars($admin['name']) ?></div>
                                                    <div class="text-muted very-small"><?= htmlspecialchars($admin['email']) ?></div>
                                                </div>
                                                <button type="button" class="btn btn-sm btn-outline-primary quick-select" 
                                                        data-recipient-id="<?= $admin['id'] ?>">
                                                    <i class="bi bi-cursor"></i>
                                                </button>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($field_officers)): ?>
                                    <div class="p-3">
                                        <h6 class="fw-semibold mb-2">🌍 Field Officers</h6>
                                        <?php foreach ($field_officers as $officer): ?>
                                            <div class="d-flex align-items-center mb-2 p-2 rounded quick-contact-card bg-light">
                                                <div class="flex-grow-1">
                                                    <div class="fw-medium small"><?= htmlspecialchars($officer['name']) ?></div>
                                                    <div class="text-muted very-small"><?= htmlspecialchars($officer['email']) ?></div>
                                                </div>
                                                <button type="button" class="btn btn-sm btn-outline-success quick-select" 
                                                        data-recipient-id="<?= $officer['id'] ?>">
                                                    <i class="bi bi-cursor"></i>
                                                </button>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Contact Stats -->
                        <div class="card compose-card">
                            <div class="card-body text-center">
                                <h6 class="fw-semibold">Available Contacts</h6>
                                <div class="row mt-3">
                                    <div class="col-6">
                                        <div class="text-primary fw-bold fs-4"><?= count($admins) ?></div>
                                        <small class="text-muted">Admins</small>
                                    </div>
                                    <div class="col-6">
                                        <div class="text-success fw-bold fs-4"><?= count($field_officers) ?></div>
                                        <small class="text-muted">Field Officers</small>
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
        document.addEventListener('DOMContentLoaded', function() {
            const recipientSelect = document.getElementById('recipientSelect');
            const messageInput = document.getElementById('messageInput');
            const charCount = document.getElementById('charCount');

            // Quick select buttons
            document.querySelectorAll('.quick-select').forEach(button => {
                button.addEventListener('click', function() {
                    const recipientId = this.getAttribute('data-recipient-id');
                    recipientSelect.value = recipientId;
                    alert('Recipient selected!');
                });
            });

            // Character counter
            messageInput.addEventListener('input', function() {
                const length = this.value.length;
                charCount.textContent = length;
            });

            // Auto-suggest subject based on recipient
            recipientSelect.addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                const subjectInput = document.getElementById('subjectInput');
                const optionText = selectedOption.textContent;
                
                if (!subjectInput.value) {
                    if (optionText.includes('Admin')) {
                        subjectInput.placeholder = 'e.g., System Issue, Policy Question...';
                    } else if (optionText.includes('Field Officer')) {
                        subjectInput.placeholder = 'e.g., Field Assignment, Distribution...';
                    }
                }
            });
        });
    </script>
</body>
</html>