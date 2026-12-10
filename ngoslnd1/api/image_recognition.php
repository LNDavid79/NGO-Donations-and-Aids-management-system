<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ai_config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['error'=>'Method not allowed']); exit; }
if (empty($_FILES['image'])) { http_response_code(400); echo json_encode(['error'=>'No image uploaded']); exit; }

$img = $_FILES['image'];
if ($img['error'] !== UPLOAD_ERR_OK) { http_response_code(400); echo json_encode(['error'=>'Upload error']); exit; }

$ext = pathinfo($img['name'], PATHINFO_EXTENSION);
$target = AI_UPLOAD_DIR . 'images/';
if (!is_dir($target)) mkdir($target, 0755, true);
$filename = uniqid('img_') . '.' . ($ext ?: 'jpg');
$path = $target . $filename;
move_uploaded_file($img['tmp_name'], $path);

// Compute quick duplicate hash
$hash = md5_file($path);

// If Google Vision is configured, send for labels / safety detection
$labels = [];
if (!empty(GOOGLE_API_KEY)) {
    $content = base64_encode(file_get_contents($path));
    $req = [
        'requests' => [
            [
                'image' => ['content' => $content],
                'features' => [
                    ['type' => 'LABEL_DETECTION', 'maxResults' => 6],
                    ['type' => 'SAFE_SEARCH_DETECTION', 'maxResults' => 1]
                ]
            ]
        ]
    ];
    $ch = curl_init('https://vision.googleapis.com/v1/images:annotate?key=' . urlencode(GOOGLE_API_KEY));
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($req));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $res = curl_exec($ch);
    curl_close($ch);
    $j = json_decode($res, true) ?: [];
    $labels = $j['responses'][0]['labelAnnotations'] ?? [];
    $safe = $j['responses'][0]['safeSearchAnnotation'] ?? null;
    echo json_encode(['file' => 'uploads/ai/images/' . $filename, 'hash' => $hash, 'labels' => $labels, 'safe' => $safe]);
    exit;
}

// Local fallback: return image info and hash
echo json_encode(['file' => 'uploads/ai/images/' . $filename, 'hash' => $hash, 'labels' => [], 'warning'=>'Vision API not configured']);