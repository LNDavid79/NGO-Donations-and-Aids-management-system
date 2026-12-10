<?php
// donor/verify_payment.php
session_start();
require_once '../includes/config.php';
require_once '../includes/receipt_generator.php';

$reference = $_GET['reference'] ?? '';

if (!$reference) {
    die('Invalid reference');
}

// Check if user is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'donor') {
    die('Please log in to complete your donation');
}

$logged_in_donor_id = $_SESSION['user_id'];
$logged_in_donor_name = $_SESSION['name'] ?? '';
$logged_in_donor_email = $_SESSION['email'] ?? '';

// Verify payment with Paystack
$secretKey = PAYSTACK_SECRET_KEY;
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'https://api.paystack.co/transaction/verify/' . $reference);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $secretKey
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
curl_close($ch);

$result = json_decode($response, true);

if ($result && $result['data']['status'] === 'success') {
    $paystackData = $result['data'];
    
    // Extract donor information from metadata
    $bankName = '';
    $email = $paystackData['customer']['email'];
    $amount = $paystackData['amount'] / 100; // Convert from pesewas
    
    if (isset($paystackData['metadata']['custom_fields'])) {
        foreach ($paystackData['metadata']['custom_fields'] as $field) {
            if ($field['variable_name'] === 'bank_name') {
                $bankName = $field['value'];
            }
        }
    }
    
    // Use the LOGGED IN donor ID instead of creating a new one
    $donorId = $logged_in_donor_id;
    
    if ($donorId) {
        // Create donation record with logged-in donor ID
        $donationId = createDonationRecord($pdo, $donorId, $amount, $reference, $paystackData, $bankName, $logged_in_donor_name);
        
        if ($donationId) {
            // Generate and send receipt
            $receipt_sent = generateAndSendDonationReceipt($pdo, $donationId);
            
            // Get donation details for display
            $stmt = $pdo->prepare("
                SELECT d.amount, d.currency, u.name as donor_name, d.receipt_number 
                FROM donations d 
                JOIN users u ON d.donor_id = u.id 
                WHERE d.id = ?
            ");
            $stmt->execute([$donationId]);
            $donation = $stmt->fetch();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Payment Successful</title>
    <style>
        body { font-family: Arial, sans-serif; text-align: center; padding: 20px; }
        .success { color: green; font-size: 24px; margin-bottom: 20px; }
        .btn { 
            display: inline-block; 
            padding: 12px 24px; 
            margin: 10px;
            background: #28a745; 
            color: white; 
            text-decoration: none; 
            border-radius: 5px;
        }
        .btn:hover { background: #218838; }
        .receipt { 
            text-align: left; 
            max-width: 600px; 
            margin: 20px auto; 
            padding: 20px; 
            border: 2px solid #28a745; 
            border-radius: 10px;
        }
        .receipt-info { margin: 20px 0; padding: 15px; border-radius: 5px; }
        .email-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .email-warning { background: #fff3cd; color: #856404; border: 1px solid #ffeaa7; }
    </style>
</head>
<body>
    <div class="success">✅ Payment Successful!</div>
    
    <div class="receipt">
        <h2 style="text-align: center; color: #28a745;">TOUMAI NGO</h2>
        <h3 style="text-align: center;">OFFICIAL DONATION RECEIPT</h3>
        
        <p>Dear <strong><?= htmlspecialchars($donation['donor_name']) ?></strong>,</p>
        
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="padding: 8px; border-bottom: 1px solid #ddd;"><strong>Receipt Number:</strong></td>
                <td style="padding: 8px; border-bottom: 1px solid #ddd;"><?= $donation['receipt_number'] ?></td>
            </tr>
            <tr>
                <td style="padding: 8px; border-bottom: 1px solid #ddd;"><strong>Donation Date:</strong></td>
                <td style="padding: 8px; border-bottom: 1px solid #ddd;"><?= date('F j, Y') ?></td>
            </tr>
            <tr>
                <td style="padding: 8px; border-bottom: 1px solid #ddd;"><strong>Amount:</strong></td>
                <td style="padding: 8px; border-bottom: 1px solid #ddd;">GHS <?= number_format($donation['amount'], 2) ?></td>
            </tr>
            <tr>
                <td style="padding: 8px; border-bottom: 1px solid #ddd;"><strong>Reference ID:</strong></td>
                <td style="padding: 8px; border-bottom: 1px solid #ddd;"><?= htmlspecialchars($reference) ?></td>
            </tr>
        </table>
        
        <div style="text-align: center; margin: 20px 0; font-size: 18px; color: #28a745; font-weight: bold;">
            GHS <?= number_format($donation['amount'], 2) ?>
        </div>
        
        <p style="text-align: center;">Thank you for your generous contribution!</p>
        <p style="text-align: center; font-size: 12px; color: #666;">
            Please save or print this receipt for your records.
        </p>
    </div>

    <div class="receipt-info <?= $receipt_sent ? 'email-success' : 'email-warning' ?>">
        <?php if ($receipt_sent): ?>
            <p style="color: green;">✅ A receipt has been sent to your email address!</p>
        <?php else: ?>
            <p style="color: orange;">⚠️ Payment successful, but we couldn't send the receipt email.</p>
            <p><small>Please save or print the receipt above for your records.</small></p>
        <?php endif; ?>
    </div>
    
    <div>
        <button onclick="window.print()" class="btn">🖨️ Print Receipt</button>
        <a href="dashboard.php" class="btn">🏠 Back to Dashboard</a>
        <a href="donate.php" class="btn">💰 Make Another Donation</a>
    </div>
</body>
</html>
<?php
        } else {
            showError("Failed to create donation record.");
        }
    } else {
        showError("Failed to process donor information.");
    }
} else {
    showError("Payment verification failed.");
}

function createDonationRecord($pdo, $donorId, $amount, $reference, $paystackData, $bankName, $donorName) {
    $stmt = $pdo->prepare("
        INSERT INTO donations (
            donor_id, paystack_reference, payment_gateway, paystack_data,
            type, is_monetary, amount, currency, description, status,
            is_anonymous, is_recurring, created_at, updated_at
        ) VALUES (?, ?, 'paystack', ?, 'money', 1, ?, 'GHS', ?, 'approved', 0, 0, NOW(), NOW())
    ");
    
    $description = "Paystack donation via " . $bankName . " - Donor: " . $donorName;
    $paystackDataJson = json_encode($paystackData);
    
    try {
        $stmt->execute([$donorId, $reference, $paystackDataJson, $amount, $description]);
        return $pdo->lastInsertId();
    } catch (PDOException $e) {
        error_log("Error creating donation: " . $e->getMessage());
        return false;
    }
}

function showError($message) {
    echo "
    <div style='text-align: center; padding: 50px;'>
        <h3 style='color: red;'>❌ $message</h3>
        <p>Please contact support if you were charged.</p>
        <a href='dashboard.php' style='display: inline-block; padding: 10px 20px; background: #6c757d; color: white; text-decoration: none; border-radius: 5px;'>
            🏠 Back to Dashboard
        </a>
    </div>
    ";
}
?>