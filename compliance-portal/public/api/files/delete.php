<?php
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../includes/auth-check.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE' && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => ['message' => 'Method not allowed']]);
    exit;
}

$token = $_SESSION['access_token'];

// Get file ID from URL or POST
$fileId = $_GET['id'] ?? $_POST['id'] ?? null;

if (!$fileId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => ['message' => 'File ID is required']]);
    exit;
}

// Send delete request to file service
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, FILE_SERVICE_URL . '/api/files/' . $fileId);
curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $token,
    'Content-Type: application/json'
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

http_response_code($httpCode);
echo $response;
