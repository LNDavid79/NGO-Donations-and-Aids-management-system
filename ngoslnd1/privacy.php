<?php
$page_title = "Privacy Policy - TOUMAI NGO";
$page_description = "Learn how TOUMAI NGO protects your privacy and handles your personal information.";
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
        .privacy-content {
            background: white;
            margin: 2rem auto;
            padding: 3rem;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .privacy-header {
            text-align: center;
            margin-bottom: 3rem;
        }

        .privacy-header h1 {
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

            .privacy-content {
                padding: 2rem 1.5rem;
                margin: 1rem;
            }

            .privacy-header h1 {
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
                        <li><a href="about.php">About</a></li>
                        <li><a href="projects.php">Projects</a></li>
                        <li><a href="contact.php">Contact</a></li>
                    </ul>
                </nav>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="container">
        <div class="privacy-content">
            <div class="privacy-header">
                <h1>Privacy Policy</h1>
                <p class="last-updated">Last Updated: <?php echo date('F j, Y'); ?></p>
            </div>

            <div class="section">
                <h2>1. Introduction</h2>
                <p>TOUMAI NGO ("we," "our," or "us") is committed to protecting your privacy. This Privacy Policy explains how we collect, use, disclose, and safeguard your information when you visit our website or interact with our services.</p>
            </div>

            <div class="section">
                <h2>2. Information We Collect</h2>
                <p>We may collect the following types of information:</p>
                <ul>
                    <li><strong>Personal Information:</strong> Name, email address, phone number when you voluntarily provide it</li>
                    <li><strong>Usage Data:</strong> Information about how you use our website</li>
                    <li><strong>Technical Data:</strong> IP address, browser type, operating system</li>
                    <li><strong>Donation Information:</strong> Payment details (processed securely through our payment partners)</li>
                </ul>
            </div>

            <div class="section">
                <h2>3. How We Use Your Information</h2>
                <p>We use the information we collect for the following purposes:</p>
                <ul>
                    <li>To provide and maintain our services</li>
                    <li>To process donations and communicate about them</li>
                    <li>To send updates about our projects and initiatives</li>
                    <li>To improve our website and services</li>
                    <li>To comply with legal obligations</li>
                </ul>
            </div>

            <div class="section">
                <h2>4. Data Sharing and Disclosure</h2>
                <p>We do not sell, trade, or rent your personal information to third parties. We may share information with:</p>
                <ul>
                    <li>Trusted service providers who assist our operations</li>
                    <li>Legal authorities when required by law</li>
                    <li>Other NGOs in our network for collaborative projects (with your consent)</li>
                </ul>
            </div>

            <div class="section">
                <h2>5. Data Security</h2>
                <p>We implement appropriate security measures to protect your personal information. However, no method of transmission over the Internet is 100% secure, and we cannot guarantee absolute security.</p>
            </div>

            <div class="section">
                <h2>6. Your Rights</h2>
                <p>You have the right to:</p>
                <ul>
                    <li>Access your personal information</li>
                    <li>Correct inaccurate data</li>
                    <li>Request deletion of your data</li>
                    <li>Opt-out of marketing communications</li>
                    <li>Withdraw consent at any time</li>
                </ul>
            </div>

            <div class="section">
                <h2>7. Cookies and Tracking</h2>
                <p>We use cookies and similar technologies to enhance your experience on our website. You can control cookie settings through your browser preferences.</p>
            </div>

            <div class="section">
                <h2>8. International Transfers</h2>
                <p>As an international NGO, your data may be transferred to and processed in countries outside your residence. We ensure appropriate safeguards are in place for such transfers.</p>
            </div>

            <div class="section">
                <h2>9. Children's Privacy</h2>
                <p>Our services are not directed to individuals under 13. We do not knowingly collect personal information from children under 13.</p>
            </div>
            <div class="section">
                <h2>10. Changes to This Policy</h2>
                <p>We may update this Privacy Policy from time to time. We will notify you of any changes by posting the new policy on this page and updating the "Last Updated" date.</p>
            </div>

            <div class="section">
                <h2>11. Contact Us</h2>
                <div class="contact-info">
                    <p>If you have any questions about this Privacy Policy, please contact us:</p>
                    <p>Email: privacy@toumai-ngo.org</p>
                    <p>Address: 23 Ngarta road,Djam,Chad</p>
                    <p>Phone: +235 63 45 98 60</p>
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
                    <p>Phone: +(235) 63 75 98 64</p>
                    <p>Address: 123 NGO Street,N'djam,Chad</p>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> TOUMAI NGO. All rights reserved.</p>
            </div>
        </div>
    </footer>
</body>
</html>