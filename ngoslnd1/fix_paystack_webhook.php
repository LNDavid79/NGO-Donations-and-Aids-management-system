<?php
// Updated Paystack webhook handler - Replace admin/paystack_webhook.php content

require_once '../includes/config.php';

// Get Paystack signature from header
$paystackSignature = $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '';

// Get input data
$input = file_get_contents("php://input");
$payload = json_decode($input, true);

// Log webhook for debugging
error_log("Paystack Webhook: " . $input);

// Verify webhook signature (implement proper signature verification in production)
if ($payload && isset($payload['event']) && $payload['event'] === 'charge.success') {
    $data = $payload['data'];
    
    try {
        // Check if this donation already exists
        $stmt = $pdo->prepare("SELECT id FROM donations WHERE paystack_reference = ?");
        $stmt->execute([$data['reference']]);
        $existing = $stmt->fetch();
        
        if (!$existing) {
            // Find or create donor
            $userStmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $userStmt->execute([$data['customer']['email']]);
            $donor = $userStmt->fetch();
            
            if (!$donor) {
                // Create new donor
                $insertUserStmt = $pdo->prepare("INSERT INTO users (name, email, role, created_at, email_verified) VALUES (?, ?, 'donor', NOW(), 1)");
                $insertUserStmt->execute([
                    $data['customer']['first_name'] . ' ' . ($data['customer']['last_name'] ?? ''), 
                    $data['customer']['email']
                ]);
                $donorId = $pdo->lastInsertId();
            } else {
                $donorId = $donor['id'];
            }
            
            // Insert donation record with all required fields
            $insertStmt = $pdo->prepare("
                INSERT INTO donations 
                (donor_id, type, amount, paystack_reference, paystack_data, status, is_monetary, payment_gateway, currency, created_at) 
                VALUES (?, 'money', ?, ?, ?, 'approved', 1, 'paystack', ?, NOW())
            ");
            
            $insertStmt->execute([
                $donorId,
                $data['amount'] / 100, // Convert from kobo/pesewas to main currency
                $data['reference'],
                json_encode($data),
                $data['currency'] ?? 'GHS'
            ]);
            
            $donationId = $pdo->lastInsertId();
            
            // Generate receipt number
            $receiptNumber = 'TMAI-' . date('Ymd') . '-' . str_pad($donationId, 6, '0', STR_PAD_LEFT);
            $receiptStmt = $pdo->prepare("UPDATE donations SET receipt_number = ? WHERE id = ?");
            $receiptStmt->execute([$receiptNumber, $donationId]);
            
            http_response_code(200);
            echo "Webhook processed successfully";
            
        } else {
            http_response_code(200);
            echo "Donation already processed";
        }
        
    } catch (Exception $e) {
        error_log("Paystack webhook error: " . $e->getMessage());
        http_response_code(400);
        echo "Error: " . $e->getMessage();
    }
} else {
    http_response_code(400);
    echo "Invalid webhook data";
}
?>