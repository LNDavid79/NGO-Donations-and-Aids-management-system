<?php
session_start();
require __DIR__ . '/../includes/config.php';
require __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if user is logged in and is a volunteer
requireLogin();
if ($_SESSION['role'] !== 'volunteer') {
    header("Location: ../login.php");
    exit();
}

$uid = (int)($_SESSION['user_id'] ?? 0);
$success_message = '';
$error_message = '';

// Get volunteer's assignments for the dropdown
try {
    $assignments = getVolunteerAssignments($uid, 100);
} catch (Exception $e) {
    $assignments = [];
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $request_type = $_POST['request_type'] ?? '';
    $assignment_id = !empty($_POST['assignment_id']) ? (int)$_POST['assignment_id'] : null;
    $subject = trim($_POST['subject'] ?? '');
    $details = trim($_POST['details'] ?? '');
    $urgency = $_POST['urgency'] ?? 'normal';
    
    if (empty($subject) || empty($details)) {
        $error_message = "Please provide both subject and details for your request.";
    } else {
        try {
            // Insert into support_requests table (create if doesn't exist)
            $check = $pdo->query("SHOW TABLES LIKE 'support_requests'");
            if ($check->rowCount() === 0) {
                $pdo->exec("
                    CREATE TABLE support_requests (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        volunteer_id INT NOT NULL,
                        assignment_id INT,
                        request_type VARCHAR(50) NOT NULL,
                        subject VARCHAR(255) NOT NULL,
                        details TEXT NOT NULL,
                        urgency ENUM('low', 'normal', 'high') DEFAULT 'normal',
                        status ENUM('pending', 'in_progress', 'resolved') DEFAULT 'pending',
                        admin_notes TEXT,
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                        FOREIGN KEY (volunteer_id) REFERENCES users(id) ON DELETE CASCADE,
                        FOREIGN KEY (assignment_id) REFERENCES donation_tracking(id) ON DELETE SET NULL
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
                ");
            }
            
            $stmt = $pdo->prepare("
                INSERT INTO support_requests 
                (volunteer_id, assignment_id, request_type, subject, details, urgency) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$uid, $assignment_id, $request_type, $subject, $details, $urgency]);
            
            // Also send as a message to admins
            $message_subject = "[{$request_type}] {$subject}";
            $message_body = "Support request from volunteer:\n\n{$details}\n\nUrgency: {$urgency}\n";
            if ($assignment_id) {
                $message_body .= "Related to assignment ID: {$assignment_id}";
            }
            
            // Check if messages table exists and has the right structure
            $stmt = $pdo->prepare("
                INSERT INTO messages (sender_id, recipient_type, subject, message, status)
                VALUES (?, 'all', ?, ?, 'unread')
            ");
            $stmt->execute([$uid, $message_subject, $message_body]);
            
            $success_message = "Your support request has been submitted successfully!";
        } catch (PDOException $e) {
            $error_message = "Error submitting request: " . $e->getMessage();
        }
    }
}

// Get previous requests
try {
    $check = $pdo->query("SHOW TABLES LIKE 'support_requests'");
    if ($check->rowCount() > 0) {
        $stmt = $pdo->prepare("
            SELECT sr.*, dt.title as assignment_title 
            FROM support_requests sr
            LEFT JOIN donation_tracking dt ON sr.assignment_id = dt.id
            WHERE sr.volunteer_id = ?
            ORDER BY sr.created_at DESC
        ");
        $stmt->execute([$uid]);
        $previous_requests = $stmt->fetchAll();
    } else {
        $previous_requests = [];
    }
} catch (PDOException $e) {
    $previous_requests = [];
}
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Request Support | Toumai NGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="css/volunteer_dashboard.css" rel="stylesheet">
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>
    <div class="container-fluid">
      <div class="row">
        <aside class="col-md-3 col-lg-2 pt-4"><?php include __DIR__ . '/sidebar.php'; ?></aside>
        <main class="col-md-9 ms-sm-auto col-lg-10 px-4 pt-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-3 border-bottom">
                <h2><i class="bi bi-question-circle me-2"></i>Request Support</h2>
            </div>
            
            <?php if ($success_message): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success_message) ?></div>
            <?php endif; ?>
            
            <?php if ($error_message): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error_message) ?></div>
            <?php endif; ?>
            
            <div class="row g-4">
                <!-- Request Form -->
                <div class="col-md-6">
                    <div class="card shadow-sm">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">Submit Support Request</h5>
                        </div>
                        <div class="card-body">
                            <form method="post" action="">
                                <div class="mb-3">
                                    <label class="form-label">Request Type</label>
                                    <select name="request_type" class="form-select" required>
                                        <option value="">-- Select Type --</option>
                                        <option value="logistical">Logistical Support</option>
                                        <option value="clarification">Assignment Clarification</option>
                                        <option value="resources">Additional Resources</option>
                                        <option value="technical">Technical Issue</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Related Assignment (Optional)</label>
                                    <select name="assignment_id" class="form-select">
                                        <option value="">-- None --</option>
                                        <?php foreach ($assignments as $a): ?>
                                            <option value="<?= (int)$a['id'] ?>">
                                                <?= htmlspecialchars($a['title'] ?? 'Assignment #' . $a['id']) ?>
                                                (<?= htmlspecialchars($a['assignment_date'] ?? 'No date') ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Subject</label>
                                    <input type="text" name="subject" class="form-control" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Details</label>
                                    <textarea name="details" class="form-control" rows="5" required></textarea>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Urgency</label>
                                    <select name="urgency" class="form-select">
                                        <option value="low">Low</option>
                                        <option value="normal" selected>Normal</option>
                                        <option value="high">High</option>
                                    </select>
                                </div>
                                
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-send me-1"></i> Submit Request
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Previous Requests -->
                <div class="col-md-6">
                    <div class="card shadow-sm">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0">Your Previous Requests</h5>
                        </div>
                        <div class="card-body p-0">
                            <div class="list-group list-group-flush">
                                <?php foreach ($previous_requests as $req): ?>
                                    <div class="list-group-item">
                                        <div class="d-flex w-100 justify-content-between">
                                            <h6 class="mb-1"><?= htmlspecialchars($req['subject']) ?></h6>
                                            <small class="text-muted"><?= date('M j, Y', strtotime($req['created_at'])) ?></small>
                                        </div>
                                        <p class="mb-1 small"><?= htmlspecialchars(substr($req['details'], 0, 100)) ?>...</p>
                                        <div class="d-flex justify-content-between align-items-center mt-2">
                                            <div>
                                                <span class="badge bg-<?= ($req['request_type'] === 'logistical') ? 'primary' : 
                                                    (($req['request_type'] === 'clarification') ? 'info' : 
                                                    (($req['request_type'] === 'resources') ? 'success' : 
                                                    (($req['request_type'] === 'technical') ? 'warning' : 'secondary'))) ?>">
                                                    <?= htmlspecialchars(ucfirst($req['request_type'])) ?>
                                                </span>
                                                <span class="badge bg-<?= ($req['urgency'] === 'high') ? 'danger' : 
                                                    (($req['urgency'] === 'normal') ? 'warning' : 'secondary') ?>">
                                                    <?= htmlspecialchars(ucfirst($req['urgency'])) ?>
                                                </span>
                                            </div>
                                            <span class="badge bg-<?= ($req['status'] === 'resolved') ? 'success' : 
                                                (($req['status'] === 'in_progress') ? 'warning' : 'secondary') ?>">
                                                <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $req['status']))) ?>
                                            </span>
                                        </div>
                                        <?php if (!empty($req['assignment_title'])): ?>
                                            <small class="text-muted">Assignment: <?= htmlspecialchars($req['assignment_title']) ?></small>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                                <?php if (empty($previous_requests)): ?>
                                    <div class="text-center py-4">
                                        <i class="bi bi-inbox text-muted" style="font-size: 2rem;"></i>
                                        <p class="text-muted mt-2">No previous support requests.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
      </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>