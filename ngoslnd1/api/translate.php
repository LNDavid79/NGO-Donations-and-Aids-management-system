<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ai_config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); echo json_encode(['error' => 'Method not allowed']); exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$text = trim((string)($input['text'] ?? ''));
$target = trim((string)($input['target'] ?? 'en'));
$source = trim((string)($input['source'] ?? ''));

if ($text === '') { http_response_code(400); echo json_encode(['error' => 'Missing text']); exit; }

// Try LibreTranslate first (no key needed), fallback to Google Translate if configured
if (!empty(LIBRETRANSLATE_URL)) {
    $post = ['q' => $text, 'source' => $source ?: 'auto', 'target' => $target, 'format' => 'text'];
    $ch = curl_init(LIBRETRANSLATE_URL);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $res = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    if ($res !== false) {
        $json = json_decode($res, true);
        if (isset($json['translatedText'])) {
            echo json_encode(['translated' => $json['translatedText']]); exit;
        }
    }
    // if libre failed, continue to Google/OpenAI fallback
}

// Google Translate via REST (if API key present)
if (!empty(GOOGLE_API_KEY)) {
    $url = 'https://translation.googleapis.com/language/translate/v2?key=' . urlencode(GOOGLE_API_KEY);
    $payload = ['q' => $text, 'target' => $target];
    if ($source) $payload['source'] = $source;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $res = curl_exec($ch);
    curl_close($ch);
    $j = json_decode($res, true) ?: [];
    if (isset($j['data']['translations'][0]['translatedText'])) {
        echo json_encode(['translated' => $j['data']['translations'][0]['translatedText']]); exit;
    }
}

// Final fallback: return original text
echo json_encode(['translated' => $text, 'warning' => 'Translation service unavailable']); exit;