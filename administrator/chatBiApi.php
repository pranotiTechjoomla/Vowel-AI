<?php

header('Content-Type: application/json');

$url = "https://conversationalbi.vowel.work/api/v1/ask";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["error" => "Only POST allowed"]);
    exit;
}

// Read JSON input
$input = file_get_contents("php://input");
$data = json_decode($input, true);

// Extract values
$question   = $data['question'] ?? '';
$threadId   = $data['threadId'] ?? '';
$language   = $data['language'] ?? '';
$sampleSize = $data['sampleSize'] ?? 500;

// Prepare payload for API
$payload = json_encode([
    'question'   => $question,
    'threadId'   => $threadId,
    'language'   => $language,
    'sampleSize' => $sampleSize
]);

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $payload,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Accept: application/json'
    ]
]);

$response = curl_exec($ch);

if ($response === false) {
    http_response_code(500);
    echo json_encode([
        "error" => curl_error($ch)
    ]);
    curl_close($ch);
    exit;
}

curl_close($ch);

echo $response;
