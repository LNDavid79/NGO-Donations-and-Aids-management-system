<?php
// paystack_webhook.php
require_once 'includes/config.php';

// Get Paystack signature from header
$paystackSignature = $_SERVER['HTTP_X_PAYSTACK_SIGNATURE'] ?? '';

// Get input data
$input = file_get_contents("php://input");
$payload = json_decode($input, true);

// Verify webhook signature (you should implement proper signature verification)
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
                $insertUserStmt = $pdo->prepare("INSERT INTO users (name, email, role, created_at) VALUES (?, ?, 'donor', NOW())");
                $insertUserStmt->execute([$data['customer']['name'] ?? 'Anonymous', $data['customer']['email']]);
                $donorId = $pdo->lastInsertId();
            } else {
                $donorId = $donor['id'];
            }
            
            // Insert donation record
            $insertStmt = $pdo->prepare("
                INSERT INTO donations 
                (donor_id, type, amount, paystack_reference, paystack_data, status, is_monetary, payment_gateway, created_at) 
                VALUES (?, 'money', ?, ?, ?, 'approved', 1, 'paystack', NOW())
            ");
            
            $insertStmt->execute([
                $donorId,
                $data['amount'] / 100, // Convert from kobo to main currency
                $data['reference'],
                json_encode($data)
            ]);
            
            http_response_code(200);
            echo "Webhook processed successfully";
        } else {
            http_response_code(200);
            echo "Donation already processed";
        }
        
    } catch (Exception $e) {
        error_log("Paystack webhook error: " . $e->getMessage());
        http_response_code(400);
    }
} else {
    http_response_code(400);
    echo "Invalid webhook data";
}
?>