<?php
require_once __DIR__ . '/../../../config/config.php';
session_start();
require_once __DIR__ . '/../../../includes/api.php';

// Enable CORS
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit();
}

$token = $_SESSION['access_token'] ?? null;
$userId = $_SESSION['user']['id'] ?? null;

// Check for Authorization header
$headers = getallheaders();
if (isset($headers['Authorization'])) {
    $token = str_replace('Bearer ', '', $headers['Authorization']);
}

if (!$token || !$userId) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

// Get request body
$raw = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!isset($data['current_password']) || !isset($data['new_password'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Current password and new password are required']);
    exit();
}

// Verify current password and change password via auth service
$authUrl = AUTH_SERVICE_URL . '/api/auth/change-password';
$response = apiRequest($authUrl, 'POST', [
    'user_id' => $userId,
    'current_password' => $data['current_password'],
    'new_password' => $data['new_password']
], $token);

// Return the response
if ($response !== null) {
    http_response_code($response['http_code'] ?? 200);
    unset($response['http_code']);
    echo json_encode($response);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to change password']);
}
?>