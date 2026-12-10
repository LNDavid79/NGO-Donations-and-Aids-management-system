<?php
session_start();
require '../includes/config.php';
require '../includes/auth.php';
require '../includes/functions.php';

if ($_SESSION['role'] !== 'volunteer') {
    header('Location: ../login.php');
    exit();
}

$volunteerId = $_SESSION['user_id'];
$success = null; $errors = [];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $bio = trim($_POST['bio'] ?? '');
        $skills = trim($_POST['skills'] ?? '');
        $availability = $_POST['availability'] ?? '';
        $preferredAreas = $_POST['preferred_areas'] ?? [];
        $emergencyContact = trim($_POST['emergency_contact'] ?? '');
        $emergencyPhone = trim($_POST['emergency_phone'] ?? '');

        if ($name && $email) {
            // Check email uniqueness
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $volunteerId]);
            if (!$stmt->fetch()) {
                // Start with basic fields that we know exist
                $updateFields = ["name = ?", "email = ?"];
                $updateValues = [$name, $email];
                
                // Add optional fields if they have values
                if ($phone !== '') {
                    $updateFields[] = "phone = ?";
                    $updateValues[] = $phone;
                }
                
                if ($address !== '') {
                    $updateFields[] = "address = ?";
                    $updateValues[] = $address;
                }
                
                // Check if bio column exists before trying to update it
                try {
                    $stmt = $pdo->prepare("SHOW COLUMNS FROM users LIKE 'bio'");
                    $stmt->execute();
                    if ($stmt->fetch()) {
                        $updateFields[] = "bio = ?";
                        $updateValues[] = $bio;
                    }
                } catch (Exception $e) {
                    // Column doesn't exist, skip it
                }
                
                // Check if skills column exists
                try {
                    $stmt = $pdo->prepare("SHOW COLUMNS FROM users LIKE 'skills'");
                    $stmt->execute();
                    if ($stmt->fetch()) {
                        $updateFields[] = "skills = ?";
                        $updateValues[] = $skills;
                    }
                } catch (Exception $e) {
                    // Column doesn't exist, skip it
                }
                
                // Check if availability column exists
                try {
                    $stmt = $pdo->prepare("SHOW COLUMNS FROM users LIKE 'availability'");
                    $stmt->execute();
                    if ($stmt->fetch()) {
                        $updateFields[] = "availability = ?";
                        $updateValues[] = $availability;
                    }
                } catch (Exception $e) {
                    // Column doesn't exist, skip it
                }
                
                // Check if emergency_contact column exists
                try {
                    $stmt = $pdo->prepare("SHOW COLUMNS FROM users LIKE 'emergency_contact'");
                    $stmt->execute();
                    if ($stmt->fetch()) {
                        $updateFields[] = "emergency_contact = ?";
                        $updateValues[] = $emergencyContact;
                    }
                } catch (Exception $e) {
                    // Column doesn't exist, skip it
                }
                
                // Check if emergency_phone column exists
                try {
                    $stmt = $pdo->prepare("SHOW COLUMNS FROM users LIKE 'emergency_phone'");
                    $stmt->execute();
                    if ($stmt->fetch()) {
                        $updateFields[] = "emergency_phone = ?";
                        $updateValues[] = $emergencyPhone;
                    }
                } catch (Exception $e) {
                    // Column doesn't exist, skip it
                }
                
                $updateValues[] = $volunteerId;
                
                $sql = "UPDATE users SET " . implode(', ', $updateFields) . " WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                
                if ($stmt->execute($updateValues)) {
                    // Try to update preferred areas if table exists
                    try {
                        $stmt = $pdo->prepare("SHOW TABLES LIKE 'volunteer_preferences'");
                        $stmt->execute();
                        if ($stmt->fetch()) {
                            $pdo->prepare("DELETE FROM volunteer_preferences WHERE volunteer_id = ?")->execute([$volunteerId]);
                            foreach ($preferredAreas as $area) {
                                $pdo->prepare("INSERT INTO volunteer_preferences (volunteer_id, preference_type, preference_value) VALUES (?, 'area', ?)")->execute([$volunteerId, $area]);
                            }
                        }
                    } catch (Exception $e) {
                        // Table doesn't exist, skip it
                    }
                    
                    $success = 'Profile updated successfully!';
                    $_SESSION['name'] = $name;
                } else {
                    $errors[] = 'Could not update profile.';
                }
            } else {
                $errors[] = 'Email is already in use by another account.';
            }
        } else {
            $errors[] = 'Name and email are required.';
        }
    }

    if ($action === 'upload_photo' && isset($_FILES['profile_photo'])) {
        $file = $_FILES['profile_photo'];
        if ($file['error'] === UPLOAD_ERR_OK) {
            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
            $maxSize = 5 * 1024 * 1024; // 5MB
            
            if (in_array($file['type'], $allowedTypes) && $file['size'] <= $maxSize) {
                $uploadDir = '../assets/uploads/volunteers/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                
                $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
                $filename = 'volunteer_' . $volunteerId . '_' . time() . '.' . $extension;
                $filepath = $uploadDir . $filename;
                
                if (move_uploaded_file($file['tmp_name'], $filepath)) {
                    try {
                        // Check if profile_picture column exists
                        $stmt = $pdo->prepare("SHOW COLUMNS FROM users LIKE 'profile_picture'");
                        $stmt->execute();
                        if ($stmt->fetch()) {
                            $stmt = $pdo->prepare("UPDATE users SET profile_picture = ? WHERE id = ?");
                            if ($stmt->execute([$filename, $volunteerId])) {
                                $success = 'Profile photo updated successfully!';
                            } else {
                                $errors[] = 'Could not update profile photo.';
                            }
                        } else {
                            $errors[] = 'Profile picture feature not available.';
                        }
                    } catch (Exception $e) {
                        $errors[] = 'Profile picture column not available.';
                    }
                } else {
                    $errors[] = 'Could not upload file.';
                }
            } else {
                $errors[] = 'Invalid file type or size (max 5MB).';
            }
        } else {
            $errors[] = 'Error uploading file.';
        }
    }
}

