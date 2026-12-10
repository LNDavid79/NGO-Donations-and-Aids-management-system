<?php
/**
 * Generate and send donation receipt
 */
function generateAndSendDonationReceipt($pdo, $donationId) {
    try {
        // Get donation details
        $stmt = $pdo->prepare("
            SELECT 
                d.id,
                d.amount,
                d.currency,
                d.paystack_reference,
                d.created_at,
                u.email as donor_email,
                u.name as donor_name,
                d.receipt_number
            FROM donations d 
            JOIN users u ON d.donor_id = u.id 
            WHERE d.id = ?
        ");
        $stmt->execute([$donationId]);
        $donation = $stmt->fetch();
        
        if (!$donation) {
            error_log("Donation not found: " . $donationId);
            return false;
        }
        
        // Generate receipt number if not exists
        if (empty($donation['receipt_number'])) {
            $receiptNumber = 'RCPT-' . date('Ymd') . '-' . str_pad($donationId, 6, '0', STR_PAD_LEFT);
            
            $updateStmt = $pdo->prepare("
                UPDATE donations 
                SET receipt_number = ?, receipt_generated = 1, receipt_generated_at = NOW() 
                WHERE id = ?
            ");
            $updateStmt->execute([$receiptNumber, $donationId]);
        } else {
            $receiptNumber = $donation['receipt_number'];
        }
        
        // For now, just return true to simulate successful email
        // Remove this line when you want to actually send emails
        return true;
        
    } catch (PDOException $e) {
        error_log("Receipt generation error: " . $e->getMessage());
        return false;
    }
}
?>