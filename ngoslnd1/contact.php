<?php
require 'includes/config.php'; // Database connection
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Contact Us - TOUMAI NGO</title>
  <!-- Bootstrap 5 CSS -->
  <link href="assets/bootstrap/css/bootstrap.min.css" rel="stylesheet">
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
    .navbar-brand { font-weight: 700; font-size: 1.8rem; }
    .navbar-brand span { color: var(--secondary); }
    .page-header {
      background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)),
                  url('assets/uploads/education.avif');
      background-size: cover;
      background-position: center;
      color: white;
      padding: 150px 0 80px;
      margin-top: 76px;
    }
    .section-title { position: relative; margin-bottom: 3rem; }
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
    .contact-info { margin-bottom: 2rem; }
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
    footer { background-color: var(--dark); color: white; }
    .btn-primary {
      background-color: var(--primary);
      border-color: var(--primary);
    }
    .btn-primary:hover {
      background-color: #1e3f73;
      border-color: #1e3f73;
    }
    .faq-item { margin-bottom: 1rem; border-radius: 8px; box-shadow: 0 3px 10px rgba(0,0,0,0.08); }
    .faq-question { padding: 1.25rem; background: white; cursor: pointer; display: flex; justify-content: space-between; font-weight: 600; }
    .faq-answer { padding: 0 1.25rem; max-height: 0; overflow: hidden; transition: max-height 0.3s ease, padding 0.3s ease; background: white; }
    .faq-item.active .faq-answer { padding: 1.25rem; max-height: 500px; }
    .office-card:hover { transform: translateY(-5px); transition: 0.3s; }
  </style>
</head>
<body>

  <!-- Navbar -->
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
          <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
          <li class="nav-item"><a class="nav-link" href="aboutus.php">About Us</a></li>
          <li class="nav-item"><a class="nav-link" href="programs_impacts.php">Programs</a></li>
          <li class="nav-item"><a class="nav-link" href="campaigns.php">Campaigns</a></li>
          <li class="nav-item"><a class="nav-link active" href="contact.php">Contact</a></li>
          <li class="nav-item ms-2"><a class="btn btn-success" href="register.php">Donate</a></li>
        </ul>
      </div>
    </div>
  </nav>

  <!-- Page Header -->
  <section class="page-header text-center">
    <div class="container">
      <h1 class="display-4 fw-bold mb-4">Contact Us</h1>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb justify-content-center">
          <li class="breadcrumb-item"><a href="index.php">Home</a></li>
          <li class="breadcrumb-item active">Contact</li>
        </ol>
      </nav>
    </div>
  </section>

  <!-- Contact Section -->
  <section class="py-5">
    <div class="container">
      <div class="row">
        <!-- Contact Info -->
        <div class="col-lg-6">
          <h2 class="section-title text-center text-lg-start mb-4">Get In Touch</h2>
          <p class="mb-5">We'd love to hear from you. Whether you have questions about our programs, want to volunteer, or are interested in partnership opportunities, please reach out.</p>

          <div class="contact-info">
            <div class="d-flex mb-4">
              <div class="contact-icon"><i class="fas fa-map-marker-alt"></i></div>
              <div><h5>Our Location</h5><p>123 Community Street, Sarh</p></div>
            </div>
            <div class="d-flex mb-4">
              <div class="contact-icon"><i class="fas fa-phone"></i></div>
              <div><h5>Phone Number</h5><p>+(235) 62 67 89 00</p></div>
            </div>
            <div class="d-flex mb-4">
              <div class="contact-icon"><i class="fas fa-envelope"></i></div>
              <div><h5>Email Address</h5><p>info@toumai.org</p></div>
            </div>
            <div class="d-flex">
              <div class="contact-icon"><i class="fas fa-clock"></i></div>
              <div><h5>Office Hours</h5><p>Monday - Friday: 9:00 AM - 5:00 PM</p></div>
            </div>
          </div>
        </div>

        <!-- Contact Form -->
        <div class="col-lg-6">
          <div class="bg-light p-4 rounded shadow-sm">
            <h4 class="mb-4">Send us a Message</h4>
            <form action="contact_process.php" method="POST">
              <div class="row">
                <div class="col-md-6 mb-3">
                  <label for="firstName" class="form-label">First Name</label>
                  <input type="text" name="firstName" class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                  <label for="lastName" class="form-label">Last Name</label>
                  <input type="text" name="lastName" class="form-control" required>
                </div>
              </div>
              <div class="mb-3">
                <label for="email" class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control" required>
              </div>
              <div class="mb-3">
                <label for="subject" class="form-label">Subject</label>
                <select class="form-select" name="subject" required>
                  <option value="" disabled selected>Select a subject</option>
                  <option value="General Inquiry">General Inquiry</option>
                  <option value="Volunteer Opportunities">Volunteer Opportunities</option>
                  <option value="Partnership">Partnership</option>
                  <option value="Donation Questions">Donation Questions</option>
                  <option value="Media Inquiry">Media Inquiry</option>
                  <option value="Other">Other</option>
                </select>
              </div>
              <div class="mb-3">
                <label for="message" class="form-label">Message</label>
                <textarea name="message" class="form-control" rows="5" required></textarea>
              </div>
              <button type="submit" class="btn btn-primary w-100">Send Message</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- FAQ Section -->
  <section class="py-5 bg-light">
    <div class="container">
      <h2 class="section-title text-center">Frequently Asked Questions</h2>
      <div class="row justify-content-center">
        <div class="col-lg-8">
          <div class="faq-item">
            <div class="faq-question">How can I volunteer with TOUMAI NGO? <i class="fas fa-chevron-down"></i></div>
            <div class="faq-answer"><p>You can apply online; we’ll match your skills with our ongoing projects.</p></div>
          </div>
          <div class="faq-item">
            <div class="faq-question">Where does my donation go? <i class="fas fa-chevron-down"></i></div>
            <div class="faq-answer"><p>85% of donations support field programs; 10% admin; 5% fundraising.</p></div>
          </div>
          <div class="faq-item">
            <div class="faq-question">How can my organization partner with TOUMAI? <i class="fas fa-chevron-down"></i></div>
            <div class="faq-answer"><p>Email partnerships@toumai.org for collaboration options.</p></div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <?php include 'includes/footer.php'; ?>

  <script src="assets/uploads/bootstrap.bundle.min.js"></script>
  <script>
    document.querySelectorAll('.faq-question').forEach(q => {
      q.addEventListener('click', () => q.parentElement.classList.toggle('active'));
    });
  </script>
</body>
</html>
