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
$assignments = getVolunteerAssignments($uid, 500);
$success_message = '';
$error_message = '';

// Get current availability settings
$stmt = $pdo->prepare("SELECT availability, availability_details FROM users WHERE id = ?");
$stmt->execute([$uid]);
$user = $stmt->fetch();
$current_availability = $user['availability'] ?? 'flexible';
$availability_details = json_decode($user['availability_details'] ?? '{}', true) ?: [];

// Handle form submission for availability update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_availability'])) {
    $new_availability = $_POST['availability'] ?? 'flexible';
    $days = $_POST['days'] ?? [];
    $time_slots = $_POST['time_slots'] ?? [];
    $notes = trim($_POST['availability_notes'] ?? '');
    
    // Prepare availability details as JSON
    $details = [
        'days' => $days,
        'time_slots' => $time_slots,
        'notes' => $notes,
        'updated_at' => date('Y-m-d H:i:s')
    ];
    
    try {
        // Check if availability_details column exists
        $check = $pdo->query("SHOW COLUMNS FROM users LIKE 'availability_details'");
        if ($check->rowCount() === 0) {
            // Add the column if it doesn't exist
            $pdo->exec("ALTER TABLE users ADD COLUMN availability_details JSON DEFAULT NULL");
        }
        
        // Update user availability
        $stmt = $pdo->prepare("UPDATE users SET availability = ?, availability_details = ? WHERE id = ?");
        $stmt->execute([$new_availability, json_encode($details), $uid]);
        
        $success_message = "Your availability has been updated successfully!";
        $current_availability = $new_availability;
        $availability_details = $details;
    } catch (PDOException $e) {
        $error_message = "Error updating availability: " . $e->getMessage();
    }
}
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Schedule & Availability | Toumai NGO</title>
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
                <h2><i class="bi bi-calendar-week me-2"></i>Schedule & Availability</h2>
            </div>
            
            <?php if ($success_message): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success_message) ?></div>
            <?php endif; ?>
            
            <?php if ($error_message): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error_message) ?></div>
            <?php endif; ?>
            
            <div class="row g-4">
                <!-- Availability Management Section -->
                <div class="col-md-5">
                    <div class="card shadow-sm">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">Manage Your Availability</h5>
                        </div>
                        <div class="card-body">
                            <form method="post" action="">
                                <div class="mb-3">
                                    <label class="form-label">General Availability</label>
                                    <select name="availability" class="form-select">
                                        <option value="full-time" <?= $current_availability === 'full-time' ? 'selected' : '' ?>>Full-time</option>
                                        <option value="part-time" <?= $current_availability === 'part-time' ? 'selected' : '' ?>>Part-time</option>
                                        <option value="weekends" <?= $current_availability === 'weekends' ? 'selected' : '' ?>>Weekends Only</option>
                                        <option value="evenings" <?= $current_availability === 'evenings' ? 'selected' : '' ?>>Evenings Only</option>
                                        <option value="flexible" <?= $current_availability === 'flexible' ? 'selected' : '' ?>>Flexible</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Available Days</label>
                                    <div class="d-flex flex-wrap gap-2">
                                        <?php 
                                        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
                                        $selected_days = $availability_details['days'] ?? [];
                                        foreach ($days as $day): 
                                        ?>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="days[]" value="<?= $day ?>" id="day_<?= $day ?>" 
                                                <?= in_array($day, $selected_days) ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="day_<?= $day ?>"><?= $day ?></label>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Preferred Time Slots</label>
                                    <div class="d-flex flex-wrap gap-2">
                                        <?php 
                                        $slots = ['Morning (8AM-12PM)', 'Afternoon (12PM-5PM)', 'Evening (5PM-9PM)'];
                                        $selected_slots = $availability_details['time_slots'] ?? [];
                                        foreach ($slots as $slot): 
                                        ?>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="time_slots[]" value="<?= $slot ?>" id="slot_<?= md5($slot) ?>" 
                                                <?= in_array($slot, $selected_slots) ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="slot_<?= md5($slot) ?>"><?= $slot ?></label>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Additional Notes</label>
                                    <textarea name="availability_notes" class="form-control" rows="3" placeholder="Any specific details about your availability..."><?= htmlspecialchars($availability_details['notes'] ?? '') ?></textarea>
                                </div>
                                
                                <button type="submit" name="update_availability" class="btn btn-primary">
                                    <i class="bi bi-save me-1"></i> Save Availability
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Upcoming Assignments Section -->
                <div class="col-md-7">
                    <div class="card shadow-sm">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0">Your Upcoming Assignments</h5>
                        </div>
                        <div class="card-body p-0">
                            <div class="list-group list-group-flush">
                                <?php foreach ($assignments as $a): ?>
                                    <a class="list-group-item list-group-item-action" href="assignment-details.php?id=<?= (int)$a['id'] ?>">
                                        <div class="d-flex w-100 justify-content-between align-items-center">
                                            <div>
                                                <h6 class="mb-1"><?= htmlspecialchars($a['title'] ?? '') ?></h6>
                                                <p class="mb-1 text-muted small">
                                                    <i class="bi bi-geo-alt me-1"></i>
                                                    <?= htmlspecialchars($a['location'] ?? 'Location TBD') ?>
                                                </p>
                                            </div>
                                            <div class="text-end">
                                                <div class="fw-bold"><?= date('M j', strtotime($a['assignment_date'] ?? 'now')) ?></div>
                                                <small class="text-muted"><?= date('Y', strtotime($a['assignment_date'] ?? 'now')) ?></small>
                                            </div>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                                <?php if (empty($assignments)): ?>
                                    <div class="text-center py-4">
                                        <i class="bi bi-calendar-x text-muted" style="font-size: 2rem;"></i>
                                        <p class="text-muted mt-2">No scheduled assignments.</p>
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