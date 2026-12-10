<?php
$page_title = "Terms of Service - TOUMAI NGO";
$page_description = "Terms and conditions governing the use of TOUMAI NGO's website and services.";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <meta name="description" content="<?php echo $page_description; ?>">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f8f9fa;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Header Styles */
        header {
            background: linear-gradient(135deg, #2c5aa0 0%, #1e3a8a 100%);
            color: white;
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 1.8rem;
            font-weight: bold;
            color: white;
            text-decoration: none;
        }

        .logo span {
            color: #ffd700;
        }

        nav ul {
            display: flex;
            list-style: none;
            gap: 2rem;
        }

        nav a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.3s ease;
        }

        nav a:hover {
            color: #ffd700;
        }

        /* Main Content */
        .terms-content {
            background: white;
            margin: 2rem auto;
            padding: 3rem;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .terms-header {
            text-align: center;
            margin-bottom: 3rem;
        }

        .terms-header h1 {
            color: #2c5aa0;
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .last-updated {
            color: #666;
            font-style: italic;
            margin-bottom: 2rem;
        }

        .section {
            margin-bottom: 2.5rem;
        }

        .section h2 {
            color: #2c5aa0;
            margin-bottom: 1rem;
            font-size: 1.5rem;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 0.5rem;
        }

        .section p {
            margin-bottom: 1rem;
            color: #4a5568;
        }

        .section ul {
            margin-left: 2rem;
            margin-bottom: 1rem;
        }

        .section li {
            margin-bottom: 0.5rem;
            color: #4a5568;
        }

        .highlight-box {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-left: 4px solid #fdcb6e;
            padding: 1.5rem;
            border-radius: 8px;
            margin: 1.5rem 0;
        }

        .contact-info {
            background: #f7fafc;
            padding: 1.5rem;
            border-radius: 8px;
            border-left: 4px solid #2c5aa0;
        }

        /* Footer */
        footer {
            background: #1a202c;
            color: white;
            padding: 3rem 0 1rem;
            margin-top: 3rem;
        }

        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .footer-section h3 {
            color: #ffd700;
            margin-bottom: 1rem;
            font-size: 1.2rem;
        }

        .footer-section p, .footer-section a {
            color: #cbd5e0;
            margin-bottom: 0.5rem;
            display: block;
            text-decoration: none;
        }

        .footer-section a:hover {
            color: #ffd700;
        }

        .footer-bottom {
            text-align: center;
            padding-top: 2rem;
            border-top: 1px solid #2d3748;
            color: #a0aec0;
        }

        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                gap: 1rem;
            }

            nav ul {
                gap: 1rem;
            }

            .terms-content {
                padding: 2rem 1.5rem;
                margin: 1rem;
            }

            .terms-header h1 {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <div class="container">
            <div class="header-content">
                <a href="index.php" class="logo">TOUMAI<span> NGO</span></a>
                <nav>
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <li><a href="aboutus.php">About</a></li>
                        <li><a href="contact.php">Contact</a></li>
                    </ul>
                </nav>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="container">
        <div class="terms-content">
            <div class="terms-header">
                <h1>Terms of Service</h1>
                <p class="last-updated">Last Updated: <?php echo date('F j, Y'); ?></p>
            </div>

            <div class="section">
                <h2>1. Acceptance of Terms</h2>
                <p>By accessing and using the TOUMAI NGO website ("the Site"), you accept and agree to be bound by these Terms of Service. If you do not agree to these terms, please do not use our Site.</p>
            </div>

            <div class="section">
                <h2>2. Use of the Site</h2>
                <p>You agree to use the Site for lawful purposes only and in a manner that does not infringe the rights of, restrict, or inhibit anyone else's use and enjoyment of the Site.</p>
                
                <div class="highlight-box">
                    <strong>Prohibited activities include:</strong>
                    <ul>
                        <li>Violating any applicable laws or regulations</li>
                        <li>Transmitting malicious code or viruses</li>
                        <li>Attempting to gain unauthorized access to our systems</li>
                        <li>Harassing, threatening, or intimidating other users</li>
                        <li>Posting defamatory, obscene, or offensive content</li>
                    </ul>
                </div>
            </div>

            <div class="section">
                <h2>3. Intellectual Property</h2>
                <p>All content on this Site, including text, graphics, logos, images, and software, is the property of TOUMAI NGO or its content suppliers and is protected by international copyright laws.</p>
                <p>You may view, download, and print content from the Site for your personal, non-commercial use, provided you do not modify the content and retain all copyright notices.</p>
            </div>

            <div class="section">
                <h2>4. Donations and Payments</h2>
                <p>When you make a donation through our Site:</p>
                <ul>
                    <li>All donations are final and non-refundable</li>
                    <li>We use secure payment processors to handle transactions</li>
                    <li>You agree to provide accurate and complete payment information</li>
                    <li>We reserve the right to refuse or cancel any donation</li>
                </ul>
            </div>

            <div class="section">
                <h2>5. User Accounts</h2>
                <p>If you create an account on our Site, you are responsible for:</p>
                <ul>
                    <li>Maintaining the confidentiality of your account credentials</li>
                    <li>All activities that occur under your account</li>
                    <li>Providing accurate and current information</li>
                    <li>Notifying us immediately of any unauthorized use</li>
                </ul>
            </div>

            <div class="section">
                <h2>6. Privacy</h2>
                <p>Your use of the Site is also governed by our Privacy Policy, which explains how we collect, use, and protect your personal information.</p>
            </div>

            <div class="section">
                <h2>7. Third-Party Links</h2>
                <p>Our Site may contain links to third-party websites. We are not responsible for the content, privacy policies, or practices of these websites.</p>
            </div>

            <div class="section">
                <h2>8. Disclaimer of Warranties</h2>
                <p>The Site is provided "as is" and "as available" without any warranties of any kind, either express or implied. We do not warrant that the Site will be uninterrupted or error-free.</p>
            </div>

            <div class="section">
                <h2>9. Limitation of Liability</h2>
                <p>TOUMAI NGO shall not be liable for any indirect, incidental, special, consequential, or punitive damages resulting from your use of or inability to use the Site.</p>
            </div>

            <div class="section">
                <h2>10. Indemnification</h2>
                <p>You agree to indemnify and hold harmless TOUMAI NGO, its officers, directors, employees, and agents from any claims, damages, or expenses arising from your use of the Site or violation of these Terms.</p>
            </div>

            <div class="section">
                <h2>11. Modifications to Terms</h2>
                <p>We reserve the right to modify these Terms of Service at any time. We will notify users of significant changes by posting a notice on our Site and updating the "Last Updated" date.</p>
            </div>

            <div class="section">
                <h2>12. Governing Law</h2>
                <p>These Terms shall be governed by and construed in accordance with the laws of [Your Country/State], without regard to its conflict of law provisions.</p>
            </div>

            <div class="section">
                <h2>13. Contact Information</h2>
                <div class="contact-info">
                    <p>If you have any questions about these Terms of Service, please contact us:</p>
                    <p>Email: legal@toumai-ngo.org</p>
                    <p>Address: [Your Organization's Address]</p>
                    <p>Phone: [Your Contact Number]</p>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>TOUMAI NGO</h3>
                    <p>Dedicated to creating positive change through sustainable development projects and community empowerment.</p>
                </div>
                <div class="footer-section">
                    <h3>Quick Links</h3>
                    <a href="index.php">Home</a>
                    <a href="about.php">About Us</a>
                    <a href="projects.php">Our Projects</a>
                    <a href="contact.php">Contact</a>
                </div>
                <div class="footer-section">
                    <h3>Legal</h3>
                    <a href="privacy.php">Privacy Policy</a>
                    <a href="terms.php">Terms of Service</a>
                </div>
                <div class="footer-section">
                    <h3>Contact Info</h3>
                    <p>Email: info@toumai-ngo.org</p>
                    <p>Phone: +(235) 63 65 70 00</p>
                    <p>Address: 123 NGO Street,N'Djamena, Chad</p>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> TOUMAI NGO. All rights reserved.</p>
            </div>
        </div>
    </footer>
</body>
</html>