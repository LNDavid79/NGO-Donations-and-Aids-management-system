<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ai_config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['error'=>'Method not allowed']); exit; }
$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$message = trim((string)($input['message'] ?? ''));
$role = trim((string)($input['role'] ?? 'user'));
if ($message === '') { http_response_code(400); echo json_encode(['error'=>'Message required']); exit; }

// If OpenAI key is present use Chat API
if (!empty(OPENAI_API_KEY)) {
    $url = 'https://api.openai.com/v1/chat/completions';
    $payload = [
        'model' => 'gpt-4o-mini', // choose available model
        'messages' => [
            ['role' => 'system', 'content' => 'You are Toumai NGO assistant. Answer clearly and concisely.'],
            ['role' => 'user', 'content' => $message]
        ],
        'max_tokens' => 400,
    ];
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . OPENAI_API_KEY,
        'Content-Type: application/json'
    ]);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $res = curl_exec($ch); curl_close($ch);
    $j = json_decode($res, true) ?: [];
    $reply = $j['choices'][0]['message']['content'] ?? ($j['choices'][0]['text'] ?? '');
    echo json_encode(['reply' => trim((string)$reply)]); exit;
}

// Basic rule-based fallback (small FAQ)
$faq = [
    'how to donate' => 'To donate, go to the Donations page, choose a campaign, and follow the checkout steps. Contact admin if you need help.',
    'how to register' => 'Beneficiaries register via the Beneficiary registration form. Contact your local field agent if you need assistance.',
    'track contributions' => 'You can view your donations under My Account → Donations.'
];
$lower = strtolower($message);
foreach ($faq as $k => $v) {
    if (strpos($lower, $k) !== false) { echo json_encode(['reply' => $v]); exit; }
}
echo json_encode(['reply' => "Sorry, I don't understand. Ask 'How to donate?' or 'How to register?'"]); exit;