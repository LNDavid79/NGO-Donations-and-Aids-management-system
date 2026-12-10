<?php
session_start();
require '../includes/config.php';
require '../includes/auth.php';
require '../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Verify admin access
checkAdminAccess();

// CSRF Protection
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate CSRF Token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Invalid form submission.";
    } else {
        // Sanitize Inputs
        $name     = htmlspecialchars($_POST['name']);
        $email    = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
        $password = $_POST['password'];
        $gender   = htmlspecialchars($_POST['gender']);
        $age      = (int)$_POST['age'];
        $phone    = htmlspecialchars($_POST['phone'] ?? '');
        $address  = htmlspecialchars($_POST['address'] ?? '');
        $country  = htmlspecialchars($_POST['country'] ?? '');

        // Validation
        if (empty($name) || empty($email) || empty($password) || empty($gender) || empty($age)) {
            $error = "All required fields must be filled.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Invalid email format.";
        } elseif (strlen($password) < 8) {
            $error = "Password must be at least 8 characters.";
        } elseif ($_POST['password'] !== $_POST['confirm_password']) {
            $error = "Passwords do not match.";
        } else {
            try {
                // Check if email exists
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                if ($user) {
                    $error = "Email already registered.";
                } else {
                    // Register new admin user
                    $token = bin2hex(random_bytes(32));
                    $hashed_password = password_hash($password, PASSWORD_BCRYPT);

                    $stmt = $pdo->prepare("INSERT INTO users (role, name, email, password, gender, age, phone, address, country, verification_token, is_verified) 
                                          VALUES ('admin', ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
                    $stmt->execute([$name, $email, $hashed_password, $gender, $age, $phone, $address, $country, $token]);
                    
                    // Log the admin creation
                    $admin_id = $pdo->lastInsertId();
                    $stmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, table_affected, record_id, ip_address) 
                                          VALUES (?, 'create_admin', 'users', ?, ?)");
                    $stmt->execute([$_SESSION['user_id'], $admin_id, $_SERVER['REMOTE_ADDR']]);
                    
                    $success = "New admin account created successfully! The admin can now log in.";
                }
            } catch (PDOException $e) {
                $error = "Database error. Please try again.";
                error_log("PDO Error: " . $e->getMessage());
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Admin Account | Toumai NGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container py-4">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h3 class="mb-0">Create New Admin Account</h3>
                    </div>
                    <div class="card-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?= $error ?></div>
                        <?php endif; ?>
                        
                        <?php if ($success): ?>
                            <div class="alert alert-success"><?= $success ?></div>
                        <?php else: ?>
                            <form method="POST">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                <div class="row g-3">
                                    <!-- Personal Info -->
                                    <div class="col-md-6">
                                        <label for="name" class="form-label">Full Name</label>
                                        <input type="text" class="form-control" id="name" name="name" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="email" class="form-label">Email Address</label>
                                        <input type="email" class="form-control" id="email" name="email" required>
                                    </div>
                                    
                                    <!-- Password -->
                                    <div class="col-md-6">
                                        <label for="password" class="form-label">Password</label>
                                        <input type="password" class="form-control" id="password" name="password" minlength="8" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="confirm_password" class="form-label">Confirm Password</label>
                                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
                                    </div>
                                    
                                    <!-- Demographics -->
                                    <div class="col-md-4">
                                        <label for="gender" class="form-label">Gender</label>
                                        <select class="form-select" id="gender" name="gender" required>
                                            <option value="" disabled selected>Select</option>
                                            <option value="male">Male</option>
                                            <option value="female">Female</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="age" class="form-label">Age</label>
                                        <input type="number" class="form-control" id="age" name="age" min="1" max="120" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="phone" class="form-label">Phone Number</label>
                                        <input type="tel" class="form-control" id="phone" name="phone">
                                    </div>
                                    
                                    <!-- Additional Info -->
                                    <div class="col-md-6">
                                        <label for="address" class="form-label">Address</label>
                                        <input type="text" class="form-control" id="address" name="address">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="country" class="form-label">Country</label>
                                        <input type="text" class="form-control" id="country" name="country" value="Chad">
                                    </div>
                                    
                                    <div class="col-12 mt-4">
                                        <button type="submit" class="btn btn-primary">Create Admin Account</button>
                                        <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                                    </div>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>