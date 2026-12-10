<?php
// Load Composer's autoloader
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$mail = new PHPMailer(true);

try {
    // Server settings
    $mail->isSMTP();                                            
    $mail->Host       = 'smtp.gmail.com';                    
    $mail->SMTPAuth   = true;                                   
    $mail->Username   = ''; // Your Gmail
    $mail->Password   = ''; // Use Gmail App Password
    $mail->SMTPSecure = 'tls';            
    $mail->Port       = 587;                                    

    // Sender and recipient
    $mail->setFrom('', 'TOUMAI NGO');
    $mail->addAddress($email, $fullname);    

    // Content
    $mail->isHTML(true);                                 
    $mail->Subject = 'Test Email from PHPMailer';
    $mail->Body    = 'This is a <b>test email</b> sent using PHPMailer and Gmail SMTP.';
    $mail->AltBody = 'This is a test email sent using PHPMailer and Gmail SMTP.';

    $mail->send();
    echo '✅ Email has been sent successfully';
} catch (Exception $e) {
    echo "❌ Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
}
