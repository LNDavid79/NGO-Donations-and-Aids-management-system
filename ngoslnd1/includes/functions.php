<?php
declare(strict_types=1);

require 'config.php';

/**
 * Sanitizes input data for HTML output
 */
function sanitize_input($data) {
    return trim($data ?? '');
}

// ENHANCE these functions in includes/functions.php:

function getUnreadNotificationCount($userId, $userRole = null) {
    global $pdo;
    
    if ($userRole === 'admin') {
        // Admin sees all notifications meant for admin role + their personal notifications
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count 
            FROM notifications 
            WHERE (recipient_id = ? OR recipient_role = 'admin' OR recipient_role = 'all') 
            AND is_read = FALSE
        ");
        $stmt->execute([$userId]);
    } else {
        // Regular users see only their notifications
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count 
            FROM notifications 
            WHERE recipient_id = ? AND is_read = FALSE
        ");
        $stmt->execute([$userId]);
    }
    
    return $stmt->fetch()['count'];
}

function getUserNotifications($userId, $userRole = null, $limit = 50) {
    global $pdo;
    
    $limit = (int)$limit;
    
    if ($userRole === 'admin') {
        // Admin sees admin notifications + personal notifications
        $stmt = $pdo->prepare("
            SELECT n.*, u.name as sender_name 
            FROM notifications n 
            LEFT JOIN users u ON u.id = n.sender_id 
            WHERE n.recipient_id = ? OR n.recipient_role = 'admin' OR n.recipient_role = 'all'
            ORDER BY n.created_at DESC 
            LIMIT ?
        ");
        $stmt->bindValue(1, $userId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    } else {
        // Regular users see only their notifications
        $stmt = $pdo->prepare("
            SELECT n.*, u.name as sender_name 
            FROM notifications n 
            LEFT JOIN users u ON u.id = n.sender_id 
            WHERE n.recipient_id = ?
            ORDER BY n.created_at DESC 
            LIMIT ?
        ");
        $stmt->bindValue(1, $userId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
    }
    
    $stmt->execute();
    return $stmt->fetchAll();
}

function markNotificationAsRead($notificationId, $userId, $userRole = null) {
    global $pdo;
    
    if ($userRole === 'admin') {
        // Admin can mark any admin notification or their personal ones as read
        $stmt = $pdo->prepare("
            UPDATE notifications 
            SET is_read = TRUE 
            WHERE id = ? 
            AND (recipient_id = ? OR recipient_role = 'admin' OR recipient_role = 'all')
        ");
        return $stmt->execute([$notificationId, $userId]);
    } else {
        // Regular users can only mark their own notifications
        $stmt = $pdo->prepare("
            UPDATE notifications 
            SET is_read = TRUE 
            WHERE id = ? AND recipient_id = ?
        ");
        return $stmt->execute([$notificationId, $userId]);
    }
}

function markAllNotificationsAsRead($userId, $userRole = null) {
    global $pdo;
    
    if ($userRole === 'admin') {
        // Admin marks all admin notifications + personal ones as read
        $stmt = $pdo->prepare("
            UPDATE notifications 
            SET is_read = TRUE 
            WHERE (recipient_id = ? OR recipient_role = 'admin' OR recipient_role = 'all') 
            AND is_read = FALSE
        ");
        return $stmt->execute([$userId]);
    } else {
        // Regular users mark only their notifications as read
        $stmt = $pdo->prepare("
            UPDATE notifications 
            SET is_read = TRUE 
            WHERE recipient_id = ? AND is_read = FALSE
        ");
        return $stmt->execute([$userId]);
    }
}
/**
 * Escapes output for HTML display
 */
function escape_html($data) {
    return htmlspecialchars($data ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Sends verification email using PHP's mail() function
 */
function send_verification_email($email, $name, $token) {
    $subject = 'Verify Your Toumai NGO Account';
    $verificationUrl = SITE_URL . 'verify.php?token=' . urlencode($token);
    
    $message = sprintf(
        "<h2>Welcome to Toumai NGO, %s!</h2>
        <p>Please verify your email by clicking the link below:</p>
        <p><a href='%s'>Verify Email</a></p>
        <p>The link will expire in 24 hours.</p>",
        escape_html($name),
        $verificationUrl
    );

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

    return mail($email, $subject, $message, $headerString);
}

/**
 * Gets all donations for a specific donor
 */
function getDonorDonations($donorId) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT d.*, c.name as campaign_name 
        FROM donations d 
        LEFT JOIN campaigns c ON d.campaign_id = c.id 
        WHERE d.donor_id = ? 
        ORDER BY d.created_at DESC
    ");
    $stmt->execute([$donorId]);
    return $stmt->fetchAll();
}

/**
 * Gets all badges for a specific donor
 */

/**
 * Gets all active campaigns
 */
function getActiveCampaigns() {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT * FROM campaigns 
        WHERE end_date > NOW() 
        ORDER BY start_date DESC
    ");
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Calculates total donated amount by a donor
 */
function getTotalDonated($donorId) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT SUM(amount) AS total 
        FROM donations 
        WHERE donor_id = ?
    ");
    $stmt->execute([$donorId]);
    $result = $stmt->fetch();
    return $result['total'] ?? 0;
}

/**
 * Gets all messages for a specific donor from messages table
 */
function getDonorMessages($donorId) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT m.*, 
               u.name as sender_name,
               CASE 
                   WHEN m.recipient_id IS NULL THEN 'NGO Administrators'
                   ELSE u.name 
               END as recipient_name
        FROM messages m
        LEFT JOIN users u ON m.sender_id = u.id
        WHERE m.sender_id = ? OR m.recipient_id = ?
        ORDER BY m.created_at DESC
    ");
    $stmt->execute([$donorId, $donorId]);
    return $stmt->fetchAll();
}

/**
 * Calculates estimated lives impacted based on donation amount
 */
function calculateLivesImpacted($amount) {
    $amount = (float) $amount;
    return floor($amount / 50); // $50 helps one person for a week
}

/**
 * Gets badge color based on badge type
 */
function getBadgeColor($badgeType) {
    $colors = [
        'gold' => 'warning',
        'silver' => 'secondary',
        'bronze' => 'danger',
        'regular' => 'primary'
    ];
    return $colors[strtolower($badgeType)] ?? 'info';
}

/**
 * Gets badge icon based on badge type
 */
function getBadgeIcon($badgeType) {
    $icons = [
        'gold' => 'award',
        'silver' => 'award-fill',
        'bronze' => 'trophy',
        'regular' => 'star-fill'
    ];
    return $icons[strtolower($badgeType)] ?? 'check-circle';
}

function countUnreadMessages($donorId) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE (sender_id = ? OR recipient_id = ?) AND is_read = FALSE");
        $stmt->execute([$donorId, $donorId]);
        return $stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log("Message count error: " . $e->getMessage());
        return 0;
    }
}

function getCampaignName($campaignId) {
    global $pdo;
    
    if (empty($campaignId)) {
        return null;
    }

    try {
        $stmt = $pdo->prepare("SELECT name FROM campaigns WHERE id = ?");
        $stmt->execute([$campaignId]);
        return $stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log("Campaign name error: " . $e->getMessage());
        return null;
    }
}

function getDonorSubscriptions($donorId) {
	global $pdo;
	$stmt = $pdo->prepare("SELECT * FROM donor_subscriptions WHERE donor_id = ? ORDER BY created_at DESC");
	$stmt->execute([$donorId]);
	return $stmt->fetchAll();
}

function isSubscribedToNewsletter($donorId) {
	global $pdo;
	$stmt = $pdo->prepare("SELECT COUNT(*) FROM donor_subscriptions WHERE donor_id = ? AND type = 'newsletter'");
	$stmt->execute([$donorId]);
	return (bool)$stmt->fetchColumn();
}

function subscribeToNewsletter($donorId) {
	global $pdo;
	$stmt = $pdo->prepare("INSERT IGNORE INTO donor_subscriptions (donor_id, type) VALUES (?, 'newsletter')");
	return $stmt->execute([$donorId]);
}

function unsubscribeFromNewsletter($donorId) {
	global $pdo;
	$stmt = $pdo->prepare("DELETE FROM donor_subscriptions WHERE donor_id = ? AND type = 'newsletter'");
	return $stmt->execute([$donorId]);
}

function subscribeToCampaign($donorId, $campaignId) {
	global $pdo;
	$stmt = $pdo->prepare("INSERT IGNORE INTO donor_subscriptions (donor_id, type, campaign_id) VALUES (?, 'campaign', ?)");
	return $stmt->execute([$donorId, $campaignId]);
}

function unsubscribeFromCampaign($donorId, $campaignId) {
	global $pdo;
	$stmt = $pdo->prepare("DELETE FROM donor_subscriptions WHERE donor_id = ? AND type = 'campaign' AND campaign_id = ?");
	return $stmt->execute([$donorId, $campaignId]);
}

function getDonationLogistics($donationId) {
	global $pdo;
	$stmt = $pdo->prepare("SELECT * FROM donation_logistics WHERE donation_id = ? ORDER BY created_at DESC LIMIT 1");
	$stmt->execute([$donationId]);
	return $stmt->fetch();
}

function saveDonationFeedback($donationId, $donorId, $rating, $comments) {
	global $pdo;
	$stmt = $pdo->prepare("INSERT INTO donation_feedback (donation_id, donor_id, rating, comments) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE rating = VALUES(rating), comments = VALUES(comments)");
	return $stmt->execute([$donationId, $donorId, $rating, $comments]);
}

function getDonationFeedback($donationId, $donorId) {
	global $pdo;
	$stmt = $pdo->prepare("SELECT * FROM donation_feedback WHERE donation_id = ? AND donor_id = ?");
	$stmt->execute([$donationId, $donorId]);
	return $stmt->fetch();
}

function getImpactEntriesForDonor($donorId) {
	global $pdo;
	$stmt = $pdo->prepare("
		SELECT d.id as donation_id, d.type, d.amount, d.quantity, d.status, d.created_at,
		       c.name AS campaign_name, dt.distribution_date, dt.evidence_images, dt.notes
		FROM donations d
		LEFT JOIN campaigns c ON d.campaign_id = c.id
		LEFT JOIN donation_tracking dt ON dt.donation_id = d.id
		WHERE d.donor_id = ?
		ORDER BY d.created_at DESC
	");
	$stmt->execute([$donorId]);
	return $stmt->fetchAll();
}

function computeNextRunAt(string $interval, string $fromDateTime): string {
	$dt = new DateTime($fromDateTime);
	switch (strtolower($interval)) {
		case 'monthly':
			$dt->modify('+1 month');
			break;
		case 'quarterly':
			$dt->modify('+3 months');
			break;
		case 'yearly':
			$dt->modify('+1 year');
			break;
		default:
			$dt->modify('+1 month');
	}
	return $dt->format('Y-m-d H:i:s');
}

function createRecurringSeries(array $payload): int {
	global $pdo;
	$stmt = $pdo->prepare("INSERT INTO recurring_series (donor_id, donation_type, amount, quantity, description, campaign_id, is_anonymous, recurrence_interval, next_run_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
	$stmt->execute([
		$payload['donor_id'],
		$payload['donation_type'],
		$payload['amount'] ?? 0,
		$payload['quantity'] ?? 0,
		$payload['description'] ?? null,
		$payload['campaign_id'] ?? null,
		$payload['is_anonymous'] ?? 0,
		$payload['recurrence_interval'],
		$payload['next_run_at']
	]);
	return (int)$pdo->lastInsertId();
}

function getActiveRecurringSeriesDue(string $now): array {
	global $pdo;
	$stmt = $pdo->prepare("SELECT * FROM recurring_series WHERE active = 1 AND next_run_at <= ? ORDER BY next_run_at ASC");
	$stmt->execute([$now]);
	return $stmt->fetchAll();
}

function markRecurringSeriesNextRun(int $seriesId, string $nextRunAt): bool {
	global $pdo;
	$stmt = $pdo->prepare("UPDATE recurring_series SET next_run_at = ?, updated_at = NOW() WHERE id = ?");
	return $stmt->execute([$nextRunAt, $seriesId]);
}

function deactivateRecurringSeries(int $seriesId): bool {
	global $pdo;
	$stmt = $pdo->prepare("UPDATE recurring_series SET active = 0, updated_at = NOW() WHERE id = ?");
	return $stmt->execute([$seriesId]);
}

function getBeneficiaries() {
	global $pdo;
	return $pdo->query("SELECT u.id, u.name, u.email, bp.household_size, bp.id_number FROM users u LEFT JOIN beneficiary_profiles bp ON bp.user_id = u.id WHERE u.role = 'beneficiary' ORDER by u.created_at DESC")->fetchAll();
}

function saveBeneficiaryProfile(int $userId, array $data): bool {
	global $pdo;
	$stmt = $pdo->prepare("INSERT INTO beneficiary_profiles (user_id, household_size, id_number, photo_path, address, gps_lat, gps_lng, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE household_size=VALUES(household_size), id_number=VALUES(id_number), photo_path=VALUES(photo_path), address=VALUES(address), gps_lat=VALUES(gps_lat), gps_lng=VALUES(gps_lng), notes=VALUES(notes)");
	return $stmt->execute([$userId, $data['household_size'] ?? 1, $data['id_number'] ?? null, $data['photo_path'] ?? null, $data['address'] ?? null, $data['gps_lat'] ?? null, $data['gps_lng'] ?? null, $data['notes'] ?? null]);
}

function createFieldIssue(int $officerId, string $type, string $description, ?string $location, ?array $evidence): bool {
	global $pdo;
	$stmt = $pdo->prepare("INSERT INTO field_issues (field_officer_id, issue_type, description, location, evidence) VALUES (?, ?, ?, ?, ?)");
	return $stmt->execute([$officerId, $type, $description, $location, $evidence ? json_encode($evidence) : null]);
}

function getMyTasks(int $officerId): array {
	global $pdo;
	$stmt = $pdo->prepare("SELECT * FROM field_tasks WHERE assigned_to = ? ORDER BY created_at DESC");
	$stmt->execute([$officerId]);
	return $stmt->fetchAll();
}

function addTaskUpdate(int $taskId, int $officerId, string $note, ?int $progressPercent, ?array $images): bool {
	global $pdo;
	$stmt = $pdo->prepare("INSERT INTO field_task_updates (task_id, updater_id, note, progress_percent, evidence_images) VALUES (?, ?, ?, ?, ?)");
	return $stmt->execute([$taskId, $officerId, $note, $progressPercent, $images ? json_encode($images) : null]);
}

function recordDistribution(int $donationId, int $fieldOfficerId, ?int $beneficiaryId, ?string $date, ?string $notes, ?array $images): bool {
	global $pdo;
	$stmt = $pdo->prepare("INSERT INTO donation_tracking (donation_id, field_officer_id, beneficiary_id, distribution_date, notes, evidence_images) VALUES (?, ?, ?, ?, ?, ?)");
	return $stmt->execute([$donationId, $fieldOfficerId, $beneficiaryId, $date, $notes, $images ? json_encode($images) : null]);
}

// Notification functions
function sendNotification($title, $message, $type = 'info', $senderId = null, $recipientId = null, $recipientRole = null) {
	global $pdo;
	
	if ($recipientId) {
		// Send to specific user
		$stmt = $pdo->prepare("INSERT INTO notifications (title, message, type, sender_id, recipient_id) VALUES (?, ?, ?, ?, ?)");
		return $stmt->execute([$title, $message, $type, $senderId, $recipientId]);
	} elseif ($recipientRole) {
		// Send to all users with specific role
		$stmt = $pdo->prepare("INSERT INTO notifications (title, message, type, sender_id, recipient_role) VALUES (?, ?, ?, ?, ?)");
		return $stmt->execute([$title, $message, $type, $senderId, $recipientRole]);
	}
	return false;
}


function getUserNotificationPreferences($userId) {
	global $pdo;
	$stmt = $pdo->prepare("SELECT * FROM notification_preferences WHERE user_id = ?");
	$stmt->execute([$userId]);
	$prefs = $stmt->fetch();
	
	if (!$prefs) {
		// Create default preferences
		$stmt = $pdo->prepare("INSERT INTO notification_preferences (user_id) VALUES (?)");
		$stmt->execute([$userId]);
		return [
			'email_notifications' => true,
			'in_app_notifications' => true,
			'sms_notifications' => false,
			'notification_types' => json_encode(['info', 'warning', 'success', 'error', 'urgent'])
		];
	}
	
	return $prefs;
}

function updateNotificationPreferences($userId, $preferences) {
	global $pdo;
	$stmt = $pdo->prepare("
		INSERT INTO notification_preferences (user_id, email_notifications, in_app_notifications, sms_notifications, notification_types) 
		VALUES (?, ?, ?, ?, ?) 
		ON DUPLICATE KEY UPDATE 
		email_notifications = VALUES(email_notifications),
		in_app_notifications = VALUES(in_app_notifications),
		sms_notifications = VALUES(sms_notifications),
		notification_types = VALUES(notification_types)
	");
	return $stmt->execute([
		$userId,
		$preferences['email_notifications'] ?? true,
		$preferences['in_app_notifications'] ?? true,
		$preferences['sms_notifications'] ?? false,
		json_encode($preferences['notification_types'] ?? ['info', 'warning', 'success', 'error', 'urgent'])
	]);
}

// Beneficiary functions
function submitAidApplication($beneficiaryId, $aidType, $description, $urgencyLevel = 'medium') {
	global $pdo;
	$stmt = $pdo->prepare("INSERT INTO beneficiary_applications (beneficiary_id, aid_type, description, urgency_level) VALUES (?, ?, ?, ?)");
	return $stmt->execute([$beneficiaryId, $aidType, $description, $urgencyLevel]);
}

function getBeneficiaryApplications($beneficiaryId) {
	global $pdo;
	$stmt = $pdo->prepare("SELECT * FROM beneficiary_applications WHERE beneficiary_id = ? ORDER BY application_date DESC");
	$stmt->execute([$beneficiaryId]);
	return $stmt->fetchAll();
}

function getAidEligibilityRequirements($aidType = null) {
	global $pdo;
	$sql = "SELECT * FROM aid_eligibility";
	$params = [];
	if ($aidType) {
		$sql .= " WHERE aid_type = ?";
		$params[] = $aidType;
	}
	$sql .= " ORDER BY is_mandatory DESC, requirement_title";
	$stmt = $pdo->prepare($sql);
	$stmt->execute($params);
	return $stmt->fetchAll();
}

function confirmAidReceipt($applicationId, $beneficiaryId, $receiptMethod, $receivedItems, $quantity = 1, $notes = '') {
	global $pdo;
	$stmt = $pdo->prepare("INSERT INTO aid_receipts (application_id, beneficiary_id, receipt_method, received_items, quantity_received, confirmation_notes, is_confirmed) VALUES (?, ?, ?, ?, ?, ?, TRUE)");
	return $stmt->execute([$applicationId, $beneficiaryId, $receiptMethod, $receivedItems, $quantity, $notes]);
}

function submitBeneficiaryFeedback($beneficiaryId, $feedbackType, $subject, $message, $rating = null, $applicationId = null) {
	global $pdo;
	$stmt = $pdo->prepare("INSERT INTO beneficiary_feedback (beneficiary_id, application_id, feedback_type, subject, message, rating) VALUES (?, ?, ?, ?, ?, ?)");
	return $stmt->execute([$beneficiaryId, $applicationId, $feedbackType, $subject, $message, $rating]);
}

function getBeneficiaryFeedback($beneficiaryId) {
	global $pdo;
	$stmt = $pdo->prepare("SELECT * FROM beneficiary_feedback WHERE beneficiary_id = ? ORDER BY created_at DESC");
	$stmt->execute([$beneficiaryId]);
	return $stmt->fetchAll();
}

function getSupportContacts() {
	global $pdo;
	$stmt = $pdo->query("SELECT * FROM support_contacts WHERE is_active = TRUE ORDER BY priority_order, contact_type");
	return $stmt->fetchAll();
}

function getActiveSurveys() {
	global $pdo;
	$stmt = $pdo->query("SELECT * FROM beneficiary_surveys WHERE is_active = TRUE ORDER BY created_at DESC");
	return $stmt->fetchAll();
}

// and remove the simpler version at line 579-583

// Function removed to fix duplicate declaration error

function submitSurveyResponse($surveyId, $beneficiaryId, $questionId, $responseText, $responseValue = null) {
	global $pdo;
	$stmt = $pdo->prepare("INSERT INTO survey_responses (survey_id, beneficiary_id, question_id, response_text, response_value) VALUES (?, ?, ?, ?, ?)");
	return $stmt->execute([$surveyId, $beneficiaryId, $questionId, $responseText, $responseValue]);
}

function hasCompletedSurvey($surveyId, $beneficiaryId) {
	global $pdo;
	$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM survey_responses WHERE survey_id = ? AND beneficiary_id = ?");
	$stmt->execute([$surveyId, $beneficiaryId]);
	return $stmt->fetch()['count'] > 0;
}



/**
 * Get beneficiary surveys
 */
function getBeneficiarySurveys($beneficiaryId) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT s.*, p.name as program_name,
        (SELECT COUNT(*) > 0 FROM survey_responses WHERE survey_id = s.id AND beneficiary_id = ?) as status
        FROM surveys s
        LEFT JOIN programs p ON s.program_id = p.id
        WHERE s.is_active = TRUE 
        AND (s.target_group = 'all' OR s.id IN (
            SELECT survey_id FROM survey_beneficiaries WHERE beneficiary_id = ?
        ))
        ORDER BY s.deadline DESC
    ");
    $stmt->execute([$beneficiaryId, $beneficiaryId]);
    
    $surveys = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($surveys as &$survey) {
        $survey['status'] = $survey['status'] ? 'completed' : 'pending';
    }
    
    return $surveys;
}

/**
 * Get survey details
 */
function getSurveyDetails($surveyId, $beneficiaryId) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT s.*, p.name as program_name,
        (SELECT COUNT(*) > 0 FROM survey_responses WHERE survey_id = s.id AND beneficiary_id = ?) as status
        FROM surveys s
        LEFT JOIN programs p ON s.program_id = p.id
        WHERE s.id = ? AND s.is_active = TRUE
        AND (s.target_group = 'all' OR s.id IN (
            SELECT survey_id FROM survey_beneficiaries WHERE beneficiary_id = ?
        ))
    ");
    $stmt->execute([$beneficiaryId, $surveyId, $beneficiaryId]);
    
    $survey = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($survey) {
        $survey['status'] = $survey['status'] ? 'completed' : 'pending';
    }
    
    return $survey;
}

/**
 * Get survey questions
 */
function getSurveyQuestions($surveyId) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT * FROM survey_questions
        WHERE survey_id = ?
        ORDER BY question_order
    ");
    $stmt->execute([$surveyId]);
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Submit survey responses
 */
function submitSurveyResponses($surveyId, $beneficiaryId, $responses) {
    global $pdo;
    
    try {
        $pdo->beginTransaction();
        
        foreach ($responses as $questionId => $answer) {
            $stmt = $pdo->prepare("
                INSERT INTO survey_responses (survey_id, question_id, beneficiary_id, response, submitted_at)
                VALUES (?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$surveyId, $questionId, $beneficiaryId, $answer]);
        }
        
        // Log the survey completion
        $stmt = $pdo->prepare("
            INSERT INTO audit_logs (user_id, action, details, ip_address)
            VALUES (?, 'survey_completed', ?, ?)
        ");
        $details = "Completed survey ID: " . $surveyId;
        $stmt->execute([$beneficiaryId, $details, $_SERVER['REMOTE_ADDR']]);
        
        $pdo->commit();
        return true;
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log($e->getMessage());
        return false;
    }
}

/**
 * Get NGO programs
 */
function getNGOPrograms() {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT * FROM programs
        ORDER BY category, name
    ");
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Get aid eligibility requirements
 */
// function getAidEligibilityRequirements() {
//     global $pdo;
    
//     $stmt = $pdo->prepare("
//         SELECT * FROM aid_types
//         ORDER BY name
//     ");
//     $stmt->execute();
    
//     return $stmt->fetchAll(PDO::FETCH_ASSOC);
// }

/**
 * Get beneficiary details
 */
function getBeneficiaryDetails($beneficiaryId) {
    global $pdo;
    
    
}

// Volunteer helper functions (safe wrappers — won't redeclare if already present)
if (!function_exists('getVolunteerTaskCount')) {
    function getVolunteerTaskCount(int $volunteerId): int
    {
        global $pdo;
        if ($volunteerId <= 0 || !($pdo instanceof PDO)) {
            return 0;
        }

        try {
            // tasks table should have assigned_to volunteer id and status
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE assigned_to = :vid AND status != 'completed'");
            $stmt->execute([':vid' => $volunteerId]);
            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log('getVolunteerTaskCount error: ' . $e->getMessage());
            return 0;
        }
    }
}

if (!function_exists('getVolunteerUnreadMessagesCount')) {
    function getVolunteerUnreadMessagesCount(int $volunteerId): int
    {
        global $pdo;
        if ($volunteerId <= 0 || !($pdo instanceof PDO)) {
            return 0;
        }
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE recipient_id = :vid AND is_read = 0");
            $stmt->execute([':vid' => $volunteerId]);
            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log('getVolunteerUnreadMessagesCount error: ' . $e->getMessage());
            return 0;
        }
    }
}

if (!function_exists('getPendingConfirmationsCount')) {
    function getPendingConfirmationsCount(int $volunteerId): int
    {
        global $pdo;
        if ($volunteerId <= 0 || !($pdo instanceof PDO)) {
            return 0;
        }
        try {
            // deliveries table: volunteer_id, confirmed (0/1)
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM deliveries WHERE volunteer_id = :vid AND confirmed = 0");
            $stmt->execute([':vid' => $volunteerId]);
            return (int) $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log('getPendingConfirmationsCount error: ' . $e->getMessage());
            return 0;
        }
    }
}

if (!function_exists('getVolunteerHours')) {
    function getVolunteerHours(int $volunteerId): float
    {
        global $pdo;
        if ($volunteerId <= 0 || !($pdo instanceof PDO)) {
            return 0.0;
        }
        try {
            // participation table: volunteer_id, hours
            $stmt = $pdo->prepare("SELECT COALESCE(SUM(hours),0) FROM participation WHERE volunteer_id = :vid");
            $stmt->execute([':vid' => $volunteerId]);
            return (float) $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log('getVolunteerHours error: ' . $e->getMessage());
            return 0.0;
        }
    }
}

if (!function_exists('getVolunteerParticipationHistory')) {
    function getVolunteerParticipationHistory(int $volunteerId, int $limit = 50): array
    {
        global $pdo;
        if ($volunteerId <= 0 || !($pdo instanceof PDO)) {
            return [];
        }
        $limit = max(1, min(500, $limit));
        try {
            $stmt = $pdo->prepare("SELECT * FROM participation WHERE volunteer_id = :vid ORDER BY date DESC LIMIT :lim");
            $stmt->bindValue(':vid', $volunteerId, PDO::PARAM_INT);
            $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log('getVolunteerParticipationHistory error: ' . $e->getMessage());
            return [];
        }
    }
}

/*
 * Volunteer-specific helpers (do not redeclare if present)
 */
if (!function_exists('getVolunteerAssignments')) {
    function getVolunteerAssignments(int $volunteerId, int $limit = 100): array
    {
        global $pdo;
        if ($volunteerId <= 0 || !($pdo instanceof PDO)) {
            return [];
        }
        $limit = max(1, min(1000, (int)$limit));
        try {
            $stmt = $pdo->prepare("SELECT * FROM volunteer_assignments WHERE volunteer_id = :vid ORDER BY assignment_date DESC, start_time DESC LIMIT :lim");
            $stmt->bindValue(':vid', $volunteerId, PDO::PARAM_INT);
            $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('getVolunteerAssignments error: ' . $e->getMessage());
            return [];
        }
    }
}
//Assignment details with assigned by and volunteer names

function confirmAssignmentDelivery(int $assignmentId, int $volunteerId, string $notes = '', array $evidenceImages = [], float $hoursWorked = 0.0): bool
{
    global $pdo;
    if ($assignmentId <= 0 || $volunteerId <= 0 || !($pdo instanceof PDO)) {
        return false;
    }

    try {
        $pdo->beginTransaction();

        // Insert into delivery_confirmation table
        $stmt = $pdo->prepare("INSERT INTO delivery_confirmation (assignment_id, volunteer_id, notes, evidence_images, hours_worked, confirmed_at)
                               VALUES (?, ?, ?, ?, ?, NOW())");
        $evidenceJson = $evidenceImages ? json_encode($evidenceImages) : null;
        $stmt->execute([$assignmentId, $volunteerId, $notes, $evidenceJson, $hoursWorked]);

        // Update assignment status
        $stmt = $pdo->prepare("UPDATE volunteer_assignments 
                               SET status = 'completed', 
                                   hours_worked = COALESCE(hours_worked,0) + ? 
                               WHERE id = ? AND volunteer_id = ?");
        $stmt->execute([$hoursWorked, $assignmentId, $volunteerId]);

        $pdo->commit();
        return true;
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log('confirmAssignmentDelivery error: ' . $e->getMessage());
        return false;
    }
}

//get assignment details with assigned by and volunteer names

if (!function_exists('getAssignmentDetails')) {
    function getAssignmentDetails(int $assignmentId): ?array
    {
        global $pdo;
        if ($assignmentId <= 0 || !($pdo instanceof PDO)) {
            return null;
        }
        try {
            $stmt = $pdo->prepare("
                SELECT va.*, 
                       u.name AS volunteer_name,
                       a.name AS assigned_by_name
                FROM volunteer_assignments va
                LEFT JOIN users u ON va.volunteer_id = u.id
                LEFT JOIN users a ON va.assigned_by = a.id
                WHERE va.id = ?
                LIMIT 1
            ");
            $stmt->execute([$assignmentId]);
            $assignment = $stmt->fetch(PDO::FETCH_ASSOC);
            return $assignment ?: null;
        } catch (PDOException $e) {
            error_log('getAssignmentDetails error: ' . $e->getMessage());
            return null;
        }
    }
}


/**
 * Send donation status email
 */
/**
 * Send donation status email
 */
function send_donation_status_email($email, $name, $donationId, $status, $amount, $type, $campaignName = null) {
    $subject = 'Donation ' . ucfirst($status) . ' - Toumai NGO';
    
    // Ensure amount is properly formatted
    $formattedAmount = '';
    if ($type === 'money') {
        $amount = floatval($amount); // Convert to float first
        $formattedAmount = '$' . number_format($amount, 2);
    } else {
        $formattedAmount = intval($amount) . ' items';
    }
    
    $message = "
    <h2>Hello " . htmlspecialchars($name) . ",</h2>
    <p>Your donation has been <strong>" . ucfirst($status) . "</strong>.</p>
    
    <div style='background: #f8f9fa; padding: 15px; border-radius: 5px; margin: 15px 0;'>
        <strong>Donation Details:</strong><br>
        ID: #" . $donationId . "<br>
        Type: " . ucfirst($type) . "<br>
        " . ($type === 'money' ? "Amount: " . $formattedAmount : "Items: " . $formattedAmount) . "<br>
        " . ($campaignName ? "Campaign: " . htmlspecialchars($campaignName) . "<br>" : "") . "
        Status: " . ucfirst($status) . "
    </div>";
    
    if ($status === 'approved') {
        $message .= "
        <p>You can now download your official receipt from your donor dashboard.</p>
        <p><a href='" . SITE_URL . "donor/generate-receipt.php?id=" . $donationId . "' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Download Receipt</a></p>";
    }
    
    $message .= "
    <p>Thank you for your support!</p>
    <p><strong>Toumai NGO Team</strong></p>";

    $headers = [
        'From' => SENDER_NAME . ' <' . SENDER_EMAIL . '>',
        'Reply-To' => SENDER_EMAIL,
        'Content-Type' => 'text/html; charset=UTF-8',
    ];

    $headerString = implode("\r\n", array_map(
        function ($k, $v) { return "$k: $v"; },
        array_keys($headers),
        $headers
    ));

    return mail($email, $subject, $message, $headerString);
}

if (!function_exists('confirmAssignmentDelivery')) {
    /**
     * Confirm delivery/assignment completion with optional evidence images.
     * Stores a record in deliveries (or deliveries table) and updates assignment status/hours.
     */
    function confirmAssignmentDelivery(int $assignmentId, int $volunteerId, string $notes = '', array $evidenceImages = [], float $hoursWorked = 0.0): bool
    {
        global $pdo;
        if ($assignmentId <= 0 || $volunteerId <= 0 || !($pdo instanceof PDO)) {
            return false;
        }

        try {
            $pdo->beginTransaction();

            // Insert into deliveries (create if not existing) - adjust table name/columns if your schema differs
            $stmt = $pdo->prepare("INSERT INTO deliveries (assignment_id, volunteer_id, confirmed, notes, evidence_images, created_at) VALUES (?, ?, 1, ?, ?, NOW())");
            $evidenceJson = $evidenceImages ? json_encode($evidenceImages) : null;
            $stmt->execute([$assignmentId, $volunteerId, $notes, $evidenceJson]);

            // update assignment status and hours_worked if provided
            if ($hoursWorked > 0) {
                $stmt = $pdo->prepare("UPDATE volunteer_assignments SET status = 'completed', hours_worked = COALESCE(hours_worked,0) + ? WHERE id = ? AND volunteer_id = ?");
                $stmt->execute([$hoursWorked, $assignmentId, $volunteerId]);
            } else {
                $stmt = $pdo->prepare("UPDATE volunteer_assignments SET status = 'completed' WHERE id = ? AND volunteer_id = ?");
                $stmt->execute([$assignmentId, $volunteerId]);
            }

            $pdo->commit();
            return true;
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log('confirmAssignmentDelivery error: ' . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('submitFieldReport')) {
    function submitFieldReport(int $volunteerId, ?int $assignmentId, string $title, string $report, array $evidenceImages = []): bool
    {
        global $pdo;
        if ($volunteerId <= 0 || trim($title) === '') {
            return false;
        }
        try {
            $stmt = $pdo->prepare("INSERT INTO field_reports (volunteer_id, assignment_id, title, report, evidence_images, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
            $imagesJson = $evidenceImages ? json_encode($evidenceImages) : null;
            return $stmt->execute([$volunteerId, $assignmentId, $title, $report, $imagesJson]);
        } catch (PDOException $e) {
            error_log('submitFieldReport error: ' . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('getAwarenessCampaignsForVolunteer')) {
    function getAwarenessCampaignsForVolunteer(int $volunteerId): array
    {
        global $pdo;
        if ($volunteerId <= 0 || !($pdo instanceof PDO)) {
            return [];
        }
        try {
            $stmt = $pdo->prepare("
                SELECT c.* FROM campaigns c
                WHERE c.is_active = 1
                  AND (c.target_audience = 'volunteers' OR c.id IN (SELECT campaign_id FROM volunteer_campaigns WHERE volunteer_id = ?))
                ORDER BY c.start_date DESC
            ");
            $stmt->execute([$volunteerId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('getAwarenessCampaignsForVolunteer error: ' . $e->getMessage());
            return [];
        }
    }
}

if (!function_exists('sendMessage')) {
    function sendMessage(int $fromId, ?int $toId, string $subject, string $body): bool
    {
        global $pdo;
        if ($fromId <= 0 || trim($body) === '') {
            return false;
        }
        try {
            $stmt = $pdo->prepare("INSERT INTO messages (sender_id, recipient_id, subject, body, is_read, created_at) VALUES (?, ?, ?, ?, 0, NOW())");
            return $stmt->execute([$fromId, $toId, $subject, $body]);
        } catch (PDOException $e) {
            error_log('sendMessage error: ' . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('createSupportRequest')) {
    function createSupportRequest(int $volunteerId, ?int $assignmentId, string $subject, string $message): bool
    {
        global $pdo;
        if ($volunteerId <= 0 || trim($subject) === '') {
            return false;
        }
        try {
            $stmt = $pdo->prepare("INSERT INTO support_requests (volunteer_id, assignment_id, subject, message, status, created_at) VALUES (?, ?, ?, ?, 'open', NOW())");
            return $stmt->execute([$volunteerId, $assignmentId, $subject, $message]);
        } catch (PDOException $e) {
            error_log('createSupportRequest error: ' . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('getVolunteerMessages')) {
    function getVolunteerMessages(int $volunteerId, int $limit = 100): array
    {
        global $pdo;
        if ($volunteerId <= 0 || !($pdo instanceof PDO)) {
            return [];
        }
        $limit = max(1, min(1000, $limit));
        try {
            $stmt = $pdo->prepare("
                SELECT m.*, u.name AS sender_name
                FROM messages m
                LEFT JOIN users u ON u.id = m.sender_id
                WHERE m.recipient_id = ? OR m.sender_id = ?
                ORDER BY m.created_at DESC
                LIMIT :lim
            ");
            $stmt->bindValue(1, $volunteerId, PDO::PARAM_INT);
            $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('getVolunteerMessages error: ' . $e->getMessage());
            return [];
        }

    }
}