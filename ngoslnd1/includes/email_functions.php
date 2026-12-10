/**
 * Send donation receipt to donor
 */
function send_donation_receipt($donorEmail, $donorName, $donationId, $amount, $currency, $paymentReference, $receiptNumber, $donationDate, $purpose = 'General Donation') {
    $subject = "Donation Receipt - " . $receiptNumber;
    
    $formattedDate = date('F j, Y', strtotime($donationDate));
    $formattedAmount = $currency . ' ' . number_format($amount, 2);
    
    $message = "
        <html>
        <head>
            <title>Donation Receipt</title>
            <style>
                body { font-family: Arial, sans-serif; color: #333; line-height: 1.6; }
                .receipt-container { max-width: 600px; margin: 0 auto; border: 2px solid #1e6b52; border-radius: 10px; padding: 30px; }
                .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #1e6b52; padding-bottom: 20px; }
                .organization-name { color: #1e6b52; font-size: 28px; font-weight: bold; margin: 0; }
                .receipt-title { text-align: center; font-size: 24px; color: #1e6b52; margin: 20px 0; }
                .details-table { width: 100%; border-collapse: collapse; margin: 20px 0; }
                .details-table td { padding: 12px; border-bottom: 1px solid #ddd; }
                .label { font-weight: bold; color: #555; width: 40%; }
                .amount { font-size: 20px; font-weight: bold; color: #1e6b52; text-align: center; margin: 20px 0; }
                .footer { margin-top: 40px; padding-top: 20px; border-top: 1px solid #ddd; text-align: center; color: #666; font-size: 12px; }
                .thank-you { text-align: center; font-style: italic; margin: 30px 0; color: #555; }
            </style>
        </head>
        <body>
            <div class='receipt-container'>
                <div class='header'>
                    <h1 class='organization-name'>TOUMAI NGO</h1>
                    <div>N'Djamena, Chad</div>
                </div>
                
                <div class='receipt-title'>OFFICIAL DONATION RECEIPT</div>
                
                <p>Dear " . htmlspecialchars($donorName) . ",</p>
                
                <p>Thank you for your generous donation to TOUMAI NGO. Below are the details of your contribution:</p>
                
                <table class='details-table'>
                    <tr>
                        <td class='label'>Receipt Number:</td>
                        <td><strong>" . htmlspecialchars($receiptNumber) . "</strong></td>
                    </tr>
                    <tr>
                        <td class='label'>Donation Date:</td>
                        <td>" . $formattedDate . "</td>
                    </tr>
                    <tr>
                        <td class='label'>Amount:</td>
                        <td><strong>" . $formattedAmount . "</strong></td>
                    </tr>
                    <tr>
                        <td class='label'>Payment Reference:</td>
                        <td>" . htmlspecialchars($paymentReference) . "</td>
                    </tr>
                    <tr>
                        <td class='label'>Purpose:</td>
                        <td>" . htmlspecialchars($purpose) . "</td>
                    </tr>
                    <tr>
                        <td class='label'>Donation ID:</td>
                        <td>" . $donationId . "</td>
                    </tr>
                </table>
                
                <div class='amount'>" . $formattedAmount . "</div>
                
                <div class='thank-you'>
                    Thank you for your generous contribution to our cause. Your support makes a difference in our community.
                </div>
                
                <div class='footer'>
                    <p>This is an official receipt for tax purposes. Please retain for your records.</p>
                    <p>TOUMAI NGO is a registered non-profit organization in Chad.</p>
                    <p>For any questions, please contact us at " . SENDER_EMAIL . "</p>
                </div>
            </div>
        </body>
        </html>
    ";
    
    $headers = [
        'From' => sprintf('%s <%s>', SENDER_NAME, SENDER_EMAIL),
        'Reply-To' => SENDER_EMAIL,
        'Content-Type' => 'text/html; charset=UTF-8',
        'X-Mailer' => 'PHP/' . phpversion()
    ];

    $headerString = implode("\r\n", array_map(
        function ($k, $v) { return "$k: $v"; },
        array_keys($headers),
        $headers
    ));

    return mail($donorEmail, $subject, $message, $headerString);
}