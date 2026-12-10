<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ai_config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['error'=>'Method not allowed']); exit; }
if (empty($_FILES['document'])) { http_response_code(400); echo json_encode(['error'=>'No file']); exit; }

$doc = $_FILES['document'];
if ($doc['error'] !== UPLOAD_ERR_OK) { http_response_code(400); echo json_encode(['error'=>'Upload error']); exit; }

$ext = pathinfo($doc['name'], PATHINFO_EXTENSION);
$dir = AI_UPLOAD_DIR . 'docs/';
if (!is_dir($dir)) mkdir($dir,0755,true);
$filename = uniqid('doc_') . '.' . $ext;
$path = $dir . $filename;
move_uploaded_file($doc['tmp_name'], $path);

// Try local Tesseract OCR if available and file is image
if (!empty(TESSERACT_CMD) && preg_match('/^(jpg|jpeg|png|tiff|bmp)$/i',$ext)) {
    $outTxt = $path . '.txt';
    $cmd = escapeshellarg(TESSERACT_CMD) . ' ' . escapeshellarg($path) . ' ' . escapeshellarg($path) . ' --oem 1 2>&1';
    @exec($cmd, $o, $rc);
    $txt = @file_get_contents($outTxt) ?: '';
    echo json_encode(['text' => $txt, 'method' => 'tesseract', 'file' => 'uploads/ai/docs/'.$filename]);
    exit;
}

// Fallback: if Google Vision available, use OCR
if (!empty(GOOGLE_API_KEY)) {
    $content = base64_encode(file_get_contents($path));
    $req = ['requests'=>[['image'=>['content'=>$content],'features'=>[['type'=>'DOCUMENT_TEXT_DETECTION']]]]];
    $ch = curl_init('https://vision.googleapis.com/v1/images:annotate?key='.urlencode(GOOGLE_API_KEY));
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($req));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $res = curl_exec($ch); curl_close($ch);
    $j = json_decode($res, true) ?: [];
    $text = $j['responses'][0]['fullTextAnnotation']['text'] ?? '';
    echo json_encode(['text'=>$text, 'method'=>'vision', 'file'=>'uploads/ai/docs/'.$filename]);
    exit;
}

echo json_encode(['error'=>'No OCR available', 'file'=>'uploads/ai/docs/'.$filename]);