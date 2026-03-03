<?php
require_once __DIR__ . '/../../../config/config.php';
// Don't use auth-check.php as it redirects, handle auth manually
session_start();
require_once __DIR__ . '/../../../includes/api.php';

// Enable CORS and allow all methods including DELETE
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// For Apache servers that might block DELETE, check for method override
$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'POST' && isset($_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'])) {
    $method = strtoupper($_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE']);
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
$parsedPath = parse_url($requestUri, PHP_URL_PATH);

// Remove /api/users or /api/users/index.php from the path
// This handles both /api/users and /api/users/index.php
$path = preg_replace('#^/api/users(/index\.php)?#', '', $parsedPath);

// Get the full URL for the user management service
$url = USER_MANAGEMENT_SERVICE_URL . '/users' . $path;
if (!empty($_SERVER['QUERY_STRING'])) {
    $url .= '?' . $_SERVER['QUERY_STRING'];
}

// Get request body for POST/PUT/PATCH/DELETE
$data = null;
if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'])) {
    $raw = file_get_contents('php://input');
    if (!empty($raw)) {
        $data = json_decode($raw, true);
    }
}

// Debug logging for DELETE requests
if ($method === 'DELETE') {
    error_log("DELETE request to: " . $url);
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
    echo json_encode(['success' => false, 'error' => 'Failed to connect to user management service']);
}
?>