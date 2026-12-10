<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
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
        
        .hero-section {
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)), 
                        url('https://images.unsplash.com/photo-1488521787991-ed7bbaae773c?ixlib=rb-4.0.3&auto=format&fit=crop&w=1350&q=80');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 150px 0 100px;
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
        
        .program-card {
            transition: transform 0.3s ease;
            height: 100%;
        }
        
        .program-card:hover {
            transform: translateY(-10px);
        }
        
        .impact-section {
            background-color: var(--primary);
            color: white;
        }
        
        .stat-number {
            font-size: 3rem;
            font-weight: 700;
            color: var(--accent);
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
        
        .contact-info {
            margin-bottom: 2rem;
        }
        
        .contact-icon {
            width: 50px;
            height: 50px;
            background-color: var(--primary);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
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
        
        .page-header {
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)), 
                        url('https://images.unsplash.com/photo-1521737711867-e3b97375f902?ixlib=rb-4.0.3&auto=format&fit=crop&w=1350&q=80');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 150px 0 80px;
            margin-top: 76px;
        }
        
        .breadcrumb-item a {
            color: white;
            text-decoration: none;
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
        
        .faq-item {
            margin-bottom: 1rem;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
        }
        
        .faq-question {
            padding: 1.25rem;
            background-color: white;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 600;
        }
        
        .faq-answer {
            padding: 0 1.25rem;
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease, padding 0.3s ease;
            background-color: white;
        }
        
        .faq-item.active .faq-answer {
            padding: 1.25rem;
            max-height: 500px;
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
     </style> 
<body>  <!-- Footer -->
    <footer class="pt-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4">
                    <h4 class="mb-4">TOUMAI NGO</h4>
                    <p class="mb-4">Building sustainable communities through education, healthcare, and environmental initiatives.</p>
                    <div class="social-icons">
                        <a href="https://facebook.com/toumaingo" target="_blank" class="text-white me-3"><i class="fab fa-facebook-f"></i></a>
                        <a href="https://twitter.com/toumaingo" target="_blank" class="text-white me-3"><i class="fab fa-twitter"></i></a>
                        <a href="https://instagram.com/toumaingo" target="_blank" class="text-white me-3"><i class="fab fa-instagram"></i></a>
                        <a href="https://linkedin.com/company/toumaingo" target="_blank" class="text-white"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
                <div class="col-lg-2">
                    <h5 class="mb-4">Quick Links</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="../index.php" class="text-decoration-none text-white-50">Home</a></li>
                        <li class="mb-2"><a href="../aboutus.php" class="text-decoration-none text-white-50">About Us</a></li>
                        <li class="mb-2"><a href="../programs_impacts.php" class="text-decoration-none text-white-50">Programs</a></li>
                        <li class="mb-2"><a href="../campaigns.php" class="text-decoration-none text-white-50">campaigns</a></li>
                        <li class="mb-2"><a href="../contact.php" class="text-decoration-none text-white-50">Contact</a></li>
                    </ul>
                </div>
                <div class="col-lg-3">
                    <h5 class="mb-4">Contact Info</h5>
                    <p class="text-white-50 mb-2"><i class="fas fa-map-marker-alt me-2"></i> 320 Ngarta Road</p>
                    <p class="text-white-50 mb-2"><i class="fas fa-phone me-2"></i>+235 66 56 89 00</p>
                    <p class="text-white-50 mb-2"><i class="fas fa-envelope me-2"></i> info@toumai.org</p>
                </div>
                <div class="col-lg-3">
                    <h5 class="mb-4">Newsletter</h5>
                    <p class="text-white-50 mb-3">Subscribe to our newsletter to stay updated on our projects and impact.</p>
                    
                    <?php if (isset($_SESSION['newsletter_message'])): ?>
                        <div class="alert alert-<?= $_SESSION['message_type'] === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show" role="alert">
                            <?= htmlspecialchars($_SESSION['newsletter_message']) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                        <?php 
                        // Clear the message after displaying
                        unset($_SESSION['newsletter_message']);
                        unset($_SESSION['message_type']);
                        ?>
                    <?php endif; ?>
                    
                    <form action="newsletter_subscribe.php" method="POST">
                        <div class="input-group mb-3">
                            <input type="email" name="email" class="form-control" placeholder="Your Email" aria-label="Your Email" required>
                            <button class="btn btn-primary" type="submit" name="subscribe">Subscribe</button>
                        </div>
                    </form>
                </div>
            </div>
            <hr class="my-5 bg-white-50">
            <div class="text-center py-3">
                <p class="text-white-50 mb-0">&copy; 2025 TOUMAI NGO. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>