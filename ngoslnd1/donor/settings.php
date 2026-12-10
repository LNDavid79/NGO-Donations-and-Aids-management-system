<?php
// settings.php - Fixed Version

session_start();
require '../includes/config.php';
require '../includes/auth.php';
require '../includes/functions.php';

// Verify donor access
if ($_SESSION['role'] !== 'donor') {
    header("Location: ../login.php");
    exit();
}

// Initialize variables with proper null checks
$donorName = isset($_SESSION['name']) ? htmlspecialchars($_SESSION['name']) : '';
$donorEmail = isset($_SESSION['email']) ? htmlspecialchars($_SESSION['email']) : '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Settings | Toumai NGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-lg-3 mb-4">
                <?php include 'donor_sidebar.php'; ?>
            </div>

            <div class="col-lg-9">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0">Account Settings</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="row mb-4">
                                <!-- Profile Information -->
                                <div class="col-md-6">
                                    <h6>Profile Information</h6>
                                    <div class="mb-3">
                                        <label class="form-label">Full Name</label>
                                        <input type="text" class="form-control" 
                                               value="<?= $donorName ?>" readonly>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Email Address</label>
                                        <input type="email" class="form-control" 
                                               value="<?= $donorEmail ?>" >
                                    </div>
                                </div>
                                
                                <!-- Security -->
                                <div class="col-md-6">
                                    <h6>Security</h6>
                                    <div class="mb-3">
                                        <label class="form-label">Password</label>
                                        <a href="change_password.php" class="btn btn-outline-secondary w-100">
                                            Change Password
                                        </a>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Two-Factor Authentication</label>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="twoFactorSwitch">
                                            <label class="form-check-label" for="twoFactorSwitch">Enable 2FA</label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <!-- Notification Preferences -->
                                <div class="col-md-6">
                                    <h6>Notification Preferences</h6>
                                    <div class="mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="emailNotifications" checked>
                                            <label class="form-check-label" for="emailNotifications">Email Notifications</label>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" id="smsNotifications">
                                            <label class="form-check-label" for="smsNotifications">SMS Notifications</label>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Donation Preferences -->
                                <div class="col-md-6">
                                    <h6>Donation Preferences</h6>
                                    <div class="mb-3">
                                        <label class="form-label">Default Donation Type</label>
                                        <select class="form-select" name="default_donation_type">
                                            <option value="money" selected>Money</option>
                                            <option value="food">Food</option>
                                            <option value="medicine">Medicine</option>
                                            <option value="clothing">Clothing</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4">
                                <button type="submit" class="btn btn-primary px-4">Save Changes</button>
                                <a href="dashboard.php" class="btn btn-outline-secondary">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>