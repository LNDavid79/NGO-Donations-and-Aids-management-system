<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - TOUMAI NGO</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #2c5aa0;
            --secondary: #34a853;
            --accent: #fbbc05;
            --light: #f8f9fa;
            --dark: #202124;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            color: #333;
            line-height: 1.6;
        }
        
        .navbar-brand {
            font-weight: 700;
            font-size: 1.8rem;
        }
        
        .navbar-brand span {
            color: var(--secondary);
        }
        
        .ln-header {
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)), 
                        url('assets/uploads/teamz1.avif');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 150px 0 80px;
            margin-top: 76px;
        }
        
        .section-title {
            position: relative;
            margin-bottom: 3rem;
        }
        
        .section-title:after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background-color: var(--primary);
        }
        
        .mission-card {
            transition: transform 0.3s ease;
            height: 100%;
        }
        
        .mission-card:hover {
            transform: translateY(-5px);
        }
        
        .mission-icon {
            font-size: 3rem;
            color: var(--primary);
            margin-bottom: 1rem;
        }
        
        .team-member {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .team-photo {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            margin: 0 auto 1rem;
            border: 5px solid var(--light);
        }
        
        footer {
            background-color: var(--dark);
            color: white;
        }
        
        .social-icons a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background-color: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            margin-right: 10px;
            transition: all 0.3s ease;
        }
        
        .social-icons a:hover {
            background-color: var(--primary);
            transform: translateY(-3px);
        }
        
        .btn-primary {
            background-color: var(--primary);
            border-color: var(--primary);
        }
        
        .btn-primary:hover {
            background-color: #1e3f73;
            border-color: #1e3f73;
        }
        
        .btn-success {
            background-color: var(--secondary);
            border-color: var(--secondary);
        }
        
        .btn-success:hover {
            background-color: #2a8744;
            border-color: #2a8744;
        }
        
        .timeline {
            position: relative;
            padding-left: 2rem;
        }
        
        .timeline:before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
            background-color: var(--primary);
        }
        
        .timeline-item {
            position: relative;
            margin-bottom: 2rem;
        }
        
        .timeline-item:before {
            content: '';
            position: absolute;
            left: -2.3rem;
            top: 0.5rem;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background-color: var(--primary);
            border: 3px solid white;
            box-shadow: 0 0 0 3px var(--primary);
        }
    </style>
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

    <!-- Page Header -->
    <section class="ln-header">
        <div class="container text-center">
            <h1 class="display-4 fw-bold mb-4">About TOUMAI NGO</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb justify-content-center">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    
                </ol>
            </nav>
        </div>
    </section>

    <!-- Our Story Section -->
    <section class="py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h2 class="section-title text-center text-lg-start">Our Story</h2>
                    <p class="mb-4">Founded in 2010, TOUMAI began as a small community initiative in response to the growing educational disparities in rural areas. What started as a single classroom project has now evolved into a comprehensive NGO addressing multiple facets of community development.</p>
                    <p class="mb-4">Our name "TOUMAI" is inspired by the archaeological discovery in Chad, representing our commitment to building foundations for future generations while honoring our shared human heritage.</p>
                    <p class="mb-4">Over the past five(5) years, we've expanded our reach to 35 communities across three regions, implementing sustainable programs that empower local populations to become agents of their own development.</p>
                    <a href="contact.php" class="btn btn-primary">Get Involved</a>
                </div>
                <div class="col-lg-6 mt-4 mt-lg-0">
                    <img src="assets/uploads/story.jpg" alt="TOUMAI team in the field" class="img-fluid rounded shadow">
                </div>
            </div>
        </div>
    </section>

    <!-- Our Journey Section -->
    <section class="py-5 bg-light">
        <div class="container">
            <h2 class="section-title text-center">Our Journey</h2>
            <div class="row">
                <div class="col-lg-8 mx-auto">
                    <div class="timeline">
                        <div class="timeline-item">
                            <h4>2020- Foundation</h4>
                            <p>TOUMAI was established with a focus on educational access to refugees,Internally displaced people and Returnees.</p>
                        </div>
                        <div class="timeline-item">
                            <h4>2021 - Expansion</h4>
                            <p>Expanded our programs to include healthcare initiatives, establishing mobile clinics in underserved areas.</p>
                        </div>
                        <div class="timeline-item">
                            <h4>2022 - Environmental Focus</h4>
                            <p>Launched our environmental conservation program, focusing on sustainable agriculture and reforestation.</p>
                        </div>
                        <div class="timeline-item">
                            <h4>2023 - Present Day</h4>
                            <p>Now serving 35 communities with comprehensive development programs and expanding our impact across the Country.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Mission & Vision Section -->
    <section class="py-5">
        <div class="container">
            <h2 class="section-title text-center">Our Mission & Vision</h2>
            <div class="row g-4 mt-4">
                <div class="col-md-4">
                    <div class="card mission-card h-100 text-center shadow-sm">
                        <div class="card-body p-4">
                            <div class="mission-icon">
                                <i class="fas fa-bullseye"></i>
                            </div>
                            <h5 class="card-title">Our Mission</h5>
                            <p class="card-text">To empower underserved communities through sustainable education, healthcare, and environmental initiatives that foster self-reliance and dignity.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card mission-card h-100 text-center shadow-sm">
                        <div class="card-body p-4">
                            <div class="mission-icon">
                                <i class="fas fa-eye"></i>
                            </div>
                            <h5 class="card-title">Our Vision</h5>
                            <p class="card-text">A world where every community has the resources, knowledge, and opportunity to thrive while living in harmony with their environment.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card mission-card h-100 text-center shadow-sm">
                        <div class="card-body p-4">
                            <div class="mission-icon">
                                <i class="fas fa-hand-holding-heart"></i>
                            </div>
                            <h5 class="card-title">Our Values</h5>
                            <p class="card-text">Integrity, Collaboration, Sustainability, Empowerment, and Respect for local knowledge and cultural diversity.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Team Section -->
    <section class="py-5 bg-light">
        <div class="container">
            <h2 class="section-title text-center">Our Leadership Team</h2>
            <p class="text-center mb-5">Meet the dedicated individuals driving TOUMAI's mission forward</p>
            
            <div class="row">
                <div class="col-md-4">
                    <div class="team-member">
                        <img src="assets/uploads/nadege.jpg" alt="Dr. Amina Diallo" class="team-photo">
                        <h5>Dr. Amina Diallo</h5>
                        <p class="text-muted">Executive Director</p>
                        <p>With over 15 years in international development, Dr. Diallo leads our strategic vision and partnerships.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="team-member">
                        <img src="https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?ixlib=rb-4.0.3&auto=format&fit=crop&w=1350&q=80" alt="Michael Johnson" class="team-photo">
                        <h5>Michael Johnson</h5>
                        <p class="text-muted">Program Director</p>
                        <p>Michael oversees the implementation and evaluation of all our community programs.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="team-member">
                        <img src="assets/uploads/sara.jpg" alt="Sarah Chen" class="team-photo">
                        <h5>Sarah Madirebaye</h5>
                        <p class="text-muted">Finance Director</p>
                        <p>Sarah ensures the financial sustainability and transparency of all our operations.</p>
                    </div>
                </div>
            </div>

            <div class="row mt-4">
                <div class="col-md-4">
                    <div class="team-member">
                        <img src="assets/uploads/jessica.jpg" alt="Maria Rodriguez" class="team-photo">
                        <h5>viviane Remadji</h5>
                        <p class="text-muted">Education Program Manager</p>
                        <p>Maria leads our educational initiatives, ensuring quality learning opportunities for all children.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="team-member">
                        <img src="https://images.unsplash.com/photo-1500648767791-00dcc994a43e?ixlib=rb-4.0.3&auto=format&fit=crop&w=634&q=80" alt="David Kim" class="team-photo">
                        <h5>David Kim</h5>
                        <p class="text-muted">Healthcare Program Manager</p>
                        <p>David oversees our health initiatives, bringing medical access to remote communities.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="team-member">
                        <img src="assets/uploads/africa.jpg" alt="Chloe Williams" class="team-photo">
                        <h5>Lucie Tar</h5>
                        <p class="text-muted">Environmental Program Manager</p>
                        <p>Chloe directs our conservation efforts, promoting sustainable practices in all communities.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Partners Section -->
    <section class="py-5">
        <div class="container">
            <h2 class="section-title text-center">Our Partners</h2>
            <p class="text-center mb-5">We collaborate with organizations that share our commitment to sustainable development</p>
            
            <div class="row align-items-center justify-content-center g-4">
                <div class="col-6 col-md-3 text-center">
                    <div class="bg-light p-4 rounded">
                        <h5 class="text-muted">Global Education Fund</h5>
                    </div>
                </div>
                <div class="col-6 col-md-3 text-center">
                    <div class="bg-light p-4 rounded">
                        <h5 class="text-muted">Health for All</h5>
                    </div>
                </div>
                <div class="col-6 col-md-3 text-center">
                    <div class="bg-light p-4 rounded">
                        <h5 class="text-muted">Green Earth Initiative</h5>
                    </div>
                </div>
                <div class="col-6 col-md-3 text-center">
                    <div class="bg-light p-4 rounded">
                        <h5 class="text-muted">Community First</h5>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

   
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>