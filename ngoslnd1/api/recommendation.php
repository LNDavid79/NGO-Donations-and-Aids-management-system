<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ai_config.php';

$donorId = (int)($_GET['donor_id'] ?? $_POST['donor_id'] ?? 0);
if ($donorId <= 0) { http_response_code(400); echo json_encode(['error'=>'donor_id required']); exit; }
if (!isset($pdo)) { http_response_code(500); echo json_encode(['error'=>'DB not available']); exit; }

// Simple preference analysis: aggregate by campaign_category (assumes donations table & campaign has category)
try {
    $stmt = $pdo->prepare("
        SELECT c.category, SUM(d.amount) AS total
        FROM donations d
        JOIN campaigns c ON c.id = d.campaign_id
        WHERE d.donor_id = :did
        GROUP BY c.category
        ORDER BY total DESC
        LIMIT 3
    ");
    $stmt->execute([':did' => $donorId]);
    $prefs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    // Recommend active campaigns matching top categories
    $categories = array_column($prefs, 'category');
    if (empty($categories)) {
        // fallback: recommend most active campaigns
        $stmt = $pdo->query("SELECT id,title,category FROM campaigns WHERE is_active = 1 ORDER BY start_date DESC LIMIT 5");
        $recs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $in = implode(',', array_fill(0, count($categories), '?'));
        $params = $categories;
        $sql = "SELECT id,title,category FROM campaigns WHERE is_active = 1 AND category IN ($in) ORDER BY start_date DESC LIMIT 5";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $recs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    echo json_encode(['preferences' => $prefs, 'recommendations' => $recs]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}