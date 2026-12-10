<?php
session_start();
require 'includes/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Get user information
$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];
$user_name = $_SESSION['name'];

// Get basic stats for the dashboard
try {
    // Total campaigns
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_campaigns FROM campaigns WHERE status = 'active'");
    $stmt->execute();
    $total_campaigns = $stmt->fetch()['total_campaigns'];

    // Total donations (if user is admin or has permission)
    $total_donations = 0;
    if (in_array($user_role, ['admin', 'cashier'])) {
        $stmt = $pdo->prepare("SELECT COUNT(*) as total_donations FROM donations WHERE status = 'completed'");
        $stmt->execute();
        $total_donations = $stmt->fetch()['total_donations'];
    }

    // User-specific stats
    if ($user_role === 'donor') {
        $stmt = $pdo->prepare("SELECT COUNT(*) as user_donations FROM donations WHERE user_id = ? AND status = 'completed'");
        $stmt->execute([$user_id]);
        $user_donations = $stmt->fetch()['user_donations'];
    }

} catch (PDOException $e) {
    error_log("Dashboard stats error: " . $e->getMessage());
    $total_campaigns = 0;
    $total_donations = 0;
    $user_donations = 0;
}

// Role-based dashboard paths
$role_dashboards = [
    'admin' => 'admin/dashboard.php',
    'donor' => 'donor/dashboard.php',
    'field_officer' => 'field/dashboard.php',
    'beneficiary' => 'beneficiary/dashboard.php',
    'volunteer' => 'volunteer/dashboard.php',
    'cashier' => 'cashier/cashier_dashboard.php'
];

