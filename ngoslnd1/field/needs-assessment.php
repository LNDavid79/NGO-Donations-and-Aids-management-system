<?php
session_start();
require_once '../includes/config.php';
require_once '../includes/auth.php';

// Check if user is logged in and is a field officer
if ($_SESSION['role'] !== 'field_officer') {
    header('Location: ../login.php');
    exit();
}

$pageTitle = 'Needs Assessment';

// Get existing assessments
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM needs_assessments WHERE field_agent_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$assessments = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> | Toumai NGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="css/field_agent.css">
</head>
<body>
    <?php include 'field_sidebar.php'; ?>
    
    <div class="main-content">
        <div class="container-fluid py-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3"><?php echo $pageTitle; ?></h1>
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newAssessmentModal">
                    <i class="bi bi-plus-circle me-2"></i>New Assessment
                </button>
            </div>
            
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Location</th>
                                    <th>Assessment Type</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($assessments) > 0): ?>
                                    <?php foreach ($assessments as $assessment): ?>
                                        <tr>
                                            <td><?php echo $assessment['id']; ?></td>
                                            <td><?php echo htmlspecialchars($assessment['location']); ?></td>
                                            <td><?php echo htmlspecialchars($assessment['assessment_type']); ?></td>
                                            <td><?php echo date('M d, Y', strtotime($assessment['created_at'])); ?></td>
                                            <td>
                                                <?php if ($assessment['status'] == 'draft'): ?>
                                                    <span class="badge bg-secondary">Draft</span>
                                                <?php elseif ($assessment['status'] == 'submitted'): ?>
                                                    <span class="badge bg-info">Submitted</span>
                                                <?php elseif ($assessment['status'] == 'reviewed'): ?>
                                                    <span class="badge bg-warning">Under Review</span>
                                                <?php elseif ($assessment['status'] == 'approved'): ?>
                                                    <span class="badge bg-success">Approved</span>
                                                <?php elseif ($assessment['status'] == 'rejected'): ?>
                                                    <span class="badge bg-danger">Rejected</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a href="view-assessment.php" class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <?php if ($assessment['status'] == 'draft'): ?>
                                                <a href="edit-assessment.php?id=<?php echo $assessment['id']; ?>" class="btn btn-sm btn-outline-secondary">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center">No assessments found</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- New Assessment Modal -->
    <div class="modal fade" id="newAssessmentModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">New Needs Assessment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <form id="assessmentForm" action="process_assessment.php" method="post" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label for="assessment_type" class="form-label">Assessment Type</label>
                            <select class="form-select" id="assessment_type" name="assessment_type" required>
                                <option value="">Select Type</option>
                                <option value="community">Community Assessment</option>
                                <option value="household">Household Assessment</option>
                                <option value="emergency">Emergency Assessment</option>
                                <option value="post_distribution">Post-Distribution Assessment</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="location" class="form-label">Location</label>
                            <input type="text" class="form-control" id="location" name="location" required>
                        </div>
                        <div class="mb-3">
                            <label for="gps_location" class="form-label">GPS Location</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="gps_location" name="gps_location" readonly>
                                <button type="button" class="btn btn-outline-secondary" id="getLocation">Get Location</button>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="population" class="form-label">Estimated Population</label>
                            <input type="number" class="form-control" id="population" name="population" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Primary Needs (Select all that apply)</label>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="needs[]" value="food" id="need_food">
                                        <label class="form-check-label" for="need_food">Food</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="needs[]" value="water" id="need_water">
                                        <label class="form-check-label" for="need_water">Water</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="needs[]" value="shelter" id="need_shelter">
                                        <label class="form-check-label" for="need_shelter">Shelter</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="needs[]" value="healthcare" id="need_healthcare">
                                        <label class="form-check-label" for="need_healthcare">Healthcare</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="needs[]" value="sanitation" id="need_sanitation">
                                        <label class="form-check-label" for="need_sanitation">Sanitation</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="needs[]" value="education" id="need_education">
                                        <label class="form-check-label" for="need_education">Education</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="urgency" class="form-label">Urgency Level</label>
                            <select class="form-select" id="urgency" name="urgency" required>
                                <option value="">Select Urgency</option>
                                <option value="low">Low</option>
                                <option value="medium">Medium</option>
                                <option value="high">High</option>
                                <option value="critical">Critical</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">Detailed Description</label>
                            <textarea class="form-control" id="description" name="description" rows="5" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="photos" class="form-label">Photos</label>
                            <input type="file" class="form-control" id="photos" name="photos[]" accept="image/*" multiple>
                        </div>
                        <div class="row">
                            <!-- <div class="col-md-6">
                                <button type="submit" name="save_draft" class="btn btn-secondary w-100">Save as Draft</button>
                            </div> -->
                            <div class="col-md-6">
                                <button type="submit" name="submit" class="btn btn-primary w-100">Submit Assessment</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Get location for assessment
        document.getElementById('getLocation').addEventListener('click', function() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(function(position) {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;
                    document.getElementById('gps_location').value = lat + ',' + lng;
                }, function(error) {
                    alert('Error getting location: ' + error.message);
                });
            } else {
                alert('Geolocation is not supported by this browser.');
            }
        });
    </script>
</body>
</html>