<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/auth.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'volunteer') {
    header('Location: ../login.php');
    exit();
}

$volunteer_id = $_SESSION['user_id'];

// Handle interaction submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['log_interaction'])) {
    $title = $_POST['title'] ?? '';
    $description = $_POST['description'] ?? '';
    $location = $_POST['location'] ?? '';
    $interaction_date = $_POST['interaction_date'] ?? date('Y-m-d');
    $hours_worked = $_POST['hours_worked'] ?? 0;
    $notes = $_POST['notes'] ?? '';
    $interaction_type = $_POST['interaction_type'] ?? 'visit';
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO volunteer_assignments 
            (volunteer_id, title, description, location, assignment_date, hours_worked, notes, status, assigned_by)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'completed', ?)
        ");
        $stmt->execute([$volunteer_id, $title, $description, $location, $interaction_date, $hours_worked, $notes, $volunteer_id]);
        
        $_SESSION['success_message'] = "Interaction logged successfully!";
        header("Location: visits.php");
        exit();
    } catch (Exception $e) {
        $error_message = "Error logging interaction: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Interaction | TOUMAI NGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-plus-circle"></i> Log Beneficiary Interaction
                        </h5>
                    </div>
                    <div class="card-body">
                        <!-- Success/Error Messages -->
                        <?php if (isset($error_message)): ?>
                            <div class="alert alert-danger alert-dismissible fade show">
                                <?= htmlspecialchars($error_message) ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <form method="POST">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Interaction Type *</label>
                                        <select class="form-select" name="interaction_type" required>
                                            <option value="visit">Field Visit</option>
                                            <option value="assessment">Needs Assessment</option>
                                            <option value="follow_up">Follow-up Visit</option>
                                            <option value="support">Support Provided</option>
                                            <option value="other">Other Interaction</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Interaction Date *</label>
                                        <input type="date" class="form-control" name="interaction_date" 
                                               value="<?= date('Y-m-d') ?>" required>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Title/Description *</label>
                                <input type="text" class="form-control" name="title" required 
                                       placeholder="e.g., Home Visit with Ahmed Family, Community Needs Assessment">
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Detailed Description</label>
                                <textarea class="form-control" name="description" rows="4" 
                                          placeholder="Describe the interaction, activities conducted, and purpose..."></textarea>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Location *</label>
                                <input type="text" class="form-control" name="location" required 
                                       placeholder="e.g., Village Name, Community Center, District">
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Hours Spent *</label>
                                        <input type="number" class="form-control" name="hours_worked" 
                                               step="0.5" min="0.5" max="24" value="1" required>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Observations & Notes</label>
                                <textarea class="form-control" name="notes" rows="5" 
                                          placeholder="Record your observations, beneficiary needs identified, challenges faced, recommendations, or any follow-up required..."></textarea>
                                <div class="form-text">
                                    Include details about beneficiary conditions, immediate needs, successful interventions, 
                                    or any issues that need attention.
                                </div>
                            </div>

                            <div class="d-flex justify-content-between">
                                <a href="dashboard.php" class="btn btn-secondary">
                                    <i class="bi bi-arrow-left"></i> Back to Dashboard
                                </a>
                                <button type="submit" name="log_interaction" class="btn btn-success">
                                    <i class="bi bi-check-circle"></i> Log Interaction
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Quick Guide -->
                <div class="card mt-4">
                    <div class="card-header bg-info text-white">
                        <h6 class="mb-0"><i class="bi bi-info-circle"></i> Interaction Logging Guide</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <h6>What to Include:</h6>
                                <ul class="small">
                                    <li>Beneficiary names or family details</li>
                                    <li>Specific needs identified</li>
                                    <li>Support provided</li>
                                    <li>Challenges observed</li>
                                    <li>Follow-up requirements</li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <h6>Best Practices:</h6>
                                <ul class="small">
                                    <li>Be specific and detailed</li>
                                    <li>Include both positive and concerning observations</li>
                                    <li>Note any urgent needs</li>
                                    <li>Record accurate time spent</li>
                                    <li>Maintain beneficiary confidentiality</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>