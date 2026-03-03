<?php
require_once __DIR__ . '/../../../config/config.php';

// Check authentication without redirecting (API-friendly)
if (!isset($_SESSION['access_token']) || !isset($_SESSION['user'])) {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'error' => [
            'code' => 'UNAUTHORIZED',
            'message' => 'Session expired or not authenticated'
        ]
    ]);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$uri = $_SERVER['REQUEST_URI'];
$token = $_SESSION['access_token'];

// Debug logging
file_put_contents('/tmp/forms_api_debug.log', date('Y-m-d H:i:s') . " - Token length: " . strlen($token) . " | User: " . $_SESSION['user']['email'] . "\n", FILE_APPEND);

$path = parse_url($uri, PHP_URL_PATH);
$pathParts = explode('/', trim($path, '/'));

$formId = null;
$action = null;

if (count($pathParts) >= 3 && $pathParts[0] === 'api' && $pathParts[1] === 'forms') {
    if (isset($pathParts[2]) && is_numeric($pathParts[2])) {
        $formId = intval($pathParts[2]);
        if (isset($pathParts[3])) {
            $action = $pathParts[3];
        }
    }
}

$baseUrl = FORM_BUILDER_SERVICE_URL;
if ($formId && $action) {
    $targetUrl = "{$baseUrl}/api/forms/{$formId}/{$action}";
} elseif ($formId) {
    $targetUrl = "{$baseUrl}/api/forms/{$formId}";
} else {
    $queryString = $_SERVER['QUERY_STRING'] ?? '';
    $targetUrl = "{$baseUrl}/api/forms" . ($queryString ? "?{$queryString}" : '');
}

$requestBody = file_get_contents('php://input');

$ch = curl_init($targetUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $token,
    'Content-Type: application/json',
    'Accept: application/json'
]);

if ($requestBody) {
    curl_setopt($ch, CURLOPT_POSTFIELDS, $requestBody);
}

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

// Debug logging
file_put_contents('/tmp/forms_api_debug.log',
    date('Y-m-d H:i:s') . " - Response Code: $httpCode | Target: $targetUrl | Error: $curlError\n",
    FILE_APPEND
);

if ($curlError) {
    http_response_code(503);
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'error' => [
            'code' => 'SERVICE_UNAVAILABLE',
            'message' => 'Form Builder Service is not responding: ' . $curlError
        ]
    ]);
    exit;
}

http_response_code($httpCode);
header('Content-Type: application/json');
echo $response;
