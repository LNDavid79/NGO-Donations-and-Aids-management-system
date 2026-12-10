/**
 * Send email notification to admin using PHPMailer
 */
function sendEmailToAdmin($firstName, $lastName, $email, $subject, $message, $contactId) {
    try {
        // Load Composer's autoloader
        require 'vendor/autoload.php';
        
        // Create PHPMailer instance
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        
        // Server settings
        $mail->isSMTP();                                            // Send using SMTP
        $mail->Host       = 'your-smtp-host.com';                   // Set the SMTP server
        $mail->SMTPAuth   = true;                                   // Enable SMTP authentication
        $mail->Username   = 'your-email@toumai.org';                // SMTP username
        $mail->Password   = 'your-email-password';                 // SMTP password
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS; // Enable TLS encryption
        $mail->Port       = 587;                                    // TCP port to connect to
        
        // Alternatively, for simple hosting without SMTP:
        // $mail->isMail(); // Use PHP's mail() function
        
        // Recipients
        $mail->setFrom('noreply@toumai.org', SITE_NAME);
        $mail->addAddress(ADMIN_EMAIL, 'TOUMAI Admin');     // Add admin email
        $mail->addReplyTo($email, $firstName . ' ' . $lastName);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = EMAIL_SUBJECT_PREFIX . " " . $subject . " - From: " . $firstName . " " . $lastName;
        
        // Email body (same HTML as before)
        $emailBody = "..."; // Use the same HTML email body from above
        
        $mail->Body = $emailBody;
        $mail->AltBody = "New contact form submission\n\nFrom: $firstName $lastName\nEmail: $email\nSubject: $subject\nMessage: $message";
        
        $mail->send();
        return true;
        
    } catch (Exception $e) {
        error_log("PHPMailer error: " . $mail->ErrorInfo);
        return false;
    }
}