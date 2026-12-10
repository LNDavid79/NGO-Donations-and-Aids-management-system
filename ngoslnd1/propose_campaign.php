<?php
session_start();
require 'includes/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate and sanitize input
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $target_amount = $_POST['target_amount'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $category = $_POST['category'];
    $proposal_details = trim($_POST['proposal_details'] ?? '');
    $budget_breakdown = trim($_POST['budget_breakdown'] ?? '');
    $expected_impact = trim($_POST['expected_impact'] ?? '');
    $timeline = trim($_POST['timeline'] ?? '');
    
    // Basic validation
    if (empty($name) || empty($description) || empty($target_amount) || empty($start_date) || empty($end_date) || empty($category)) {
        $error = 'Please fill in all required fields.';
    } elseif ($target_amount <= 0) {
        $error = 'Target amount must be greater than 0.';
    } elseif ($end_date <= $start_date) {
        $error = 'End date must be after start date.';
    } else {
        try {
            // Insert campaign proposal
            $stmt = $pdo->prepare("
                INSERT INTO campaigns (name, description, target_amount, start_date, end_date, 
                                     proposed_by, status, category, proposal_details, budget_breakdown, 
                                     expected_impact, timeline) 
                VALUES (?, ?, ?, ?, ?, ?, 'pending', ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $name,
                $description,
                $target_amount,
                $start_date,
                $end_date,
                $_SESSION['user_id'],
                $category,
                $proposal_details,
                $budget_breakdown,
                $expected_impact,
                $timeline
            ]);
            
            $success = 'Campaign proposal submitted successfully! It will be reviewed by our team within 3-5 business days.';
            
            // Clear form
            $_POST = [];
            
        } catch (PDOException $e) {
            $error = 'Error submitting campaign: ' . $e->getMessage();
            error_log("Campaign proposal error: " . $e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Propose Campaign | TOUMAI NGO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #1e6b52;
            --secondary-color: #2d8c6c;
            --accent-color: #34b38a;
            --light-bg: #f8f9fa;
            --dark-bg: #1a1a1a;
        }
        
        .hero-section {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 4rem 0;
            position: relative;
            overflow: hidden;
        }
        
        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 100" fill="%23ffffff" opacity="0.1"><polygon points="1000,100 1000,0 0,100"/></svg>');
            background-size: cover;
        }
        
        .form-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.1);
            padding: 3rem;
            margin: -80px auto 4rem;
            position: relative;
            max-width: 1000px;
            border: 1px solid rgba(0,0,0,0.05);
        }
        
        .form-label {
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }
        
        .form-control, .form-select {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 0.75rem 1rem;
            transition: all 0.3s ease;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 0.2rem rgba(52, 179, 138, 0.25);
        }
        
        .btn-success {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            border: none;
            border-radius: 50px;
            padding: 0.75rem 2rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-success:hover {
            background: linear-gradient(135deg, var(--secondary-color) 0%, var(--primary-color) 100%);
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(30, 107, 82, 0.3);
        }
        
        .section-title {
            color: var(--primary-color);
            font-weight: 700;
            margin-bottom: 1.5rem;
            position: relative;
            padding-left: 1rem;
        }
        
        .section-title::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
            background: var(--accent-color);
            border-radius: 2px;
        }
        
        .info-card {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border: none;
            border-radius: 15px;
            border-left: 4px solid var(--accent-color);
        }
        
        .step-indicator {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3rem;
            position: relative;
        }
        
        .step-indicator::before {
            content: '';
            position: absolute;
            top: 20px;
            left: 0;
            right: 0;
            height: 2px;
            background: #e9ecef;
            z-index: 1;
        }
        
        .step {
            text-align: center;
            position: relative;
            z-index: 2;
            flex: 1;
        }
        
        .step-number {
            width: 40px;
            height: 40px;
            background: white;
            border: 2px solid #e9ecef;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 0.5rem;
            font-weight: 600;
            color: #6c757d;
            transition: all 0.3s ease;
        }
        
        .step.active .step-number {
            background: var(--accent-color);
            border-color: var(--accent-color);
            color: white;
        }
        
        .step-label {
            font-size: 0.875rem;
            color: #6c757d;
            font-weight: 500;
        }
        
        .step.active .step-label {
            color: var(--primary-color);
            font-weight: 600;
        }
        
        .form-section {
            display: none;
        }
        
        .form-section.active {
            display: block;
            animation: fadeIn 0.5s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .nav-buttons {
            display: flex;
            justify-content: space-between;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #e9ecef;
        }
        
        .character-counter {
            font-size: 0.875rem;
            color: #6c757d;
        }
        
        .character-counter.warning {
            color: #ffc107;
        }
        
        .character-counter.danger {
            color: #dc3545;
        }
        
        .floating-shape {
            position: absolute;
            opacity: 0.1;
            z-index: 0;
        }
        
        .shape-1 {
            top: 10%;
            left: 5%;
            width: 100px;
            height: 100px;
            background: var(--accent-color);
            border-radius: 50%;
        }
        
        .shape-2 {
            bottom: 20%;
            right: 10%;
            width: 150px;
            height: 150px;
            background: var(--primary-color);
            border-radius: 30% 70% 70% 30% / 30% 30% 70% 70%;
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark sticky-top">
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
                    <li class="nav-item"><a class="nav-link" href="campaigns.php">Campaigns</a></li>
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
        <div class="floating-shape shape-1"></div>
        <div class="floating-shape shape-2"></div>
        <div class="container text-center position-relative">
            <h1 class="display-4 fw-bold mb-3">Launch Your Campaign</h1>
            <p class="lead mb-4">Submit your campaign idea to help refugees, returnees, and IDPs in Chad</p>
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="d-flex justify-content-center text-white-50">
                        <div class="me-4"><i class="fas fa-check-circle me-2"></i>Easy Submission</div>
                        <div class="me-4"><i class="fas fa-check-circle me-2"></i>Quick Review</div>
                        <div><i class="fas fa-check-circle me-2"></i>Maximum Impact</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Campaign Proposal Form -->
    <div class="container">
        <div class="form-container">
            <!-- Step Indicator -->
            <div class="step-indicator">
                <div class="step active" data-step="1">
                    <div class="step-number">1</div>
                    <div class="step-label">Basic Info</div>
                </div>
                <div class="step" data-step="2">
                    <div class="step-number">2</div>
                    <div class="step-label">Campaign Details</div>
                </div>
                <div class="step" data-step="3">
                    <div class="step-number">3</div>
                    <div class="step-label">Review & Submit</div>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger d-flex align-items-center">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success d-flex align-items-center">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="campaignForm">
                <!-- Step 1: Basic Information -->
                <div class="form-section active" id="step1">
                    <h3 class="section-title">Basic Campaign Information</h3>
                    
                    <div class="row">
                        <div class="col-md-12 mb-4">
                            <label for="name" class="form-label">Campaign Name *</label>
                            <input type="text" class="form-control" id="name" name="name" 
                                   value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>" 
                                   required maxlength="200" placeholder="Enter a clear and descriptive campaign name">
                            <div class="character-counter mt-1" id="nameCounter">
                                200 characters remaining
                            </div>
                        </div>

                        <div class="col-md-12 mb-4">
                            <label for="description" class="form-label">Campaign Description *</label>
                            <textarea class="form-control" id="description" name="description" rows="5" 
                                      required placeholder="Describe the purpose, goals, target beneficiaries, and expected impact of your campaign"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                            <div class="character-counter mt-1" id="descCounter">
                                1000 characters remaining
                            </div>
                        </div>

                        <div class="col-md-6 mb-4">
                            <label for="target_amount" class="form-label">Target Amount ($) *</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0">$</span>
                                <input type="number" class="form-control border-start-0" id="target_amount" name="target_amount" 
                                       step="0.01" min="1" 
                                       value="<?php echo htmlspecialchars($_POST['target_amount'] ?? ''); ?>" 
                                       required placeholder="0.00">
                            </div>
                        </div>

                        <div class="col-md-6 mb-4">
                            <label for="category" class="form-label">Category *</label>
                            <select class="form-select" id="category" name="category" required>
                                <option value="">Select Category</option>
                                <option value="emergency" <?php echo ($_POST['category'] ?? '') == 'emergency' ? 'selected' : ''; ?>>Emergency Relief</option>
                                <option value="food" <?php echo ($_POST['category'] ?? '') == 'food' ? 'selected' : ''; ?>>Food Security</option>
                                <option value="shelter" <?php echo ($_POST['category'] ?? '') == 'shelter' ? 'selected' : ''; ?>>Shelter & Housing</option>
                                <option value="healthcare" <?php echo ($_POST['category'] ?? '') == 'healthcare' ? 'selected' : ''; ?>>Healthcare</option>
                                <option value="education" <?php echo ($_POST['category'] ?? '') == 'education' ? 'selected' : ''; ?>>Education</option>
                                <option value="water" <?php echo ($_POST['category'] ?? '') == 'water' ? 'selected' : ''; ?>>Clean Water</option>
                            </select>
                        </div>

                        <div class="col-md-6 mb-4">
                            <label for="start_date" class="form-label">Start Date *</label>
                            <input type="date" class="form-control" id="start_date" name="start_date" 
                                   value="<?php echo htmlspecialchars($_POST['start_date'] ?? ''); ?>" required>
                        </div>

                        <div class="col-md-6 mb-4">
                            <label for="end_date" class="form-label">End Date *</label>
                            <input type="date" class="form-control" id="end_date" name="end_date" 
                                   value="<?php echo htmlspecialchars($_POST['end_date'] ?? ''); ?>" required>
                        </div>
                    </div>

                    <div class="nav-buttons">
                        <div></div> <!-- Empty div for spacing -->
                        <button type="button" class="btn btn-success" onclick="nextStep(2)">
                            Next <i class="fas fa-arrow-right ms-2"></i>
                        </button>
                    </div>
                </div>

                <!-- Step 2: Campaign Details -->
                <div class="form-section" id="step2">
                    <h3 class="section-title">Campaign Details</h3>
                    
                    <div class="row">
                        <div class="col-md-12 mb-4">
                            <label for="proposal_details" class="form-label">Detailed Proposal</label>
                            <textarea class="form-control" id="proposal_details" name="proposal_details" rows="4" 
                                      placeholder="Provide detailed information about implementation strategy, partnerships, and execution plan"><?php echo htmlspecialchars($_POST['proposal_details'] ?? ''); ?></textarea>
                        </div>

                        <div class="col-md-12 mb-4">
                            <label for="budget_breakdown" class="form-label">Budget Breakdown</label>
                            <textarea class="form-control" id="budget_breakdown" name="budget_breakdown" rows="4" 
                                      placeholder="Break down how the funds will be allocated (e.g., 40% for supplies, 30% for logistics, 30% for personnel)"><?php echo htmlspecialchars($_POST['budget_breakdown'] ?? ''); ?></textarea>
                        </div>

                        <div class="col-md-12 mb-4">
                            <label for="expected_impact" class="form-label">Expected Impact</label>
                            <textarea class="form-control" id="expected_impact" name="expected_impact" rows="4" 
                                      placeholder="Describe the expected outcomes, number of beneficiaries, and long-term impact"><?php echo htmlspecialchars($_POST['expected_impact'] ?? ''); ?></textarea>
                        </div>

                        <div class="col-md-12 mb-4">
                            <label for="timeline" class="form-label">Implementation Timeline</label>
                            <textarea class="form-control" id="timeline" name="timeline" rows="4" 
                                      placeholder="Provide a detailed timeline for campaign activities and milestones"><?php echo htmlspecialchars($_POST['timeline'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <div class="nav-buttons">
                        <button type="button" class="btn btn-outline-secondary" onclick="prevStep(1)">
                            <i class="fas fa-arrow-left me-2"></i>Back
                        </button>
                        <button type="button" class="btn btn-success" onclick="nextStep(3)">
                            Next <i class="fas fa-arrow-right ms-2"></i>
                        </button>
                    </div>
                </div>

                <!-- Step 3: Review & Submit -->
                <div class="form-section" id="step3">
                    <h3 class="section-title">Review & Submit</h3>
                    
                    <div class="info-card mb-4">
                        <div class="card-body">
                            <h6 class="card-title mb-3">
                                <i class="fas fa-info-circle me-2 text-primary"></i>Campaign Proposal Guidelines
                            </h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <ul class="small mb-0">
                                        <li class="mb-2">Campaigns must align with TOUMAI NGO's mission</li>
                                        <li class="mb-2">Provide clear, measurable goals</li>
                                        <li class="mb-2">Include specific beneficiary details</li>
                                    </ul>
                                </div>
                                <div class="col-md-6">
                                    <ul class="small mb-0">
                                        <li class="mb-2">Review process takes 3-5 business days</li>
                                        <li class="mb-2">You'll be notified via email</li>
                                        <li class="mb-2">Be prepared to provide additional info</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <h6 class="mb-3">Campaign Summary</h6>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <strong>Campaign Name:</strong>
                                <div id="review-name" class="text-muted">-</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <strong>Category:</strong>
                                <div id="review-category" class="text-muted">-</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <strong>Target Amount:</strong>
                                <div id="review-amount" class="text-muted">-</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <strong>Duration:</strong>
                                <div id="review-dates" class="text-muted">-</div>
                            </div>
                            <div class="col-12 mb-3">
                                <strong>Description:</strong>
                                <div id="review-description" class="text-muted">-</div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="terms" required>
                            <label class="form-check-label" for="terms">
                                I agree that this campaign proposal will be reviewed by TOUMAI NGO staff and may be approved, modified, or rejected based on our criteria and current needs. I confirm that all information provided is accurate to the best of my knowledge.
                            </label>
                        </div>
                    </div>

                    <div class="nav-buttons">
                        <button type="button" class="btn btn-outline-secondary" onclick="prevStep(2)">
                            <i class="fas fa-arrow-left me-2"></i>Back
                        </button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-paper-plane me-2"></i>Submit Proposal
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer bg-dark text-white mt-5">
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Multi-step form functionality
        let currentStep = 1;

        function showStep(step) {
            // Hide all steps
            document.querySelectorAll('.form-section').forEach(section => {
                section.classList.remove('active');
            });
            
            // Show current step
            document.getElementById(`step${step}`).classList.add('active');
            
            // Update step indicators
            document.querySelectorAll('.step').forEach(stepEl => {
                stepEl.classList.remove('active');
            });
            document.querySelector(`.step[data-step="${step}"]`).classList.add('active');
            
            currentStep = step;
        }

        function nextStep(step) {
            if (validateStep(currentStep)) {
                if (step === 3) {
                    updateReviewSection();
                }
                showStep(step);
            }
        }

        function prevStep(step) {
            showStep(step);
        }

        function validateStep(step) {
            switch(step) {
                case 1:
                    const name = document.getElementById('name').value.trim();
                    const description = document.getElementById('description').value.trim();
                    const targetAmount = document.getElementById('target_amount').value;
                    const category = document.getElementById('category').value;
                    const startDate = document.getElementById('start_date').value;
                    const endDate = document.getElementById('end_date').value;
                    
                    if (!name || !description || !targetAmount || !category || !startDate || !endDate) {
                        alert('Please fill in all required fields in Step 1.');
                        return false;
                    }
                    
                    if (parseFloat(targetAmount) <= 0) {
                        alert('Target amount must be greater than 0.');
                        return false;
                    }
                    
                    if (new Date(endDate) <= new Date(startDate)) {
                        alert('End date must be after start date.');
                        return false;
                    }
                    
                    return true;
                    
                case 2:
                    // Step 2 fields are optional, so no validation needed
                    return true;
                    
                default:
                    return true;
            }
        }

        function updateReviewSection() {
            document.getElementById('review-name').textContent = document.getElementById('name').value;
            document.getElementById('review-category').textContent = document.getElementById('category').options[document.getElementById('category').selectedIndex].text;
            document.getElementById('review-amount').textContent = '$' + parseFloat(document.getElementById('target_amount').value).toLocaleString('en-US', {minimumFractionDigits: 2});
            document.getElementById('review-dates').textContent = document.getElementById('start_date').value + ' to ' + document.getElementById('end_date').value;
            document.getElementById('review-description').textContent = document.getElementById('description').value;
        }

        // Character counters
        function setupCharacterCounter(inputId, counterId, maxLength) {
            const input = document.getElementById(inputId);
            const counter = document.getElementById(counterId);
            
            input.addEventListener('input', function() {
                const remaining = maxLength - this.value.length;
                counter.textContent = `${remaining} characters remaining`;
                
                if (remaining < maxLength * 0.1) {
                    counter.className = 'character-counter danger mt-1';
                } else if (remaining < maxLength * 0.3) {
                    counter.className = 'character-counter warning mt-1';
                } else {
                    counter.className = 'character-counter mt-1';
                }
            });
        }

        // Date validation
        function setupDateValidation() {
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('start_date').min = today;
            document.getElementById('end_date').min = today;

            document.getElementById('start_date').addEventListener('change', function() {
                document.getElementById('end_date').min = this.value;
                if (document.getElementById('end_date').value < this.value) {
                    document.getElementById('end_date').value = '';
                }
            });
        }

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            setupCharacterCounter('name', 'nameCounter', 200);
            setupCharacterCounter('description', 'descCounter', 1000);
            setupDateValidation();
        });

        // Form submission validation
        document.getElementById('campaignForm').addEventListener('submit', function(e) {
            if (!document.getElementById('terms').checked) {
                e.preventDefault();
                alert('You must agree to the terms and conditions.');
                return false;
            }
        });
    </script>
</body>
</html>