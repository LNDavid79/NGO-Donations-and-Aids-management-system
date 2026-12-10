<?php
session_start();
require '../includes/config.php';
require '../includes/auth.php';
require '../includes/profile_picture_component.php';

// Verify admin access
checkAdminAccess();

$user_id = $_SESSION['user_id'];
$success = $error = '';

// Get current user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Get profile picture info
$profile_info = getUserProfilePicture($user_id, 'admin');

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    try {
        // Validate inputs
        if (empty($name) || empty($email)) {
            throw new Exception("Name and email are required.");
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Invalid email format.");
        }
        
        // Check if email is already taken by another user
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $stmt->execute([$email, $user_id]);
        if ($stmt->fetch()) {
            throw new Exception("Email is already taken by another user.");
        }
        
        // Prepare update query
        $params = [$name, $email, $phone, $address];
        $password_sql = '';
        
        // Handle password update
        if (!empty($new_password)) {
            if (empty($current_password)) {
                throw new Exception("Current password is required to set a new password.");
            }
            
            if (!password_verify($current_password, $user['password'])) {
                throw new Exception("Current password is incorrect.");
            }
            
            if ($new_password !== $confirm_password) {
                throw new Exception("New passwords do not match.");
            }
            
            if (strlen($new_password) < 6) {
                throw new Exception("New password must be at least 6 characters long.");
            }
            
            $password_sql = ', password = ?';
            $params[] = password_hash($new_password, PASSWORD_DEFAULT);
        }
        
        $params[] = $user_id;
        
        $stmt = $pdo->prepare("
            UPDATE users 
            SET name = ?, email = ?, phone = ?, address = ? $password_sql
            WHERE id = ?
        ");
        
        $stmt->execute($params);
        
        // Update session
        $_SESSION['name'] = $name;
        $_SESSION['email'] = $email;
        
        $success = "Profile updated successfully!";
        
        // Refresh user data
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
        
    } catch (PDOException $e) {
        $error = "Database error: " . $e->getMessage();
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
    <title>My Profile | Toumai NGO Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="admin_css/style.css">
</head>
<body>
    <div class="d-flex">
        <?php include 'admin_sidebar.php'; ?>
        
        <div class="main-content">
            <div class="container-fluid py-4">
                <div class="row justify-content-center">
                    <div class="col-md-8">
                        <div class="card shadow">
                            <div class="card-header bg-primary text-white">
                                <h3 class="mb-0"><i class="fas fa-user-circle"></i> My Profile</h3>
                            </div>
                            <div class="card-body">
                                <?php if ($success): ?>
                                    <div class="alert alert-success alert-dismissible fade show">
                                        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if ($error): ?>
                                    <div class="alert alert-danger alert-dismissible fade show">
                                        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
                                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="row">
                                    <div class="col-md-4">
                                        <!-- Profile Picture Section -->
                                        <?php renderProfilePictureUpload($user_id, $profile_info['url']); ?>
                                    </div>
                                    
                                    <div class="col-md-8">
                                        <form method="POST">
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label for="name" class="form-label">Full Name *</label>
                                                    <input type="text" class="form-control" id="name" name="name" 
                                                           value="<?php echo htmlspecialchars($user['name']); ?>" required>
                                                </div>
                                                
                                                <div class="col-md-6 mb-3">
                                                    <label for="email" class="form-label">Email Address *</label>
                                                    <input type="email" class="form-control" id="email" name="email" 
                                                           value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                                </div>
                                                
                                                <div class="col-md-6 mb-3">
                                                    <label for="phone" class="form-label">Phone Number</label>
                                                    <input type="tel" class="form-control" id="phone" name="phone" 
                                                           value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                                                </div>
                                                
                                                <div class="col-md-6 mb-3">
                                                    <label for="role" class="form-label">Role</label>
                                                    <input type="text" class="form-control" value="Administrator" readonly>
                                                </div>
                                                
                                                <div class="col-12 mb-3">
                                                    <label for="address" class="form-label">Address</label>
                                                    <textarea class="form-control" id="address" name="address" rows="2"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                                                </div>
                                                
                                                <div class="col-12">
                                                    <hr>
                                                    <h5>Change Password (Optional)</h5>
                                                </div>
                                                
                                                <div class="col-md-4 mb-3">
                                                    <label for="current_password" class="form-label">Current Password</label>
                                                    <input type="password" class="form-control" id="current_password" name="current_password">
                                                </div>
                                                
                                                <div class="col-md-4 mb-3">
                                                    <label for="new_password" class="form-label">New Password</label>
                                                    <input type="password" class="form-control" id="new_password" name="new_password">
                                                </div>
                                                
                                                <div class="col-md-4 mb-3">
                                                    <label for="confirm_password" class="form-label">Confirm New Password</label>
                                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                                                </div>
                                                
                                                <div class="col-12 mt-3">
                                                    <button type="submit" name="update_profile" class="btn btn-primary px-4">
                                                        <i class="fas fa-save"></i> Update Profile
                                                    </button>
                                                    <a href="dashboard.php" class="btn btn-secondary px-4 ms-2">
                                                        <i class="fas fa-arrow-left"></i> Back to Dashboard
                                                    </a>
                                                </div>
                                            </div>
                                        </form>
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
</body>
</html>