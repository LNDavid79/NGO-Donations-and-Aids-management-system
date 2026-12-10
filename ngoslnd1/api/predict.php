<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/config.php';
if (!isset($pdo)) { http_response_code(500); echo json_encode(['error'=>'DB missing']); exit; }

$months = max(3, (int)($_GET['months'] ?? 6));
try {
    // Aggregate donations per month (last 24 months)
    $stmt = $pdo->prepare("
        SELECT DATE_FORMAT(created_at, '%Y-%m') as ym, SUM(amount) as total
        FROM donations
        WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 24 MONTH)
        GROUP BY ym
        ORDER BY ym ASC
    ");
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $series = [];
    foreach ($rows as $r) $series[$r['ym']] = (float)$r['total'];

    // Simple linear growth rate based on last 6 months average
    $vals = array_values(array_slice($series, -6));
    $avgRecent = $vals ? array_sum($vals)/count($vals) : 0;
    $avgPrior = array_values(array_slice($series, -12, 6));
    $avgPrior = $avgPrior ? array_sum($avgPrior)/count($avgPrior) : $avgRecent;
    $growth = $avgPrior > 0 ? (($avgRecent - $avgPrior) / max(1,$avgPrior)) : 0.05;
    $forecast = [];
    $last = end($series) ?: 0;
    for ($i=1;$i<=$months;$i++) {
        $next = $last * (1 + $growth);
        $forecast[] = round($next,2);
        $last = $next;
    }
    echo json_encode(['series' => $series, 'growth_estimate' => $growth, 'forecast' => $forecast]);
} catch (Exception $e) {
    http_response_code(500); echo json_encode(['error'=>$e->getMessage()]);
}