// Redirect to specific dashboard if accessed directly
$current_page = basename($_SERVER['PHP_SELF']);
if ($current_page === 'dashboard.php' && isset($role_dashboards[$user_role])) {
    $specific_dashboard = $role_dashboards[$user_role];
    if (file_exists($specific_dashboard)) {
        header("Location: $specific_dashboard");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | TOUMAI NGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .dashboard-header {
            background: linear-gradient(135deg, #1e6b52 0%, #2d8c6c 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }
        .stat-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
            margin-bottom: 2rem;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .quick-action-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            height: 100%;
        }
        .quick-action-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 12px rgba(0,0,0,0.15);
        }
        .role-badge {
            font-size: 0.9rem;
            padding: 0.5rem 1rem;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-hands-helping me-2"></i>TOUMAI NGO
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="about.php">About Us</a></li>
                    <li class="nav-item"><a class="nav-link" href="campaigns.php">Campaigns</a></li>
                    <li class="nav-item"><a class="nav-link" href="contact.php">Contact</a></li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle me-1"></i><?= htmlspecialchars($user_name) ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="dashboard.php"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a></li>
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i>My Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Dashboard Header -->
    <div class="dashboard-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="display-5 fw-bold">Welcome, <?= htmlspecialchars($user_name) ?>!</h1>
                    <p class="lead mb-0">TOUMAI NGO - Supporting Refugees, Returnees, and IDPs in Chad</p>
                </div>
                <div class="col-md-4 text-md-end">
                    <span class="badge bg-light text-dark role-badge">
                        <i class="fas fa-user-tag me-1"></i><?= ucfirst($user_role) ?>
                    </span>
                    <div class="mt-2">
                        <small>Last login: <?= date('M j, Y g:i A', $_SESSION['last_login']) ?></small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Dashboard Content -->
    <div class="container">
        <!-- Statistics Cards -->
        <div class="row mb-5">
            <div class="col-md-4">
                <div class="card stat-card bg-primary text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h5 class="card-title">Active Campaigns</h5>
                                <h2 class="card-text"><?= $total_campaigns ?></h2>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-campaignbell fa-2x opacity-50"></i>
                            </div>
                        </div>
                        <p class="card-text">Ongoing humanitarian efforts</p>
                    </div>
                </div>
            </div>

            <?php if (in_array($user_role, ['admin', 'cashier', 'donor'])): ?>
            <div class="col-md-4">
                <div class="card stat-card bg-success text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h5 class="card-title">
                                    <?= $user_role === 'donor' ? 'My Donations' : 'Total Donations' ?>
                                </h5>
                                <h2 class="card-text">
                                    <?= $user_role === 'donor' ? ($user_donations ?? 0) : $total_donations ?>
                                </h2>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-donate fa-2x opacity-50"></i>
                            </div>
                        </div>
                        <p class="card-text">
                            <?= $user_role === 'donor' ? 'Contributions made' : 'Successful transactions' ?>
                        </p>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="col-md-4">
                <div class="card stat-card bg-info text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h5 class="card-title">My Role</h5>
                                <h2 class="card-text"><?= ucfirst($user_role) ?></h2>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-user-shield fa-2x opacity-50"></i>
                            </div>
                        </div>
                        <p class="card-text">Account type and permissions</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mb-5">
            <div class="col-12">
                <h3 class="mb-4">Quick Actions</h3>
                <div class="row g-3">
                    <!-- Common actions for all roles -->
                    <div class="col-lg-3 col-md-6">
                        <div class="card quick-action-card">
                            <div class="card-body text-center">
                                <i class="fas fa-campaignbell fa-3x text-primary mb-3"></i>
                                <h5>View Campaigns</h5>
                                <p class="text-muted">Browse active humanitarian campaigns</p>
                                <a href="campaigns.php" class="btn btn-outline-primary btn-sm">Explore</a>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="card quick-action-card">
                            <div class="card-body text-center">
                                <i class="fas fa-user fa-3x text-success mb-3"></i>
                                <h5>My Profile</h5>
                                <p class="text-muted">Update your personal information</p>
                                <a href="profile.php" class="btn btn-outline-success btn-sm">Edit Profile</a>
                            </div>
                        </div>
                    </div>

                    <!-- Role-specific actions -->
                    <?php if ($user_role === 'donor'): ?>
                    <div class="col-lg-3 col-md-6">
                        <div class="card quick-action-card">
                            <div class="card-body text-center">
                                <i class="fas fa-donate fa-3x text-warning mb-3"></i>
                                <h5>Make Donation</h5>
                                <p class="text-muted">Support our humanitarian work</p>
                                <a href="donate.php" class="btn btn-outline-warning btn-sm">Donate Now</a>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if (in_array($user_role, ['admin', 'field_officer'])): ?>
                    <div class="col-lg-3 col-md-6">
                        <div class="card quick-action-card">
                            <div class="card-body text-center">
                                <i class="fas fa-chart-bar fa-3x text-info mb-3"></i>
                                <h5>Reports</h5>
                                <p class="text-muted">View operational reports</p>
                                <a href="reports.php" class="btn btn-outline-info btn-sm">View Reports</a>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($user_role === 'beneficiary'): ?>
                    <div class="col-lg-3 col-md-6">
                        <div class="card quick-action-card">
                            <div class="card-body text-center">
                                <i class="fas fa-hands-helping fa-3x text-danger mb-3"></i>
                                <h5>Get Assistance</h5>
                                <p class="text-muted">Request humanitarian support</p>
                                <a href="assistance.php" class="btn btn-outline-danger btn-sm">Request Help</a>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($user_role === 'volunteer'): ?>
                    <div class="col-lg-3 col-md-6">
                        <div class="card quick-action-card">
                            <div class="card-body text-center">
                                <i class="fas fa-tasks fa-3x text-secondary mb-3"></i>
                                <h5>My Tasks</h5>
                                <p class="text-muted">View assigned volunteer tasks</p>
                                <a href="tasks.php" class="btn btn-outline-secondary btn-sm">View Tasks</a>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Go to specific dashboard -->
                    <div class="col-lg-3 col-md-6">
                        <div class="card quick-action-card border-primary">
                            <div class="card-body text-center">
                                <i class="fas fa-tachometer-alt fa-3x text-primary mb-3"></i>
                                <h5>Full Dashboard</h5>
                                <p class="text-muted">Access complete dashboard features</p>
                                <?php if (isset($role_dashboards[$user_role]) && file_exists($role_dashboards[$user_role])): ?>
                                    <a href="<?= $role_dashboards[$user_role] ?>" class="btn btn-primary btn-sm">Go to Dashboard</a>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark">Dashboard Coming Soon</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-history me-2"></i>Recent Activity
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if (in_array($user_role, ['admin', 'donor', 'cashier'])): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Welcome to your dashboard!</strong> This is your central hub for accessing all features available to your role.
                        </div>
                        <?php endif; ?>

                        <div class="list-group list-group-flush">
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <i class="fas fa-sign-in-alt text-success me-2"></i>
                                    <span>You logged in successfully</span>
                                </div>
                                <small class="text-muted">Just now</small>
                            </div>
                            
                            <?php if ($user_role === 'donor'): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <i class="fas fa-star text-warning me-2"></i>
                                    <span>Thank you for supporting our mission in Chad</span>
                                </div>
                                <small class="text-muted">Always appreciated</small>
                            </div>
                            <?php endif; ?>

                            <?php if (in_array($user_role, ['field_officer', 'volunteer'])): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <i class="fas fa-map-marker-alt text-danger me-2"></i>
                                    <span>Your work impacts refugees and IDPs directly</span>
                                </div>
                                <small class="text-muted">Making a difference</small>
                            </div>
                            <?php endif; ?>

                            <?php if ($user_role === 'beneficiary'): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <i class="fas fa-hands-helping text-primary me-2"></i>
                                    <span>We're here to support you</span>
                                </div>
                                <small class="text-muted">Always available</small>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer mt-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <h5><i class="fas fa-hands-helping me-2"></i>TOUMAI NGO</h5>
                    <p>Supporting refugees, returnees, and internally displaced people in Chad through comprehensive aid and sustainable development programs.</p>
                    <div class="social-links">
                        <a href="#" class="text-white me-3"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="text-white me-3"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="text-white"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
                <div class="col-lg-2 col-md-6 mb-4">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="index.php" class="text-white text-decoration-none">Home</a></li>
                        <li><a href="about.php" class="text-white text-decoration-none">About Us</a></li>
                        <li><a href="campaigns.php" class="text-white text-decoration-none">Campaigns</a></li>
                        <li><a href="contact.php" class="text-white text-decoration-none">Contact</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-6 mb-4">
                    <h5>Contact Info - Chad</h5>
                    <ul class="list-unstyled">
                        <li><i class="fas fa-map-marker-alt me-2"></i>N'Djamena, Chad</li>
                        <li><i class="fas fa-phone me-2"></i>+235 XX XX XX XX</li>
                        <li><i class="fas fa-envelope me-2"></i>chad@toumaingo.org</li>
                    </ul>
                </div>
                <div class="col-lg-3 mb-4">
                    <h5>Newsletter</h5>
                    <p>Stay updated on our work in Chad.</p>
                    <form>
                        <div class="input-group">
                            <input type="email" class="form-control" placeholder="Your email" required>
                            <button class="btn btn-success" type="submit">Subscribe</button>
                        </div>
                    </form>
                </div>
            </div>
            <hr class="my-4">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <p class="mb-0">&copy; 2024 TOUMAI NGO - Chad Operations. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="privacy.php" class="text-white text-decoration-none me-3">Privacy Policy</a>
                    <a href="terms.php" class="text-white text-decoration-none">Terms of Service</a>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>