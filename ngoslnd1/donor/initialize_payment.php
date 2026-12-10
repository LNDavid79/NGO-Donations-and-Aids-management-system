<?php
require_once '../includes/config.php';

header('Content-Type: application/json');

$email = $_POST['email'] ?? '';
$amount = floatval($_POST['amount'] ?? 0);
$channel = $_POST['channel'] ?? 'card';

if (!$email || $amount <= 0) {
    echo json_encode(['status' => false, 'message' => 'Invalid input']);
    exit;
}

// Convert GHS to pesewas
$amountPesewas = intval($amount * 100);

$postData = [
    'email' => $email,
    'amount' => $amountPesewas,
    'currency' => PAYSTACK_CURRENCY,
    'channels' => [$channel],
    'callback_url' => PAYSTACK_CALLBACK_URL,
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'https://api.paystack.co/transaction/initialize');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . PAYSTACK_SECRET_KEY,
    'Content-Type: application/json'
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);
curl_close($ch);

echo $response;
