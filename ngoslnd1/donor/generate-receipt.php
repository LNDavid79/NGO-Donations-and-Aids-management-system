<?php
// generate-receipt.php
session_start();
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

// Verify donor access
if ($_SESSION['role'] !== 'donor') {
    header("Location: ../login.php");
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: my_donations.php");
    exit();
}

$donationId = $_GET['id'];
$donorId = $_SESSION['user_id'];

// Get donation details
try {
    $stmt = $pdo->prepare("
        SELECT d.*, c.name as campaign_name, u.name as donor_name, u.email as donor_email,
               u.address as donor_address, u.phone as donor_phone
        FROM donations d 
        LEFT JOIN campaigns c ON d.campaign_id = c.id 
        LEFT JOIN users u ON d.donor_id = u.id
        WHERE d.id = ? AND d.donor_id = ? AND d.status = 'approved'
    ");
    $stmt->execute([$donationId, $donorId]);
    $donation = $stmt->fetch();

    if (!$donation) {
        $_SESSION['donation_error'] = 'Donation not found or not approved for receipt';
        header("Location: my_donations.php");
        exit();
    }

    // Generate receipt number if not exists
    if (empty($donation['receipt_number'])) {
        $receiptNumber = 'TMAI-' . date('Ymd') . '-' . str_pad($donationId, 6, '0', STR_PAD_LEFT);
        $updateStmt = $pdo->prepare("UPDATE donations SET receipt_number = ? WHERE id = ?");
        $updateStmt->execute([$receiptNumber, $donationId]);
        $donation['receipt_number'] = $receiptNumber;
    }

} catch (PDOException $e) {
    error_log("Receipt error: " . $e->getMessage());
    $_SESSION['donation_error'] = 'Error generating receipt';
    header("Location: my_donations.php");
    exit();
}

// Generate HTML receipt (simple version - no PDF for now)
function generateReceiptHTML($donation) {
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Receipt - ' . $donation['receipt_number'] . '</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 40px; line-height: 1.6; }
            .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #333; padding-bottom: 20px; }
            .organization { font-size: 24px; font-weight: bold; color: #2c3e50; margin-bottom: 10px; }
            .receipt-title { font-size: 18px; margin: 10px 0; color: #34495e; }
            .section { margin: 20px 0; }
            .section-title { font-weight: bold; background-color: #f8f9fa; padding: 10px; border-left: 4px solid #3498db; }
            .details-table { width: 100%; border-collapse: collapse; margin: 15px 0; }
            .details-table td { padding: 10px; border-bottom: 1px solid #ddd; }
            .details-table .label { font-weight: bold; width: 30%; background-color: #f8f9fa; }
            .thank-you { text-align: center; margin-top: 40px; padding: 30px; background-color: #f8f9fa; border-radius: 8px; }
            .footer { text-align: center; margin-top: 40px; font-size: 14px; color: #7f8c8d; }
            @media print {
                body { margin: 20px; }
                .no-print { display: none; }
            }
        </style>
    </head>
    <body>
        <div class="header">
            <div class="organization">TOUMAI NGO</div>
            <div class="receipt-title">OFFICIAL DONATION RECEIPT</div>
            <div>Receipt Number: ' . $donation['receipt_number'] . '</div>
            <div>Date Issued: ' . date('F j, Y') . '</div>
        </div>
        
        <div class="section">
            <div class="section-title">Donor Information</div>
            <table class="details-table">
                <tr><td class="label">Donor Name:</td><td>' . htmlspecialchars($donation['donor_name']) . '</td></tr>
                <tr><td class="label">Email:</td><td>' . htmlspecialchars($donation['donor_email']) . '</td></tr>
                <tr><td class="label">Phone:</td><td>' . htmlspecialchars($donation['donor_phone'] ?? 'Not provided') . '</td></tr>
                <tr><td class="label">Address:</td><td>' . htmlspecialchars($donation['donor_address'] ?? 'Not provided') . '</td></tr>
            </table>
        </div>
        
        <div class="section">
            <div class="section-title">Donation Details</div>
            <table class="details-table">
                <tr><td class="label">Donation Date:</td><td>' . date('F j, Y', strtotime($donation['created_at'])) . '</td></tr>
                <tr><td class="label">Donation Type:</td><td>' . ucfirst($donation['type']) . '</td></tr>';
    
    if ($donation['type'] === 'money') {
        $html .= '<tr><td class="label">Amount:</td><td>$' . number_format($donation['amount'], 2) . '</td></tr>';
    } else {
        $html .= '<tr><td class="label">Quantity:</td><td>' . $donation['quantity'] . ' items</td></tr>';
    }
    
    $html .= '
                <tr><td class="label">Description:</td><td>' . htmlspecialchars($donation['description']) . '</td></tr>
                <tr><td class="label">Campaign:</td><td>' . htmlspecialchars($donation['campaign_name'] ?? 'General Donation') . '</td></tr>
                <tr><td class="label">Receipt Number:</td><td>' . $donation['receipt_number'] . '</td></tr>
            </table>
        </div>';
    
    if ($donation['is_recurring']) {
        $html .= '
        <div class="section">
            <div class="section-title">Recurring Donation</div>
            <table class="details-table">
                <tr><td class="label">Recurrence:</td><td>' . ucfirst($donation['recurrence_interval']) . '</td></tr>
                <tr><td class="label">Type:</td><td>Automated recurring donation</td></tr>
            </table>
        </div>';
    }
    
    $html .= '
        <div class="thank-you">
            <h3>Thank You for Your Generous Support!</h3>
            <p>Your donation helps us continue our mission to make a difference in the community.</p>
            <p><strong>Toumai NGO Team</strong></p>
        </div>
        
        <div class="footer">
            <p>Toumai NGO | Official Donation Receipt | ' . $donation['receipt_number'] . '</p>
            <p>This receipt is issued for tax purposes. Please retain for your records.</p>
        </div>
        
        <div class="no-print" style="margin-top: 30px; text-align: center;">
            <button onclick="window.print()" class="btn btn-primary">Print Receipt</button>
            <button onclick="window.close()" class="btn btn-secondary">Close</button>
        </div>
        
        <script>
            window.onload = function() {
                // Auto-print option
                // window.print();
            }
        </script>
    </body>
    </html>';
    
    return $html;
}

// Output the receipt
$receiptHTML = generateReceiptHTML($donation);
echo $receiptHTML;
?>