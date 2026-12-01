<?php
header('Content-Type: application/json');

require_once __DIR__ . '/config.php';

// Only logged-in users can use this endpoint.
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Please log in first.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed.']);
    exit;
}

if (empty($gemini_api_key)) {
    http_response_code(500);
    echo json_encode(['error' => 'Gemini API key is not configured.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$text = is_string($input['text'] ?? null) ? trim($input['text']) : '';

if ($text === '' || strlen($text) > 1000) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid food description.']);
    exit;
}

$systemInstruction = "Pro nutritionist. Return ONLY valid JSON. Rules: 1. Units: eggs='unit', liquids='ml', solids='g'. Default qty: 1.0. Properties: food_name, quantity, unit, calories, protein_g, carbs_g, fats_g, fiber_g, sugar_g, sodium_mg, potassium_mg.";

// Discover a Flash model supported by this key, rather than guessing a model ID.
$headers = ['Content-Type: application/json', 'x-goog-api-key: ' . $gemini_api_key];
function geminiFail($status, $details) {
    http_response_code(502);
    echo json_encode(['error'=>'AI service unavailable', 'http_status'=>$status, 'details'=>$details]);
    exit;
}
if (!function_exists('curl_init')) geminiFail(0, 'PHP cURL extension is disabled.');
$list = curl_init('https://generativelanguage.googleapis.com/v1beta/models?pageSize=100');
curl_setopt_array($list, [CURLOPT_HTTPHEADER=>$headers, CURLOPT_RETURNTRANSFER=>true, CURLOPT_TIMEOUT=>15]);
$modelsRaw = curl_exec($list);
$listStatus = curl_getinfo($list, CURLINFO_HTTP_CODE);
$listErr = curl_errno($list);
curl_close($list);
if ($modelsRaw === false || $listStatus !== 200) geminiFail($listStatus, 'Model discovery failed; cURL code: ' . $listErr);
$models = json_decode($modelsRaw, true)['models'] ?? [];
$eligible = [];
foreach ($models as $model) {
    $name = $model['name'] ?? '';
    if (preg_match('~^models/gemini-[0-9.]+-flash$~', $name) && in_array('generateContent', $model['supportedGenerationMethods'] ?? [], true)) $eligible[] = $name;
}
rsort($eligible, SORT_NATURAL);
if (!$eligible) geminiFail(0, 'No stable Gemini Flash model found for this key.');
$url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent';

$payload = [
    'contents' => [
        ['parts' => [['text' => $text]]]
    ],
    'systemInstruction' => [
        'parts' => [['text' => 'Estimate nutrition. Return JSON with food_name, quantity, unit, calories, protein_g, carbs_g, fats_g, fiber_g, sugar_g, sodium_mg, potassium_mg.']]
    ],
    'generationConfig' => [
        'responseMimeType' => 'application/json'
    ]
];

foreach (array_slice($eligible, 0, 3) as $model) {
    $url = 'https://generativelanguage.googleapis.com/v1beta/'
        . $model . ':generateContent';

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20
    ]);

    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_errno($ch);
    curl_close($ch);

    if ($response !== false && $status === 200) {
        break;
    }
}

if ($response === false || $status !== 200) {
    geminiFail($status, 'All attempted models failed. cURL: ' . $curlError);
}

$result = json_decode($match[0], true);

if (!is_array($result)) {
    http_response_code(502);
    echo json_encode(['error' => 'Could not read Gemini response.']);
    exit;
}

echo json_encode($result);