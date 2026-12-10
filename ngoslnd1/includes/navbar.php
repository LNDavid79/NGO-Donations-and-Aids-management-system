<?php
// Start session at the VERY TOP - no whitespace before this
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isLoggedIn = isset($_SESSION['user_id']);
$userName = $_SESSION['name'] ?? '';
$userRole = $_SESSION['role'] ?? '';

// Get current page
$currentPage = basename($_SERVER['PHP_SELF']);

// Simple path detection
$currentPath = $_SERVER['PHP_SELF'];
$isInSubdirectory = strpos($currentPath, '/admin/') !== false || 
                   strpos($currentPath, '/donor/') !== false ||
                   strpos($currentPath, '/beneficiary/') !== false ||
                   strpos($currentPath, '/field/') !== false ||
                   strpos($currentPath, '/cashier/') !== false ||
                   strpos($currentPath, '/volunteer/') !== false;

$basePath = $isInSubdirectory ? '../' : './';
?>

<!-- Simple Navigation - Always Shows -->
<nav class="navbar navbar-expand-lg navbar-light bg-white fixed-top shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold " href="<?php echo $basePath; ?>index.php"><i class="fas fa-hands-helping me-2"></i>
            TOUMAI<span style="color: #2c5aa0;">NGO</span>
        </a>
    
        
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <!-- Main Navigation -->
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link <?php echo $currentPage == 'index.php' ? 'active' : ''; ?>" 
                       href="<?php echo $basePath; ?>index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $currentPage == 'aboutus.php' ? 'active' : ''; ?>" 
                       href="<?php echo $basePath; ?>aboutus.php">About Us</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $currentPage == 'campaigns.php' ? 'active' : ''; ?>" 
                       href="<?php echo $basePath; ?>campaigns.php">Campaigns</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $currentPage == 'programs_impacts.php' ? 'active' : ''; ?>" 
                       href="<?php echo $basePath; ?>programs_impacts.php">Programs & Impacts</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $currentPage == 'contact.php' ? 'active' : ''; ?>" 
                       href="<?php echo $basePath; ?>contact.php">Contact</a>
                </li>
            </ul>

            <!-- User Menu -->
            <ul class="navbar-nav ms-auto">
                <?php if ($isLoggedIn): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown">
                            <div class="user-avatar"><?= strtoupper(substr($userName, 0, 1)) ?></div>
                            <?= htmlspecialchars($userName) ?>
                        </a>

                        <ul class="dropdown-menu dropdown-menu-end">
                            <!-- Dashboard Links -->
                            <?php if ($userRole === 'admin'): ?>
                                <li><a class="dropdown-item" href="<?php echo $basePath; ?>admin/dashboard.php">
                                    <i class="fas fa-tachometer-alt me-2"></i>Admin Dashboard
                                </a></li>
                            <?php elseif ($userRole === 'donor'): ?>
                                <li><a class="dropdown-item" href="<?php echo $basePath; ?>donor/dashboard.php">
                                    <i class="fas fa-tachometer-alt me-2"></i>Donor Dashboard
                                </a></li>
                            <?php elseif ($userRole === 'beneficiary'): ?>
                                <li><a class="dropdown-item" href="<?php echo $basePath; ?>beneficiary/dashboard.php">
                                    <i class="fas fa-tachometer-alt me-2"></i>Beneficiary Dashboard
                                </a></li>
                            <?php elseif ($userRole === 'field_officer'): ?>
                                <li><a class="dropdown-item" href="<?php echo $basePath; ?>field/dashboard.php">
                                    <i class="fas fa-tachometer-alt me-2"></i>Field Dashboard
                                </a></li>
                            <?php elseif ($userRole === 'cashier'): ?>
                                <li><a class="dropdown-item" href="<?php echo $basePath; ?>cashier/cashier_dashboard.php">
                                    <i class="fas fa-cash-register me-2"></i>Cashier Dashboard
                                </a></li>
                            <?php elseif ($userRole === 'volunteer'): ?>
                                <li><a class="dropdown-item" href="<?php echo $basePath; ?>volunteer/dashboard.php">
                                    <i class="fas fa-hands-helping me-2"></i>Volunteer Dashboard
                                </a></li>
                            <?php endif; ?>

                            <li><hr class="dropdown-divider"></li>
                            
                            <!-- Logout Link -->
                            <li><a class="dropdown-item text-danger" href="<?php echo $basePath; ?>logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i>Logout
                            </a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <!-- Login/Register buttons -->
                    <li class="nav-item">
                        <a class="btn btn-outline-primary me-2" href="<?php echo $basePath; ?>login.php">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-success" href="<?php echo $basePath; ?>register.php">Donate</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<style>
    .navbar {
        height: 80px;
        transition: all 0.3s ease;
        z-index: 1030;
    }
    
    .user-avatar {
        width: 35px;
        height: 35px;
        border-radius: 50%;
        background: #2c5aa0;
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 14px;
        margin-right: 8px;
    }
    
    .nav-link {
        font-weight: 500;
        position: relative;
        transition: all 0.3s ease;
    }
    
    .nav-link.active {
        color: #2c5aa0 !important;
        font-weight: 600;
    }
    
    .nav-link.active:after {
        content: '';
        position: absolute;
        bottom: -5px;
        left: 0;
        width: 100%;
        height: 2px;
        background-color: #2c5aa0;
    }
    
    .nav-link:hover {
        color: #2c5aa0 !important;
    }
    
    .dropdown-menu {
        border: none;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        border-radius: 10px;
    }
    
    .dropdown-item {
        padding: 0.5rem 1rem;
        transition: all 0.2s ease;
    }
    
    .dropdown-item:hover {
        background-color: #f8f9fa;
        color: #2c5aa0;
    }
    
    .navbar-brand {
        font-weight: 700;
        font-size: 1.8rem;
        transition: all 0.3s ease;
    }
    
    .navbar-brand:hover {
        transform: scale(1.05);
    }
    
    /* Add this CSS to push content down below the fixed navbar */
    body {
        padding-top: 80px;
    }
    
    /* Responsive adjustments */
    @media (max-width: 991.98px) {
        .navbar-collapse {
            background: white;
            padding: 1rem;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-top: 1rem;
        }
        
        .nav-link.active:after {
            display: none;
        }
        
        .nav-link.active {
            background-color: #f8f9fa;
            border-radius: 5px;
            padding-left: 10px;
        }
        
        /* Adjust body padding for mobile */
        body {
            padding-top: 70px;
        }
    }
</style>