<?php
require_once __DIR__ . '/../../../config/config.php';
session_start();
require_once __DIR__ . '/../../../includes/api.php';

// Enable CORS
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];
$token = $_SESSION['access_token'] ?? null;

// Check for Authorization header
$headers = getallheaders();
if (isset($headers['Authorization'])) {
    $token = str_replace('Bearer ', '', $headers['Authorization']);
}

if (!$token) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

define('SETTINGS_SERVICE_URL', 'http://settings-service:3008');

// Get the request path
$requestUri = $_SERVER['REQUEST_URI'];
$parsedPath = parse_url($requestUri, PHP_URL_PATH);
$path = preg_replace('#^/api/settings(/index\.php)?#', '', $parsedPath);

// Get the full URL for the settings service
$url = SETTINGS_SERVICE_URL . '/api/settings' . $path;
if (!empty($_SERVER['QUERY_STRING'])) {
    $url .= '?' . $_SERVER['QUERY_STRING'];
}

// Get request body for POST/PUT/PATCH
$data = null;
if (in_array($method, ['POST', 'PUT', 'PATCH'])) {
    $raw = file_get_contents('php://input');
    if (!empty($raw)) {
        $data = json_decode($raw, true);
    }
}

// Make the API request
$response = apiRequest($url, $method, $data, $token);

// Return the response
if ($response !== null) {
    http_response_code($response['http_code'] ?? 200);
    unset($response['http_code']);
    echo json_encode($response);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to connect to settings service']);
}
?>