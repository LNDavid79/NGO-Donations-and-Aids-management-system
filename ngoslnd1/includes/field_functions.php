<?php
// Field Agent specific functions
function getFieldAgentTasks($agent_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM field_tasks WHERE assigned_to = ? ORDER BY due_date");
    $stmt->execute([$agent_id]);
    return $stmt->fetchAll();
}

function getAssignedDistributions($agent_id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT d.*, dt.distribution_date, dt.status as distribution_status 
        FROM donations d 
        JOIN donation_tracking dt ON d.id = dt.donation_id 
        WHERE dt.field_officer_id = ? AND d.status = 'approved'
    ");
    $stmt->execute([$agent_id]);
    return $stmt->fetchAll();
}

function updateDistributionStatus($donation_id, $status, $evidence_images = null, $notes = null) {
    global $pdo;
    $stmt = $pdo->prepare("
        UPDATE donation_tracking 
        SET status = ?, evidence_images = ?, notes = ?, distribution_date = NOW() 
        WHERE donation_id = ?
    ");
    return $stmt->execute([$status, $evidence_images, $notes, $donation_id]);
}

function recordBeneficiaryConfirmation($donation_id, $beneficiary_id, $confirmation_data) {
    global $pdo;
    $stmt = $pdo->prepare("
        INSERT INTO aid_receipts (application_id, beneficiary_id, receipt_method, received_items, quantity_received, confirmation_notes, is_confirmed) 
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    return $stmt->execute([
        $confirmation_data['application_id'],
        $beneficiary_id,
        $confirmation_data['receipt_method'],
        $confirmation_data['received_items'],
        $confirmation_data['quantity_received'],
        $confirmation_data['confirmation_notes'],
        1
    ]);
}

function requestAdditionalSupplies($agent_id, $supply_data) {
    global $pdo;
    $stmt = $pdo->prepare("
        INSERT INTO field_issues (field_officer_id, issue_type, description, status, location) 
        VALUES (?, 'shortage', ?, 'open', ?)
    ");
    return $stmt->execute([$agent_id, $supply_data['description'], $supply_data['location']]);
}

function getAgentMessages($agent_id) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT m.*, u.name as sender_name 
        FROM messages m 
        JOIN users u ON m.sender_id = u.id 
        WHERE m.recipient_id = ? OR m.recipient_type = 'all'
        ORDER BY m.created_at DESC
    ");
    $stmt->execute([$agent_id]);
    return $stmt->fetchAll();
}


?>