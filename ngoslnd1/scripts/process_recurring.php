<?php
// Run: php scripts/process_recurring.php  OR hit via web (protect with server config)
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

$now = date('Y-m-d H:i:s');
$dueSeries = getActiveRecurringSeriesDue($now);

$created = 0;
foreach ($dueSeries as $series) {
	try {
		$pdo->beginTransaction();
		// Create donation record
		$stmt = $pdo->prepare("INSERT INTO donations (donor_id, type, amount, quantity, description, image_paths, campaign_id, is_anonymous, is_recurring, recurrence_interval, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, ?, 'pending', NOW())");
		$stmt->execute([
			$series['donor_id'],
			$series['donation_type'],
			$series['amount'],
			$series['quantity'],
			$series['description'],
			null,
			$series['campaign_id'],
			$series['is_anonymous'],
			$series['recurrence_interval']
		]);
		$donationId = $pdo->lastInsertId();

		// Advance next run
		$nextRun = computeNextRunAt($series['recurrence_interval'], $series['next_run_at']);
		markRecurringSeriesNextRun((int)$series['id'], $nextRun);

		$pdo->commit();
		$created++;
	} catch (Exception $e) {
		$pdo->rollBack();
		error_log('Recurring process error for series ' . $series['id'] . ': ' . $e->getMessage());
	}
}

echo json_encode(['processed' => count($dueSeries), 'created' => $created, 'timestamp' => $now]); 