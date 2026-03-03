<?php
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../includes/auth-check.php';
require_once __DIR__ . '/../../../includes/api.php';

// Enable CORS
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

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

define('USER_MANAGEMENT_SERVICE_URL', 'http://user-management-service:3007');

// Get the request path
$requestUri = $_SERVER['REQUEST_URI'];
$path = str_replace('/api/roles', '', parse_url($requestUri, PHP_URL_PATH));

// Get the full URL for the user management service
$url = USER_MANAGEMENT_SERVICE_URL . '/roles' . $path;
if (!empty($_SERVER['QUERY_STRING'])) {
    $url .= '?' . $_SERVER['QUERY_STRING'];
}

// Make the API request
$response = apiRequest($url, 'GET', null, $token);

// Return the response
if ($response) {
    http_response_code($response['http_code'] ?? 200);
    unset($response['http_code']);
    echo json_encode($response);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to connect to user management service']);
}
?>