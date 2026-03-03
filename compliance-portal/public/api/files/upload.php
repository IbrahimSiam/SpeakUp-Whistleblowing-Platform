<?php
// Start output buffering to catch any errors
ob_start();

error_reporting(E_ALL);
ini_set('display_errors', 0);  // Don't display errors, we'll return JSON

try {
    require_once __DIR__ . '/../../../config/config.php';
    require_once __DIR__ . '/../../../includes/auth-check.php';
} catch (Exception $e) {
    ob_end_clean();
    header('Content-Type: application/json');
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => ['message' => 'Init error: ' . $e->getMessage()]]);
    exit;
}

// Clear any output from includes
ob_end_clean();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => ['message' => 'Method not allowed']]);
    exit;
}

$token = $_SESSION['access_token'];

// Check if file was uploaded
if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => ['message' => 'No file uploaded or upload error']]);
    exit;
}

// Prepare multipart form data
$file = $_FILES['file'];
$reportId = $_POST['report_id'] ?? null;
$reportNumber = $_POST['report_number'] ?? null;
$fileType = $_POST['file_type'] ?? 'evidence';
$description = $_POST['description'] ?? '';

if (!$reportId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => ['message' => 'Report ID is required']]);
    exit;
}

// Create CURLFile for multipart upload
$cfile = new CURLFile($file['tmp_name'], $file['type'], $file['name']);

$postData = [
    'file' => $cfile,
    'report_id' => $reportId,
    'report_number' => $reportNumber,
    'file_type' => $fileType,
    'description' => $description
];

// Send to file service
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, FILE_SERVICE_URL . '/api/files/upload');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $token
]);

$response = curl_exec($ch);
$curlError = curl_error($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// Log for debugging
error_log("File upload to service - HTTP Code: $httpCode");
error_log("Response: " . $response);
if ($curlError) {
    error_log("CURL Error: " . $curlError);
}

if ($curlError) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => ['message' => 'Connection error: ' . $curlError]]);
    exit;
}

http_response_code($httpCode);
echo $response;
