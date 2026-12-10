<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ai_config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['error'=>'Method not allowed']); exit; }
$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$text = trim((string)($input['text'] ?? ''));
if ($text === '') { http_response_code(400); echo json_encode(['error'=>'Missing text']); exit; }

// Use OpenAI classification if available
if (!empty(OPENAI_API_KEY)) {
    $url = 'https://api.openai.com/v1/chat/completions';
    $prompt = "Classify the sentiment of the following text as Positive, Negative or Neutral and return only JSON {\"sentiment\":\"...\",\"score\":0-1}:\n\n\"\"\"\n{$text}\n\"\"\"\n";
    $payload = ['model'=>'gpt-4o-mini','messages'=>[['role'=>'user','content'=>$prompt]], 'max_tokens'=>60];
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . OPENAI_API_KEY, 'Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $res = curl_exec($ch); curl_close($ch);
    $j = json_decode($res, true) ?: [];
    $txt = $j['choices'][0]['message']['content'] ?? '';
    // attempt to decode JSON inside reply
    $decoded = json_decode($txt, true);
    if ($decoded) { echo json_encode($decoded); exit; }
    echo json_encode(['sentiment' => trim($txt)]); exit;
}

// Simple fallback: naive keyword approach
$positive = ['good','great','thanks','thank','fantastic','happy','love','appreciate'];
$negative = ['bad','poor','hate','angry','terrible','delay','problem','issue','complain'];
$score = 0;
$low = strtolower($text);
foreach ($positive as $w) if (strpos($low,$w)!==false) $score += 1;
foreach ($negative as $w) if (strpos($low,$w)!==false) $score -= 1;
$sent = $score > 0 ? 'Positive' : ($score < 0 ? 'Negative' : 'Neutral');
echo json_encode(['sentiment'=>$sent, 'score' => min(1, max(0, ($score+3)/6))]);