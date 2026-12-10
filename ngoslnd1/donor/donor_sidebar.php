<?php
/**
 * DONOR SIDEBAR WITH PROFILE UPLOAD
 * - Stacked layout
 * - Profile picture upload
 * - No blinking
 */

// 1. Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 2. Start session and verify donor access
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$donorId = $_SESSION['user_id'] ?? 0;
$donorName = htmlspecialchars($_SESSION['name'] ?? 'Donor');
$memberSince = date('M Y', strtotime($_SESSION['created_at'] ?? 'now'));

// 3. Handle profile picture upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_picture'])) {
    $uploadDir = '../assets/images/profile/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
    $fileType = $_FILES['profile_picture']['type'];
    
    if (in_array($fileType, $allowedTypes)) {
        $targetFile = $uploadDir . $donorId . '.jpg';
        if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $targetFile)) {
            $_SESSION['profile_updated'] = true;
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        }
    }
}

// 4. Get profile image path
$defaultImage = 'data:image/svg+xml;base64,' . base64_encode(
    '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">'
    . '<circle cx="50" cy="50" r="50" fill="#e9ecef"/>'
    . '<text x="50" y="60" font-size="50" text-anchor="middle" fill="#495057">'
    . strtoupper(substr($donorName, 0, 1))
    . '</text></svg>'
);

$profileImage = "../assets/images/profile/$donorId.jpg";
$profileImg = (file_exists($profileImage)) ? $profileImage : $defaultImage;

// 5. Get donor badges

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Donor Profile</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .donor-sidebar {
            position: sticky;
            top: 20px;
            z-index: 1000;
        }
        .profile-container {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        .profile-image-wrapper {
            position: relative;
            width: 100px;
            height: 100px;
            margin: 0 auto;
        }
        .profile-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
            border: 3px solid white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .upload-btn {
            position: absolute;
            bottom: 0;
            right: 0;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: #0d6efd;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }
        #uploadForm {
            display: none;
        }
        .badge-container {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            justify-content: center;
        }
    </style>
</head>
<body>
    <div class="donor-sidebar card shadow-sm">
        <div class="card-body profile-container">
            <!-- Profile Picture with Upload -->
            <div class="profile-image-wrapper">
                <img src="<?= $profileImg ?>" 
                     alt="Profile Picture" 
                     class="profile-image"
                     onerror="this.src='<?= $defaultImage ?>'">
                <div class="upload-btn" onclick="document.getElementById('profileUpload').click()">
                    <i class="bi bi-camera"></i>
                </div>
                <form id="uploadForm" action="" method="post" enctype="multipart/form-data">
                    <input type="file" id="profileUpload" name="profile_picture" accept="image/*" 
                           onchange="this.form.submit()" style="display: none;">
                </form>
            </div>

            <!-- Donor Information -->
            <div class="text-center">
                <h5><?= $donorName ?></h5>
                <p class="text-muted">Member since <?= $memberSince ?></p>
                
                <?php if (!empty($badges)): ?>
                    <div class="badge-container">
                        <?php foreach ($badges as $badge): ?>
                            <span class="badge bg-primary">
                                <?= htmlspecialchars($badge['badge_type'] ?? 'Donor') ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Navigation -->
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link" href="dashboard.php">
                        <i class="bi bi-speedometer2 me-2"></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="my_donations.php">
                        <i class="bi bi-cash-coin me-2"></i> My Donations
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="donate.php">
                        <i class="bi bi-cash-coin me-2"></i> Make a financial Donation
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="messages.php">
                        <i class="bi bi-envelope me-2"></i> Messages
                    </a>
                </li>
               
                <li class="nav-item">
                    <a class="nav-link" href="impact.php">
                        <i class="bi bi-graph-up-arrow me-2"></i> Impact
                    </a>
                </li>
                        <li class="nav-item">
            <a class="nav-link" href="../notifications.php">
                <i class="bi bi-bell me-2"></i> Notifications
                <?php 
                if (function_exists('getUnreadNotificationCount')) {
                    $unreadCount = getUnreadNotificationCount($_SESSION['user_id']);
                    if ($unreadCount > 0): 
                ?>
                    <span class="badge bg-danger ms-auto"><?= $unreadCount ?></span>
                <?php endif; } ?>
            </a>
        </li>
        
                <li class="nav-item">
                    <a class="nav-link" href="settings.php">
                        <i class="bi bi-gear me-2"></i> Settings
                    </a>
                </li>
                <li class="nav-item mt-3">
                    <a class="nav-link text-danger" href="../logout.php">
                        <i class="bi bi-box-arrow-right me-2"></i> Logout
                    </a>
                </li>
            </ul>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Initialize tooltips
        document.addEventListener('DOMContentLoaded', function() {
            const uploadBtn = document.querySelector('.upload-btn');
            if (uploadBtn) {
                uploadBtn.setAttribute('title', 'Update profile picture');
                new bootstrap.Tooltip(uploadBtn);
            }
            
            // Show success message if profile was updated
            <?php if (isset($_SESSION['profile_updated'])): ?>
                alert('Profile picture updated successfully!');
                <?php unset($_SESSION['profile_updated']); ?>
            <?php endif; ?>
        });
    </script>
</body>
</html>