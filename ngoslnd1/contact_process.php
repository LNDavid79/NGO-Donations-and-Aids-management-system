<?php
require 'includes/config.php'; // Database connection
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require 'vendor/autoload.php'; // PHPMailer

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $firstName = trim($_POST['firstName'] ?? '');
    $lastName  = trim($_POST['lastName'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $subject   = trim($_POST['subject'] ?? '');
    $message   = trim($_POST['message'] ?? '');
    $errors = [];

    // Validate first name
    if (empty($firstName)) {
        $errors[] = "First name is required.";
    } elseif (!preg_match("/^[a-zA-Z-' ]*$/", $firstName)) {
        $errors[] = "Only letters and white space allowed in first name.";
    }

    // Validate last name
    if (empty($lastName)) {
        $errors[] = "Last name is required.";
    } elseif (!preg_match("/^[a-zA-Z-' ]*$/", $lastName)) {
        $errors[] = "Only letters and white space allowed in last name.";
    }

    // Validate email
    if (empty($email)) {
        $errors[] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }

    // Validate subject
    if (empty($subject)) {
        $errors[] = "Subject is required.";
    }

    // Validate message
    if (empty($message)) {
        $errors[] = "Message is required.";
    } elseif (strlen($message) < 10) {
        $errors[] = "Message should be at least 10 characters long.";
    }

    if (empty($errors)) {
        try {
            // Insert into database
            $stmt = $pdo->prepare("INSERT INTO contacts (first_name, last_name, email, subject, message) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$firstName, $lastName, $email, $subject, $message]);

            // Send email to admin
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'leonelnoubarebayedavid@gmail.com';
            $mail->Password   = 'mvkr bhpe wpks flld'; // Gmail App Password
            $mail->SMTPSecure = 'ssl';
            $mail->Port       = 465;
            $mail->Timeout    = 30;

            $mail->setFrom('leonelnoubarebayedavid@gmail.com', 'TOUMAI NGO');
            $mail->addAddress('noubarebaye@gmail.com', 'Admin');
            $mail->addReplyTo($email, "$firstName $lastName");

            $mail->Subject = "New Contact Message: $subject";
            $mail->Body    = "Name: $firstName $lastName\nEmail: $email\nSubject: $subject\nMessage:\n$message";

            $mail->send();
            $success = "Thank you for your message! We'll get back to you soon.";

        } catch (Exception $e) {
            $errors[] = "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
        }
    }
}
?>

<!-- HTML result display (your design unchanged) -->
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Contact Submission - TOUMAI NGO</title>
    <link href="assets/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --primary: #2c5aa0; --secondary: #34a853; --light: #f8f9fa; }
        body { font-family: 'Inter', sans-serif; background-color: var(--light); min-height: 100vh; display: flex; align-items: center; }
        .result-container { max-width: 600px; margin: 0 auto; }
        .card { border: none; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .btn-primary { background-color: var(--primary); border-color: var(--primary); }
        .btn-primary:hover { background-color: #1e3f73; border-color: #1e3f73; }
    </style>
</head>
<body>
<div class="container">
    <div class="result-container">
        <div class="card">
            <div class="card-body p-5 text-center">
                <?php if (!empty($errors)): ?>
                    <div class="mb-4">
                        <div class="text-danger mb-3"><i class="fas fa-exclamation-triangle fa-3x"></i></div>
                        <h3 class="text-danger mb-3">Oops! Something went wrong</h3>
                        <div class="alert alert-danger">
                            <ul class="mb-0 text-start">
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo htmlspecialchars($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                    <a href="contact.php" class="btn btn-primary">Go Back</a>
                <?php elseif (isset($success)): ?>
                    <div class="mb-4">
                        <div class="text-success mb-3"><i class="fas fa-check-circle fa-3x"></i></div>
                        <h3 class="text-success mb-3">Message Sent Successfully!</h3>
                        <p class="mb-4"><?php echo htmlspecialchars($success); ?></p>
                    </div>
                    <div class="d-grid gap-2 d-md-flex justify-content-md-center">
                        <a href="contact.php" class="btn btn-outline-primary me-md-2">Send Another Message</a>
                        <a href="index.php" class="btn btn-primary">Go to Homepage</a>
                    </div>
                <?php else: ?>
                    <div class="mb-4">
                        <div class="text-warning mb-3"><i class="fas fa-exclamation-circle fa-3x"></i></div>
                        <h3 class="text-warning mb-3">Invalid Access</h3>
                        <p class="mb-4">Please use the contact form to send messages.</p>
                    </div>
                    <a href="contact.php" class="btn btn-primary">Go to Contact Form</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<script src="assets/uploads/bootstrap.bundle.min.js"></script>
</body>
</html>
