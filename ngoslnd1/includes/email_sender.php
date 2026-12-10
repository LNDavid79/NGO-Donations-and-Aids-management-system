<?php
// includes/email_sender.php

function sendDonationReceipt($donation, $receipt_html, $pdf_path = null) {
    $to = $donation['donor_email'];
    $subject = "Donation Receipt - " . ($donation['receipt_number'] ?? 'Your Donation');
    
    $message = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; color: #333; }
            .header { background: #1e6b52; color: white; padding: 20px; text-align: center; }
            .content { padding: 20px; }
            .footer { background: #f8f9fa; padding: 15px; text-align: center; font-size: 12px; color: #666; }
        </style>
    </head>
    <body>
        <div class='header'>
            <h1>TOUMAI NGO</h1>
            <p>Official Donation Receipt</p>
        </div>
        
        <div class='content'>
            <h2>Thank you for your generous donation!</h2>
            <p>Dear " . htmlspecialchars($donation['donor_name']) . ",</p>
            
            <p>We have successfully received your donation of <strong>" . ($donation['currency'] ?? 'XAF') . " " . number_format($donation['amount'], 2) . "</strong>.</p>
            
            <p><strong>Donation Details:</strong></p>
            <ul>
                <li>Receipt Number: " . ($donation['receipt_number'] ?? 'N/A') . "</li>
                <li>Date: " . date('F j, Y', strtotime($donation['donation_date'])) . "</li>
                <li>Reference: " . htmlspecialchars($donation['payment_reference'] ?? 'N/A') . "</li>
            </ul>
            
            <p>Your contribution will help us continue our important work in the community.</p>
            
            <p>Please find your official receipt attached to this email for your records.</p>
            
            <p>With gratitude,<br>
            <strong>The TOUMAI NGO Team</strong></p>
        </div>
        
        <div class='footer'>
            <p>TOUMAI NGO | N'Djamena, Chad | info@toumai-ngo.org</p>
            <p>This is an automated email. Please do not reply to this message.</p>
        </div>
    </body>
    </html>
    ";
    
    // Headers
    $headers = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: TOUMAI NGO <noreply@toumai-ngo.org>" . "\r\n";
    
    // For now, we'll use mail() - consider using PHPMailer for better functionality
    $mail_sent = mail($to, $subject, $message, $headers);
    
    return $mail_sent;
}