// Get volunteer data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$volunteerId]);
$volunteer = $stmt->fetch();

// Initialize statistics with safe defaults
$totalAssignments = 0;
$completedAssignments = 0;
$totalHours = 0;
$preferredAreas = [];
$recentAssignments = [];

// Try to get volunteer statistics if tables exist
try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_assignments FROM volunteer_assignments WHERE volunteer_id = ?");
    $stmt->execute([$volunteerId]);
    $totalAssignments = $stmt->fetch()['total_assignments'];

    $stmt = $pdo->prepare("SELECT COUNT(*) as completed FROM volunteer_assignments WHERE volunteer_id = ? AND status = 'completed'");
    $stmt->execute([$volunteerId]);
    $completedAssignments = $stmt->fetch()['completed'];

    $stmt = $pdo->prepare("SELECT SUM(hours_worked) as total_hours FROM volunteer_assignments WHERE volunteer_id = ? AND status = 'completed'");
    $stmt->execute([$volunteerId]);
    $totalHours = $stmt->fetch()['total_hours'] ?? 0;

    // Get preferred areas
    $stmt = $pdo->prepare("SELECT preference_value FROM volunteer_preferences WHERE volunteer_id = ? AND preference_type = 'area'");
    $stmt->execute([$volunteerId]);
    $preferredAreas = $stmt->columnCount() > 0 ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];

    // Get recent assignments
    $stmt = $pdo->prepare("SELECT * FROM volunteer_assignments WHERE volunteer_id = ? ORDER BY created_at DESC LIMIT 5");
    $stmt->execute([$volunteerId]);
    $recentAssignments = $stmt->fetchAll();
} catch (Exception $e) {
    // Tables don't exist yet, use default values
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Volunteer Profile | Toumai NGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .profile-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 0;
            margin-bottom: 30px;
        }
        .profile-photo {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid white;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        .default-avatar {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            font-weight: bold;
            border: 4px solid white;
        }
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .skill-tag {
            display: inline-block;
            background: #e9ecef;
            color: #495057;
            padding: 5px 12px;
            border-radius: 20px;
            margin: 2px;
            font-size: 0.9rem;
        }
        .availability-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9rem;
        }
        .form-section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .photo-upload {
            position: relative;
            display: inline-block;
        }
        .photo-upload input[type="file"] {
            position: absolute;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }
        .photo-upload-label {
            display: inline-block;
            padding: 10px 20px;
            background: rgba(255,255,255,0.2);
            color: white;
            border-radius: 25px;
            cursor: pointer;
            transition: background 0.3s;
        }
        .photo-upload-label:hover {
            background: rgba(255,255,255,0.3);
        }
    </style>
