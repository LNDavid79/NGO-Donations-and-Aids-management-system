<?php
session_start();
require 'includes/config.php';

// Fetch active campaigns from database
try {
    $stmt = $pdo->prepare("SELECT * FROM campaigns WHERE status = 'active' ORDER BY created_at DESC");
    $stmt->execute();
    $campaigns = $stmt->fetchAll();
} catch (PDOException $e) {
    $campaigns = [];
    error_log("Campaigns query error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Our Campaigns | TOUMAI NGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .hero-section {
            background: linear-gradient(135deg, #1e6b52 0%, #2d8c6c 100%);
            color: white;
            padding: 4rem 0;
            text-align: center;
            background-image: url('assets/uploads/education.avif');
            background-position: center;
            background-size: cover;
            background-repeat: no-repeat;
            height: 600px;
        }
        .campaign-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
            margin-bottom: 2rem;
            overflow: hidden;
            height: 100%;
        }
        .campaign-card:hover {
            transform: translateY(-5px);
        }
        .campaign-image {
            height: 250px;
            background-size: cover;
            background-position: center;
            background-color: #f8f9fa;
        }
        .camp{
            margin-bottom: 0px;
        }
        .progress {
            height: 10px;
            border-radius: 5px;
        }
        .campaign-stats {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1rem;
        }
        .filter-btn {
            border: 2px solid #1e6b52;
            color: #1e6b52;
            margin: 0.25rem;
            transition: all 0.3s ease;
        }
        .filter-btn:hover, .filter-btn.active {
            background: #1e6b52;
            color: white;
        }
        .impact-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: #1e6b52;
        }
        .navbar-brand {
            font-weight: bold;
        }
        .footer {
            background: #343a40;
            color: white;
            padding: 3rem 0 1rem;
            margin-top: 3px;
        }
        .urgency-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            z-index: 2;
        }
        .campaign-goal {
            font-size: 1.1rem;
            font-weight: bold;
            color: #1e6b52;
        }
        .propose-section {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 2rem 0;
            margin-bottom: 0px;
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
                    <li class="nav-item"><a class="nav-link" href="aboutus.php">About Us</a></li>
                    <li class="nav-item"><a class="nav-link active" href="campaigns.php">Campaigns</a></li>
                    <li class="nav-item"><a class="nav-link" href="contact.php">Contact</a></li>
                </ul>
                <ul class="navbar-nav">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user-circle me-1"></i>Dashboard
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="dashboard.php">My Dashboard</a></li>
                                <li><a class="dropdown-item" href="propose_campaign.php">Propose Campaign</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                        <li class="nav-item"><a class="nav-link" href="register.php">Register</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <h1 class="display-4 fw-bold">Emergency Relief Campaigns</h1>
            <p class="lead">Supporting refugees, returnees, and internally displaced people in Chad through urgent humanitarian aid</p>
            <div class="mt-3">
                <span class="badge bg-light text-dark me-2"><i class="fas fa-utensils me-1"></i>Food Security</span>
                <span class="badge bg-light text-dark me-2"><i class="fas fa-tint me-1"></i>Clean Water</span>
                <span class="badge bg-light text-dark me-2"><i class="fas fa-home me-1"></i>Shelter</span>
                <span class="badge bg-light text-dark"><i class="fas fa-briefcase-medical me-1"></i>Healthcare</span>
            </div>
        </div>
    </section>

    <!-- Propose Campaign Section -->
    <?php if (isset($_SESSION['user_id'])): ?>
    <section class="propose-section">
        <div class="container text-center">
            <h3 class="mb-3">Have an Idea for a Campaign?</h3>
            <p class="lead mb-4">Help us make a difference by proposing new campaigns to support refugees and IDPs in Chad</p>
            <a href="propose_campaign.php" class="btn btn-success btn-lg">
                <i class="fas fa-plus me-2"></i>Propose New Campaign
            </a>
        </div>
    </section>
    <?php endif; ?>

    <!-- Campaign Statistics -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="row text-center">
                <div class="col-md-3 mb-4">
                    <div class="campaign-stats">
                        <div class="impact-number">12+</div>
                        <p class="text-muted">Active Campaigns</p>
                    </div>
                </div>
                <div class="col-md-3 mb-4">
                    <div class="campaign-stats">
                        <div class="impact-number">$1.8M</div>
                        <p class="text-muted">Funds Raised</p>
                    </div>
                </div>
                <div class="col-md-3 mb-4">
                    <div class="campaign-stats">
                        <div class="impact-number">45K+</div>
                        <p class="text-muted">Lives Impacted</p>
                    </div>
                </div>
                <div class="col-md-3 mb-4">
                    <div class="campaign-stats">
                        <div class="impact-number">8</div>
                        <p class="text-muted">Regions in Chad</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Campaign Filters -->
    <section class="py-4">
        <div class="container">
            <div class="row">
                <div class="col-12">
                    <div class="text-center">
                        <button class="btn filter-btn active" data-filter="all">All Campaigns</button>
                        <button class="btn filter-btn" data-filter="emergency">Emergency Relief</button>
                        <button class="btn filter-btn" data-filter="food">Food Security</button>
                        <button class="btn filter-btn" data-filter="shelter">Shelter & Housing</button>
                        <button class="btn filter-btn" data-filter="healthcare">Healthcare</button>
                        <button class="btn filter-btn" data-filter="education">Education</button>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Campaigns Grid -->
    <section class="py-5">
        <div class="container">
            <div class="row" id="campaignsGrid">
                <?php if (!empty($campaigns)): ?>
                    <!-- Dynamic Campaigns from Database -->
                    <?php foreach ($campaigns as $campaign): ?>
                    <div class="col-lg-4 col-md-6 mb-4 campaign-item" data-category="<?php echo htmlspecialchars($campaign['category'] ?? 'emergency'); ?>">
                        <div class="card campaign-card">
                            <div class="position-relative">
                                <div class="campaign-image" style="background-image: url('https://images.unsplash.com/photo-1582213782119-d9089c8af6c2?ixlib=rb-4.0.3&auto=format&fit=crop&w=1000&q=80')"></div>
                                <?php if (strtotime($campaign['end_date']) - time() < 7 * 24 * 60 * 60): ?>
                                    <span class="urgency-badge badge bg-danger">Urgent</span>
                                <?php endif; ?>
                            </div>
                            <div class="card-body">
                                <span class="badge bg-warning text-dark mb-2">
                                    <?php 
                                    $category = $campaign['category'] ?? 'emergency';
                                    $categoryLabels = [
                                        'emergency' => 'Emergency Relief',
                                        'food' => 'Food Security',
                                        'shelter' => 'Shelter & Housing',
                                        'healthcare' => 'Healthcare',
                                        'education' => 'Education',
                                        'water' => 'Clean Water'
                                    ];
                                    echo $categoryLabels[$category] ?? 'Emergency Relief';
                                    ?>
                                </span>
                                <h5 class="card-title"><?php echo htmlspecialchars($campaign['name']); ?></h5>
                                <p class="card-text"><?php echo htmlspecialchars(substr($campaign['description'], 0, 150)) . '...'; ?></p>
                                
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <small>Goal: $<?php echo number_format($campaign['target_amount'], 2); ?></small>
                                        <small>
                                            <?php 
                                            $days_left = ceil((strtotime($campaign['end_date']) - time()) / (60 * 60 * 24));
                                            echo $days_left > 0 ? $days_left . ' days left' : 'Ended';
                                            ?>
                                        </small>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar bg-success" style="width: 0%"></div>
                                    </div>
                                    <div class="text-center mt-1">
                                        <small class="text-muted">New campaign - Be the first to donate!</small>
                                    </div>
                                </div>
                                
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="text-muted">
                                        <i class="fas fa-users me-1"></i>
                                        0 donors
                                    </span>
                                    <span class="text-muted">
                                        <i class="fas fa-calendar me-1"></i>
                                        <?php echo date('M j, Y', strtotime($campaign['start_date'])); ?>
                                    </span>
                                </div>
                                
                                <div class="d-grid gap-2">
                                    <?php if (isset($_SESSION['user_id'])): ?>
                                        <a href="login.php" class="btn btn-success">
                                            <i class="fas fa-donate me-2"></i>Donate Now
                                        </a>
                                    <?php else: ?>
                                        <a href="login.php" class="btn btn-outline-success">
                                            <i class="fas fa-sign-in-alt me-2"></i>Login to Donate
                                        </a>
                                    <?php endif; ?>
                                    <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#campaignModal<?php echo $campaign['id']; ?>">
                                        <i class="fas fa-info-circle me-2"></i>Learn More
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Campaign Modal -->
                    <div class="modal fade" id="campaignModal<?php echo $campaign['id']; ?>" tabindex="-1">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title"><?php echo htmlspecialchars($campaign['name']); ?></h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <img src="https://images.unsplash.com/photo-1582213782119-d9089c8af6c2?ixlib=rb-4.0.3&auto=format&fit=crop&w=1000&q=80" class="img-fluid rounded mb-3" alt="Campaign Image">
                                    <p><?php echo nl2br(htmlspecialchars($campaign['description'])); ?></p>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <h6>Campaign Details:</h6>
                                            <ul>
                                                <li><strong>Goal:</strong> $<?php echo number_format($campaign['target_amount'], 2); ?></li>
                                                <li><strong>Start Date:</strong> <?php echo date('F j, Y', strtotime($campaign['start_date'])); ?></li>
                                                <li><strong>End Date:</strong> <?php echo date('F j, Y', strtotime($campaign['end_date'])); ?></li>
                                                <li><strong>Category:</strong> <?php echo $categoryLabels[$category] ?? 'Emergency Relief'; ?></li>
                                            </ul>
                                        </div>
                                        <div class="col-md-6">
                                            <h6>Impact:</h6>
                                            <ul>
                                                <li>Supporting refugees and IDPs in Chad</li>
                                                <li>Providing essential humanitarian aid</li>
                                                <li>Creating sustainable solutions</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <?php if (isset($_SESSION['user_id'])): ?>
                                        <a href="login.php" class="btn btn-success">
                                            <i class="fas fa-donate me-2"></i>Donate Now
                                        </a>
                                    <?php else: ?>
                                        <a href="login.php" class="btn btn-success">
                                            <i class="fas fa-sign-in-alt me-2"></i>Login to Donate
                                        </a>
                                    <?php endif; ?>
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <!-- Sample Campaigns for Chad (fallback when no campaigns in database) -->
                    <div class="col-lg-4 col-md-6 mb-4 campaign-item" data-category="emergency">
                        <div class="card campaign-card">
                            <div class="position-relative">
                                <div class="campaign-image" style="background-image: url('assets/uploads/sudan.jpg"></div>
                                <span class="urgency-badge badge bg-danger">Urgent</span>
                            </div>
                            <div class="card-body">
                                <span class="badge bg-warning text-dark mb-2">Emergency Relief</span>
                                <h5 class="card-title">Emergency Food for Sudanese Refugees</h5>
                                <p class="card-text">Providing immediate food assistance to 5,000 Sudanese refugees in eastern Chad camps who have fled recent conflict...</p>
                                
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <small>Raised: $45,250</small>
                                        <small>Goal: $75,000</small>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar bg-success" style="width: 60%"></div>
                                    </div>
                                    <div class="text-center mt-1">
                                        <small class="text-muted">60% funded - 15 days left</small>
                                    </div>
                                </div>
                                
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="text-muted">
                                        <i class="fas fa-users me-1"></i>
                                        324 donors
                                    </span>
                                    <span class="text-muted">
                                        <i class="fas fa-map-marker-alt me-1"></i>
                                        Eastern Chad
                                    </span>
                                </div>
                                
                                <div class="d-grid gap-2">
                                    <?php if (isset($_SESSION['user_id'])): ?>
                                        <a href="login.php" class="btn btn-success">
                                            <i class="fas fa-donate me-2"></i>Donate Now
                                        </a>
                                    <?php else: ?>
                                        <a href="login.php" class="btn btn-outline-success">
                                            <i class="fas fa-sign-in-alt me-2"></i>Login to Donate
                                        </a>
                                    <?php endif; ?>
                                    <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#campaignModal1">
                                        <i class="fas fa-info-circle me-2"></i>Learn More
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4 col-md-6 mb-4 campaign-item" data-category="shelter">
                        <div class="card campaign-card">
                            <div class="position-relative">
                                <div class="campaign-image" style="background-image: url('https://images.unsplash.com/photo-1488521787991-ed7bbaae773c?ixlib=rb-4.0.3&auto=format&fit=crop&w=1000&q=80')"></div>
                                <span class="urgency-badge badge bg-warning text-dark">High Priority</span>
                            </div>
                            <div class="card-body">
                                <span class="badge bg-info mb-2">Shelter & Housing</span>
                                <h5 class="card-title">Emergency Shelter for IDPs</h5>
                                <p class="card-text">Building temporary shelters and distributing emergency housing kits for internally displaced families in N'Djamena...</p>
                                
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <small>Raised: $28,500</small>
                                        <small>Goal: $50,000</small>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar bg-success" style="width: 57%"></div>
                                    </div>
                                    <div class="text-center mt-1">
                                        <small class="text-muted">57% funded - 30 days left</small>
                                    </div>
                                </div>
                                
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="text-muted">
                                        <i class="fas fa-users me-1"></i>
                                        189 donors
                                    </span>
                                    <span class="text-muted">
                                        <i class="fas fa-map-marker-alt me-1"></i>
                                        N'Djamena
                                    </span>
                                </div>
                                
                                <div class="d-grid gap-2">
                                    <?php if (isset($_SESSION['user_id'])): ?>
                                        <a href="login.php" class="btn btn-success">
                                            <i class="fas fa-donate me-2"></i>Donate Now
                                        </a>
                                    <?php else: ?>
                                        <a href="login.php" class="btn btn-outline-success">
                                            <i class="fas fa-sign-in-alt me-2"></i>Login to Donate
                                        </a>
                                    <?php endif; ?>
                                    <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#campaignModal2">
                                        <i class="fas fa-info-circle me-2"></i>Learn More
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4 col-md-6 mb-4 campaign-item" data-category="healthcare">
                        <div class="card campaign-card">
                            <div class="position-relative">
                                <div class="campaign-image" style="background-image: url('https://images.unsplash.com/photo-1551601651-2a8555f1a136?ixlib=rb-4.0.3&auto=format&fit=crop&w=1000&q=80')"></div>
                                <span class="urgency-badge badge bg-danger">Critical</span>
                            </div>
                            <div class="card-body">
                                <span class="badge bg-danger mb-2">Healthcare</span>
                                <h5 class="card-title">Mobile Medical Clinics</h5>
                                <p class="card-text">Deploying mobile medical units to provide essential healthcare services to remote refugee camps and IDP settlements...</p>
                                
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <small>Raised: $62,800</small>
                                        <small>Goal: $100,000</small>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar bg-success" style="width: 63%"></div>
                                    </div>
                                    <div class="text-center mt-1">
                                        <small class="text-muted">63% funded - 45 days left</small>
                                    </div>
                                </div>
                                
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="text-muted">
                                        <i class="fas fa-users me-1"></i>
                                        456 donors
                                    </span>
                                    <span class="text-muted">
                                        <i class="fas fa-map-marker-alt me-1"></i>
                                        Multiple Regions
                                    </span>
                                </div>
                                
                                <div class="d-grid gap-2">
                                    <?php if (isset($_SESSION['user_id'])): ?>
                                        <a href="login.php" class="btn btn-success">
                                            <i class="fas fa-donate me-2"></i>Donate Now
                                        </a>
                                    <?php else: ?>
                                        <a href="login.php" class="btn btn-outline-success">
                                            <i class="fas fa-sign-in-alt me-2"></i>Login to Donate
                                        </a>
                                    <?php endif; ?>
                                    <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#campaignModal3">
                                        <i class="fas fa-info-circle me-2"></i>Learn More
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Call to Action -->
    <section class="camp  py-5  mb-0 text-white" style="background: linear-gradient(135deg, #1e6b52 0%, #2d8c6c 100%);">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <h3>Want to Start Your Own Campaign?</h3>
                    <p class="mb-0">Partner with us to support refugees, returnees, and IDPs in Chad.</p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="propose_campaign.php" class="btn btn-light btn-lg">
                            <i class="fas fa-plus me-2"></i>Propose Campaign
                        </a>
                    <?php else: ?>
                        <a href="register.php" class="btn btn-light btn-lg">
                            <i class="fas fa-user-plus me-2"></i>Register to Propose
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <h5><i class="fas fa-hands-helping me-2"></i>TOUMAI NGO</h5>
                    <p>Supporting refugees, returnees, and internally displaced people in Chad through comprehensive aid and sustainable development programs.</p>
                    <div class="social-links">
                        <a href="https://facebook.com/toumaingo" target="_blank" class="text-white me-3"><i class="fab fa-facebook-f"></i></a>
                        <a href="https://twitter.com/toumaingo" target="_blank" class="text-white me-3"><i class="fab fa-twitter"></i></a>
                        <a href="https://instagram.com/toumaingo" target="_blank" class="text-white me-3"><i class="fab fa-instagram"></i></a>
                        <a href="https://linkedin.com/company/toumaingo" target="_blank" class="text-white"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
                <div class="col-lg-2 col-md-6 mb-4">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="index.php" class="text-white text-decoration-none">Home</a></li>
                        <li><a href="aboutus.php" class="text-white text-decoration-none">About Us</a></li>
                        <li><a href="campaigns.php" class="text-white text-decoration-none">Campaigns</a></li>
                        <li><a href="contact.php" class="text-white text-decoration-none">Contact</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-6 mb-4">
                    <h5>Contact Info - Chad</h5>
                    <ul class="list-unstyled">
                        <li><i class="fas fa-map-marker-alt me-2"></i>N'Djamena, Chad</li>
                        <li><i class="fas fa-phone me-2"></i>+235 66 78 90 34</li>
                        <li><i class="fas fa-envelope me-2"></i>chad@toumaingo.org</li>
                    </ul>
                </div>
                <div class="col-lg-3 mb-4">
                    <h5>Newsletter</h5>
                    <p>Stay updated on our campaigns in Chad.</p>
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
                    <p class="mb-0">&copy; 2025 TOUMAI NGO - Chad Operations. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="privacy.php" class="text-white text-decoration-none me-3">Privacy Policy</a>
                    <a href="terms.php" class="text-white text-decoration-none">Terms of Service</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Sample Campaign Modals -->
    <div class="modal fade" id="campaignModal1" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Emergency Food for Sudanese Refugees</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <img src="https://images.unsplash.com/photo-1582213782119-d9089c8af6c2?ixlib=rb-4.0.3&auto=format&fit=crop&w=1000&q=80" class="img-fluid rounded mb-3" alt="Refugee Camp">
                    <p>This campaign provides immediate food assistance to 5,000 Sudanese refugees who have recently arrived in eastern Chad camps fleeing conflict in Darfur.</p>
                    <h6>Impact:</h6>
                    <ul>
                        <li>Provide monthly food rations for 5,000 refugees</li>
                        <li>Distribute nutritional supplements for children</li>
                        <li>Support local markets through food procurement</li>
                    </ul>
                    <h6>Location:</h6>
                    <p>Eastern Chad refugee camps near the Sudan border</p>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="campaignModal2" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Emergency Shelter for IDPs</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <img src="https://images.unsplash.com/photo-1488521787991-ed7bbaae773c?ixlib=rb-4.0.3&auto=format&fit=crop&w=1000&q=80" class="img-fluid rounded mb-3" alt="Emergency Shelter">
                    <p>This initiative provides temporary shelter solutions for internally displaced families in N'Djamena who have lost their homes due to flooding and conflict.</p>
                    <h6>Impact:</h6>
                    <ul>
                        <li>Build 200 temporary shelters</li>
                        <li>Distribute 500 emergency shelter kits</li>
                        <li>Provide training on shelter maintenance</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="campaignModal3" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Mobile Medical Clinics</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <img src="https://images.unsplash.com/photo-1551601651-2a8555f1a136?ixlib=rb-4.0.3&auto=format&fit=crop&w=1000&q=80" class="img-fluid rounded mb-3" alt="Mobile Clinic">
                    <p>Deploying mobile medical units to provide essential healthcare services to remote refugee camps and IDP settlements across Chad.</p>
                    <h6>Services Provided:</h6>
                    <ul>
                        <li>Primary healthcare consultations</li>
                        <li>Maternal and child health services</li>
                        <li>Vaccination campaigns</li>
                        <li>Emergency medical care</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Campaign filtering
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                // Update active button
                document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                const filter = this.getAttribute('data-filter');
                const campaigns = document.querySelectorAll('.campaign-item');
                
                campaigns.forEach(campaign => {
                    if (filter === 'all' || campaign.getAttribute('data-category') === filter) {
                        campaign.style.display = 'block';
                    } else {
                        campaign.style.display = 'none';
                    }
                });
            });
        });

        // Add smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    </script>
</body>
</html>