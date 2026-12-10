<?php
// donor/payment_callback.php
session_start();
require_once '../includes/config.php';
require_once '../includes/receipt_generator.php';
$secretKey = PAYSTACK_SECRET_KEY; // Use the constant from config.php

$donation_id = intval($_GET['donation_id'] ?? 0);
$reference = $_GET['reference'] ?? '';

if (!$reference) {
    die('Invalid reference');
}

// Verify payment with Paystack
$secretKey = '';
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
    // ✅ Update donation status in DB
    $stmt = $pdo->prepare("UPDATE donations SET status='completed', payment_reference=? WHERE id=?");
    $stmt->execute([$reference, $donation_id]);
    
    // Generate and send receipt using your existing email system
    $receipt_sent = generateAndSendDonationReceipt($pdo, $donation_id);
    
    // Get donation details for display
    $stmt = $pdo->prepare("
        SELECT d.amount, d.currency, u.name as donor_name, d.receipt_number 
        FROM donations d 
        JOIN users u ON d.donor_id = u.id 
        WHERE d.id = ?
    ");
    $stmt->execute([$donation_id]);
    $donation = $stmt->fetch();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Payment Successful</title>
    <style>
        body { font-family: Arial, sans-serif; text-align: center; padding: 50px; }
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
        .receipt-info { margin: 20px 0; padding: 15px; background: #f8f9fa; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="success">✅ Payment Successful!</div>
    
    <?php if ($donation): ?>
        <p>Thank you, <strong><?= htmlspecialchars($donation['donor_name']) ?></strong>, for your kind donation of <?= $donation['currency'] ?> <?= number_format($donation['amount'], 2) ?>.</p>
    <?php endif; ?>
    
    <p>Your reference ID: <strong><?= htmlspecialchars($reference) ?></strong></p>
    
    <?php if ($donation && !empty($donation['receipt_number'])): ?>
        <p>Receipt Number: <strong><?= $donation['receipt_number'] ?></strong></p>
    <?php endif; ?>
    
    <div class="receipt-info">
        <?php if ($receipt_sent): ?>
            <p style="color: green;">📧 A receipt has been sent to your email address!</p>
        <?php else: ?>
            <p style="color: orange;">⚠️ Payment successful, but we couldn't send the receipt email.</p>
            <p><small>You can request a receipt from your dashboard.</small></p>
        <?php endif; ?>
    </div>
    
    <div>
        <a href="../donor/dashboard.php" class="btn">🏠 Back to Dashboard</a>
        <a href="../donor/make_donation.php" class="btn">💰 Make Another Donation</a>
        <?php if (!$receipt_sent): ?>
            <a href="../donor/request_receipt.php?donation_id=<?= $donation_id ?>" class="btn">📧 Request Receipt</a>
        <?php endif; ?>
    </div>
</body>
</html>
<?php
} else {
    // Payment failed
    echo "
    <div style='text-align: center; padding: 50px;'>
        <h3 style='color: red;'>❌ Payment verification failed.</h3>
        <p>Please contact support if you were charged.</p>
        <a href='../donor/dashboard.php' style='display: inline-block; padding: 10px 20px; background: #6c757d; color: white; text-decoration: none; border-radius: 5px;'>
            🏠 Back to Dashboard
        </a>
    </div>
    ";
}
?>