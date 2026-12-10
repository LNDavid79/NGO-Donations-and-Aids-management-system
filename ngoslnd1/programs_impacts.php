<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TOUMAI NGO - Supporting Refugees, Returnees & IDPs</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
   <link rel="stylesheet" href="programs.css">
</head>
<body>
    <!-- Navigation -->
     <nav class="navbar navbar-expand-lg navbar-light bg-white fixed-top shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold " href="index.php">
                <a class="navbar-brand" href="index.php">
                <i class="fas fa-hands-helping me-2"></i>
            </a>TOUMAI<span style="color: #2c5aa0;">NGO</span></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="aboutus.php">About Us</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="programs_impacts.php">Programs</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact.php">Contact</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="campaigns.php">Campaigns</a>
                    </li>
                    <li class="nav-item ms-2">
                        <a class="btn btn-success" href="register.php">Donate</a>
                    </li>
                    <li class="nav-item ms-2">
                        <a class="btn btn-success" href="login.php">Login</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>


    <!-- Emergency Banner -->
    <div class="emergency-banner">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-exclamation-triangle fa-2x me-3"></i>
                        <div>
                            <h5 class="mb-1">URGENT: Emergency Response in Northern Conflict Zone</h5>
                            <p class="mb-0">15,000 newly displaced families need immediate assistance</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 text-end mb-0">
                    <a href="login.php" class="btn btn-light btn-sm">Donate Now <i class="fas fa-arrow-right ms-2"></i></a>
                </div>
            </div>
        </div>
    </div>

    <!-- Hero Section -->
    <section class="ln-header mb-4">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h1 class="display-4 fw-bold ">Restoring Hope for Displaced Families</h1>
                    <p class="lead mb-4">TOUMAI provides life-saving assistance and sustainable solutions for refugees, returnees, and internally displaced people affected by conflict and disaster.</p>
                    <div class="d-flex flex-wrap gap-3">
                        <a href="programs_impacts.php" class="btn btn-primary btn-lg">Our Programs</a>
                        <a href="contact.php" class="btn btn-danger btn-lg">Emergency Response</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Who We Serve -->
    <section class="py-5 bg-light">
        <div class="container">
            <h2 class="section-title text-center">Who We Serve</h2>
            <p class="text-center text-muted mb-5">TOUMAI focuses exclusively on supporting displaced populations in their most vulnerable moments</p>
            
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="target-group">
                        <div class="target-icon">
                            <i class="fas fa-passport"></i>
                        </div>
                        <h4>Refugees</h4>
                        <p class="text-muted">People forced to flee their country due to persecution, war, or violence. We provide shelter, legal assistance, and integration support.</p>
                        <div class="mt-3">
                            <span class="badge bg-primary me-1">Legal Aid</span>
                            <span class="badge bg-primary me-1">Shelter</span>
                            <span class="badge bg-primary">Integration</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="target-group">
                        <div class="target-icon">
                            <i class="fas fa-home"></i>
                        </div>
                        <h4>Returnees</h4>
                        <p class="text-muted">Former refugees returning to rebuild their lives. We support with housing, livelihood programs, and community reintegration.</p>
                        <div class="mt-3">
                            <span class="badge bg-success me-1">Livelihood</span>
                            <span class="badge bg-success me-1">Housing</span>
                            <span class="badge bg-success">Community</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="target-group">
                        <div class="target-icon">
                            <i class="fas fa-people-arrows"></i>
                        </div>
                        <h4>Internally Displaced</h4>
                        <p class="text-muted">People forced to flee within their own country. We provide emergency aid, protection services, and advocacy.</p>
                        <div class="mt-3">
                            <span class="badge bg-warning text-dark me-1">Emergency Aid</span>
                            <span class="badge bg-warning text-dark me-1">Protection</span>
                            <span class="badge bg-warning text-dark">Advocacy</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Impact Stats -->
    <section class="py-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="impact-number">45,000+</div>
                        <p class="text-muted mb-0">Displaced People Served</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="impact-number">12</div>
                        <p class="text-muted mb-0">Regions of Operation in Chad</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="impact-number">8,500</div>
                        <p class="text-muted mb-0">Emergency Shelters</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="impact-number">125</div>
                        <p class="text-muted mb-0">Legal Cases Resolved</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Programs -->
    <section id="programs" class="py-5 bg-light">
        <div class="container">
            <h2 class="section-title text-center">Our Essential Programs</h2>
            <p class="text-center text-muted mb-5">Critical services addressing both immediate and long-term needs of displaced populations</p>
            
            <div class="row g-4">
                <div class="col-lg-4 col-md-6">
                    <div class="program-card">
                        <div class="card-body p-4">
                            <div class="program-icon">
                                <i class="fas fa-first-aid text-white"></i>
                            </div>
                            <h5 class="card-title">Emergency Response</h5>
                            <p class="card-text text-muted">Immediate life-saving assistance including shelter, food, water, and medical care for newly displaced populations within 72 hours of crisis.</p>
                            <ul class="list-unstyled">
                                <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Emergency shelter kits</li>
                                <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Food and nutrition support</li>
                                <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Mobile medical clinics</li>
                            </ul>
                            <a href="contact." class="btn btn-outline-primary">Learn More</a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="program-card">
                        <div class="card-body p-4">
                            <div class="program-icon">
                                <i class="fas fa-shield-alt text-white"></i>
                            </div>
                            <h5 class="card-title">Protection Services</h5>
                            <p class="card-text text-muted">Legal assistance, psychosocial support, and protection for vulnerable groups including women, children, and elderly displaced persons.</p>
                            <ul class="list-unstyled">
                                <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Legal aid and documentation</li>
                                <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Child protection services</li>
                                <li class="mb-2"><i class="fas fa-check text-success me-2"></i>GBV prevention and response</li>
                            </ul>
                            <a href="contact.php" class="btn btn-outline-primary">Learn More</a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="program-card">
                        <div class="card-body p-4">
                            <div class="program-icon">
                                <i class="fas fa-hands-helping text-white"></i>
                            </div>
                            <h5 class="card-title">Livelihood & Integration</h5>
                            <p class="card-text text-muted">Sustainable livelihood programs and integration support helping displaced people rebuild their lives with dignity and self-reliance.</p>
                            <ul class="list-unstyled">
                                <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Vocational training programs</li>
                                <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Small business support</li>
                                <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Community integration</li>
                            </ul>
                            <a href="contact.php" class="btn btn-outline-primary">Learn More</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Crisis Response -->
    <section class="py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <span class="region-badge">ACTIVE EMERGENCY</span>
                    <h2 class="section-title">Current Crisis Response</h2>
                    <p class="text-muted">We're currently providing critical assistance in 3 active conflict zones, reaching the most vulnerable displaced populations with life-saving support.</p>
                    
                    <div class="row mt-4">
                        <div class="col-4">
                            <div class="text-center">
                                <div class="impact-number text-danger">15,000+</div>
                                <small class="text-muted">People receiving aid</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="text-center">
                                <div class="impact-number text-danger">3</div>
                                <small class="text-muted">Active responses</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="text-center">
                                <div class="impact-number text-danger">24/7</div>
                                <small class="text-muted">Emergency hotline</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <a href="#" class="btn btn-danger me-3">Emergency Donation</a>
                        <a href="#" class="btn btn-outline-primary">Crisis Updates</a>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="crisis-map">
                        <h5 class="mb-3">Active Response Areas</h5>
                        <div class="list-group">
                            <div class="list-group-item border-0 bg-transparent px-0">
                                <div class="d-flex align-items-center">
                                    <span class="badge bg-danger me-3">URGENT</span>
                                    <div>
                                        <h6 class="mb-1">Northern Conflict Zone</h6>
                                        <p class="mb-0 text-muted small">15,000 newly displaced families needing shelter and food</p>
                                    </div>
                                </div>
                            </div>
                            <div class="list-group-item border-0 bg-transparent px-0">
                                <div class="d-flex align-items-center">
                                    <span class="badge bg-warning me-3">ACTIVE</span>
                                    <div>
                                        <h6 class="mb-1">Coastal Flood Region</h6>
                                        <p class="mb-0 text-muted small">8,000 IDPs displaced by recent flooding</p>
                                    </div>
                                </div>
                            </div>
                            <div class="list-group-item border-0 bg-transparent px-0">
                                <div class="d-flex align-items-center">
                                    <span class="badge bg-warning me-3">ACTIVE</span>
                                    <div>
                                        <h6 class="mb-1">Refugee Camp Support</h6>
                                        <p class="mb-0 text-muted small">Ongoing protection services in 5 major refugee camps</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Success Stories -->
    <section class="py-5 bg-light">
        <div class="container">
            <h2 class="section-title text-center">Stories of Hope</h2>
            <p class="text-center text-muted mb-5">Real stories of resilience from the displaced communities we serve</p>
            
            <div class="row g-4">
                <div class="col-lg-6">
                    <div class="story-card">
                        <div class="d-flex align-items-start mb-3">
                            <img src="assets/uploads/lady.jpg" class="rounded-circle me-3" alt="Amina">
                            <div>
                                <h5 class="mb-1">Amina's Story</h5>
                                <p class="text-muted mb-0">Refugee from Cameroon, now in Salmat</p>
                            </div>
                        </div>
                        <p class="text-muted">"When we fled our village, we lost everything. TOUMAI provided us with emergency shelter and food. Now, with their livelihood program, I've started a small tailoring business that supports my family."</p>
                        <div class="mt-3">
                            <span class="badge bg-light text-dark me-2">Emergency Shelter</span>
                            <span class="badge bg-light text-dark">Livelihood</span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="story-card">
                        <div class="d-flex align-items-start mb-3">
                            <img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?ixlib=rb-4.0.3&auto=format&fit=crop&w=100&h=100&q=80" class="rounded-circle me-3" alt="Samuel">
                            <div>
                                <h5 class="mb-1">Samuel's Journey</h5>
                                <p class="text-muted mb-0">Returnee to South Sudan</p>
                            </div>
                        </div>
                        <p class="text-muted">"After 5 years as a refugee, returning home was both joyful and challenging. TOUMAI helped me secure legal documents and provided agricultural training. Now I can farm my family's land again."</p>
                        <div class="mt-3">
                            <span class="badge bg-light text-dark me-2">Legal Assistance</span>
                            <span class="badge bg-light text-dark">Agriculture</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-5 text-white" style="background: linear-gradient(135deg, var(--primary), #144a6d);">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <h3 class="mb-3">Your Support Makes a Difference</h3>
                    <p class="mb-0">Join us in providing life-saving assistance and sustainable solutions for displaced families worldwide.</p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="register.php" class="btn btn-light btn-lg me-2">Donate Now</a>
                    <a href="contact.php" class="btn btn-outline-light btn-lg">Volunteer</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>