</head>
<body class="bg-light">
    <?php include '../includes/navbar.php'; ?>

    <div class="container py-4">
        <!-- Profile Header -->
        <div class="profile-header text-center">
            <div class="row align-items-center">
                <div class="col-md-3">
                    <?php if (!empty($volunteer['profile_picture'])): ?>
                        <img src="../assets/uploads/volunteers/<?= htmlspecialchars($volunteer['profile_picture']) ?>" 
                             alt="Profile Photo" class="profile-photo">
                    <?php else: ?>
                        <div class="default-avatar mx-auto">
                            <?= strtoupper(substr($volunteer['name'], 0, 1)) ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" enctype="multipart/form-data" class="mt-3">
                        <input type="hidden" name="action" value="upload_photo">
                        <div class="photo-upload">
                            <input type="file" name="profile_photo" accept="image/*" id="profile_photo">
                            <label for="profile_photo" class="photo-upload-label">
                                <i class="bi bi-camera me-2"></i>Change Photo
                            </label>
                        </div>
                    </form>
                </div>
                <div class="col-md-9 text-start">
                    <h1 class="display-5 fw-bold mb-2"><?= htmlspecialchars($volunteer['name']) ?></h1>
                    <p class="lead mb-3">Volunteer since <?= date('F Y', strtotime($volunteer['created_at'])) ?></p>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="stat-card">
                                <h3 class="text-primary fw-bold"><?= $totalAssignments ?></h3>
                                <p class="mb-0">Total Assignments</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="stat-card">
                                <h3 class="text-success fw-bold"><?= $completedAssignments ?></h3>
                                <p class="mb-0">Completed</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="stat-card">
                                <h3 class="text-info fw-bold"><?= $totalHours ?></h3>
                                <p class="mb-0">Hours Contributed</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
        <?php if ($errors): ?><div class="alert alert-danger"><?= htmlspecialchars(implode('<br>', $errors)) ?></div><?php endif; ?>

        <div class="row">
            <div class="col-lg-8">
                <!-- Personal Information -->
                <div class="form-section">
                    <h3 class="mb-4">
                        <i class="bi bi-person-circle me-2"></i>Personal Information
                    </h3>
                    <form method="POST">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Full Name *</label>
                                <input type="text" name="name" class="form-control" 
                                       value="<?= htmlspecialchars($volunteer['name']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email Address *</label>
                                <input type="email" name="email" class="form-control" 
                                       value="<?= htmlspecialchars($volunteer['email']) ?>" required>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Phone Number</label>
                                <input type="tel" name="phone" class="form-control" 
                                       value="<?= htmlspecialchars($volunteer['phone'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Availability</label>
                                <select name="availability" class="form-select">
                                    <option value="">Select Availability</option>
                                    <option value="full-time" <?= ($volunteer['availability'] ?? '') === 'full-time' ? 'selected' : '' ?>>Full-time</option>
                                    <option value="part-time" <?= ($volunteer['availability'] ?? '') === 'part-time' ? 'selected' : '' ?>>Part-time</option>
                                    <option value="weekends" <?= ($volunteer['availability'] ?? '') === 'weekends' ? 'selected' : '' ?>>Weekends Only</option>
                                    <option value="flexible" <?= ($volunteer['availability'] ?? '') === 'flexible' ? 'selected' : '' ?>>Flexible</option>
                                    <option value="evenings" <?= ($volunteer['availability'] ?? '') === 'evenings' ? 'selected' : '' ?>>Evenings Only</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Address</label>
                            <input type="text" name="address" class="form-control" 
                                   value="<?= htmlspecialchars($volunteer['address'] ?? '') ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Bio</label>
                            <textarea name="bio" class="form-control" rows="4" 
                                      placeholder="Tell us about yourself, your motivation for volunteering, and any relevant experience..."><?= htmlspecialchars($volunteer['bio'] ?? '') ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Skills & Expertise</label>
                            <textarea name="skills" class="form-control" rows="3" 
                                      placeholder="List your skills, certifications, languages spoken, and areas of expertise..."><?= htmlspecialchars($volunteer['skills'] ?? '') ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Preferred Areas of Service</label>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="preferred_areas[]" value="education" 
                                               <?= in_array('education', $preferredAreas) ? 'checked' : '' ?>>
                                        <label class="form-check-label">Education</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="preferred_areas[]" value="healthcare" 
                                               <?= in_array('healthcare', $preferredAreas) ? 'checked' : '' ?>>
                                        <label class="form-check-label">Healthcare</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="preferred_areas[]" value="disaster_relief" 
                                               <?= in_array('disaster_relief', $preferredAreas) ? 'checked' : '' ?>>
                                        <label class="form-check-label">Disaster Relief</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="preferred_areas[]" value="community_development" 
                                               <?= in_array('community_development', $preferredAreas) ? 'checked' : '' ?>>
                                        <label class="form-check-label">Community Development</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="preferred_areas[]" value="food_distribution" 
                                               <?= in_array('food_distribution', $preferredAreas) ? 'checked' : '' ?>>
                                        <label class="form-check-label">Food Distribution</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="preferred_areas[]" value="administration" 
                                               <?= in_array('administration', $preferredAreas) ? 'checked' : '' ?>>
                                        <label class="form-check-label">Administration</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="preferred_areas[]" value="fundraising" 
                                               <?= in_array('fundraising', $preferredAreas) ? 'checked' : '' ?>>
                                        <label class="form-check-label">Fundraising</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="preferred_areas[]" value="translation" 
                                               <?= in_array('translation', $preferredAreas) ? 'checked' : '' ?>>
                                        <label class="form-check-label">Translation</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="preferred_areas[]" value="transportation" 
                                               <?= in_array('transportation', $preferredAreas) ? 'checked' : '' ?>>
                                        <label class="form-check-label">Transportation</label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Emergency Contact Name</label>
                                <input type="text" name="emergency_contact" class="form-control" 
                                       value="<?= htmlspecialchars($volunteer['emergency_contact'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Emergency Contact Phone</label>
                                <input type="tel" name="emergency_phone" class="form-control" 
                                       value="<?= htmlspecialchars($volunteer['emergency_phone'] ?? '') ?>">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-2"></i>Update Profile
                        </button>
                    </form>
                </div>

                <!-- Recent Assignments -->
                <div class="form-section">
                    <h3 class="mb-4">
                        <i class="bi bi-list-task me-2"></i>Recent Assignments
                    </h3>
                    <?php if (empty($recentAssignments)): ?>
                        <div class="text-center py-4">
                            <i class="bi bi-inbox text-muted" style="font-size: 3rem;"></i>
                            <p class="text-muted mt-2">No assignments yet. Check back soon for volunteer opportunities!</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Date</th>
                                        <th>Assignment</th>
                                        <th>Location</th>
                                        <th>Status</th>
                                        <th>Hours</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentAssignments as $assignment): ?>
                                    <tr>
                                        <td><?= date('M j, Y', strtotime($assignment['created_at'])) ?></td>
                                        <td><?= htmlspecialchars($assignment['title'] ?? 'Volunteer Assignment') ?></td>
                                        <td><?= htmlspecialchars($assignment['location'] ?? 'N/A') ?></td>
                                        <td>
                                            <span class="badge bg-<?= 
                                                $assignment['status'] === 'completed' ? 'success' : 
                                                ($assignment['status'] === 'in_progress' ? 'warning' : 'secondary') 
                                            ?>">
                                                <?= ucfirst($assignment['status']) ?>
                                            </span>
                                        </td>
                                        <td><?= $assignment['hours_worked'] ?? 'N/A' ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-lg-4">
                <!-- Quick Stats -->
                <div class="form-section">
                    <h4 class="mb-3">
                        <i class="bi bi-graph-up me-2"></i>Volunteer Stats
                    </h4>
                    <div class="row text-center">
                        <div class="col-6 mb-3">
                            <div class="stat-card">
                                <h5 class="text-primary"><?= $totalAssignments ?></h5>
                                <small>Assignments</small>
                            </div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="stat-card">
                                <h5 class="text-success"><?= $completedAssignments ?></h5>
                                <small>Completed</small>
                            </div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="stat-card">
                                <h5 class="text-info"><?= $totalHours ?></h5>
                                <small>Hours</small>
                            </div>
                        </div>
                        <div class="col-6 mb-3">
                            <div class="stat-card">
                                <h5 class="text-warning"><?= count($preferredAreas) ?></h5>
                                <small>Areas</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Current Status -->
                <div class="form-section">
                    <h4 class="mb-3">
                        <i class="bi bi-info-circle me-2"></i>Current Status
                    </h4>
                    <div class="mb-3">
                        <strong>Availability:</strong><br>
                        <?php if (!empty($volunteer['availability'] ?? '')): ?>
                            <span class="availability-badge bg-<?= 
                                ($volunteer['availability'] ?? '') === 'full-time' ? 'success' : 
                                (($volunteer['availability'] ?? '') === 'part-time' ? 'warning' : 'info') 
                            ?>">
                                <?= ucfirst(str_replace('_', ' ', $volunteer['availability'] ?? '')) ?>
                            </span>
                        <?php else: ?>
                            <span class="text-muted">Not specified</span>
                        <?php endif; ?>
                    </div>
                    
                    <?php if ($preferredAreas): ?>
                    <div class="mb-3">
                        <strong>Preferred Areas:</strong><br>
                        <?php foreach ($preferredAreas as $area): ?>
                            <span class="skill-tag"><?= ucfirst(str_replace('_', ' ', $area)) ?></span>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($volunteer['skills'] ?? '')): ?>
                    <div class="mb-3">
                        <strong>Skills:</strong><br>
                        <?php 
                        $skills = explode(',', $volunteer['skills'] ?? '');
                        foreach (array_slice($skills, 0, 5) as $skill): ?>
                            <span class="skill-tag"><?= htmlspecialchars(trim($skill)) ?></span>
                        <?php endforeach; ?>
                        <?php if (count($skills) > 5): ?>
                            <span class="skill-tag">+<?= count($skills) - 5 ?> more</span>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Quick Actions -->
                <div class="form-section">
                    <h4 class="mb-3">
                        <i class="bi bi-lightning me-2"></i>Quick Actions
                    </h4>
                    <div class="d-grid gap-2">
                        <a href="assignments.php" class="btn btn-outline-primary">
                            <i class="bi bi-list-task me-2"></i>View All Assignments
                        </a>
                        <a href="schedule.php" class="btn btn-outline-success">
                            <i class="bi bi-calendar me-2"></i>My Schedule
                        </a>
                        <a href="dashboard.php" class="btn btn-outline-info">
                            <i class="bi bi-speedometer2 me-2"></i>Dashboard
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-submit photo upload
        document.getElementById('profile_photo').addEventListener('change', function() {
            this.form.submit();
        });
    </script>
</body>
</html>