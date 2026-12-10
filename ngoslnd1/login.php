<?php
// Start output buffering
session_start();
require 'includes/config.php'; // PDO connection
require 'includes/functions.php';
require 'includes/field_functions.php';

if (!isset($pdo) || !$pdo) {
    die('Database connection not established. Please check includes/config.php.');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
        $password = $_POST['password'] ?? '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Invalid email format");
        }

        // Check user exists
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) {
            throw new Exception("Email not found");
        }

        // Check if email is verified
        if (empty($user['is_verified']) || !$user['is_verified']) {
            throw new Exception("Please verify your email first. <a href='resend-verification.php?email=".urlencode($email)."'>Resend verification email</a>");
        }

        // Verify password
        if (!password_verify($password, $user['password'])) {
            throw new Exception("Incorrect password");
        }

        // Set session variables
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['user_role'] = $user['role']; // Add this for cashier compatibility
        $_SESSION['name'] = $user['name'];
        $_SESSION['last_login'] = time();

        // Normalize role: lowercase, trim, replace spaces with underscores
        $role = strtolower(trim(str_replace(' ', '_', $user['role'])));
        error_log("User ID: {$user['id']}, Email: {$email}, Normalized Role: '$role'"); // Log for debugging

        // Use switch case for role-based redirection
        switch ($role) {
            case 'admin':
                $dashboardPath = 'admin/dashboard.php';
                break;
                // Fix for cashier dashboard path
                case 'cashier':
                    $dashboardPath = 'cashier/cashier_dashboard.php';
                    break;

                // Beneficiary dashboard path is already correct
            case 'donor':
                $dashboardPath = 'donor/dashboard.php';
                break;
                
            case 'field_officer':
                $dashboardPath = 'field/dashboard.php';
                break;
                
            case 'volunteer':
                $dashboardPath = 'volunteer/dashboard.php';
                break;
                

            case 'beneficiary':
                $dashboardPath = 'beneficiary/dashboard.php';
                break;
                
            default:
                error_log("Invalid role for user ID {$user['id']}: '$role'");
                $error = "Invalid user role: '$role'. Please contact support.";
                header("Location: error.php?message=" . urlencode($error));
                exit();
        }

        // Check if dashboard file exists before redirecting
        if (file_exists(__DIR__ . '/' . $dashboardPath)) {
            header("Location: $dashboardPath");
            exit();
        } else {
            error_log("Dashboard file not found for role '$role': " . __DIR__ . '/' . $dashboardPath);
            $error = "Dashboard not found for role: $role. Please contact support.";
            header("Location: error.php?message=" . urlencode($error));
            exit();
        }

    } catch (PDOException $e) {
        $error = "Database error: Please try again later.";
        error_log("PDOException: " . $e->getMessage());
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
    <title>Login | Toumai NGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .auth-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            background-color: #f8f9fa;
        }
        .card {
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .form-control:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-6 col-lg-4">
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <h3 class="text-center mb-0">Login to Your Account</h3>
                        </div>
                        <div class="card-body p-4">
                            <?php if ($error): ?>
                                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                            <?php endif; ?>
                            
                            <form method="POST">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email Address</label>
                                    <input type="email" class="form-control" id="email" name="email" required>
                                </div>
                                <div class="mb-3">
                                    <label for="password" class="form-label">Password</label>
                                    <input type="password" class="form-control" id="password" name="password" required>
                                </div>
                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-primary">Login</button>
                                </div>
                            </form>
                            
                            <div class="text-center mt-3">
                                <a href="forgot-password.php">Forgot password?</a>
                                <div class="mt-2">Don't have an account? <a href="register.php">Register here</a></div>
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