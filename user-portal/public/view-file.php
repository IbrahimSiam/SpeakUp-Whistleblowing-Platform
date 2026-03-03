<?php
require_once __DIR__ . '/../config/config.php';

$token = $_SESSION['access_token'] ?? null;
$fileId = $_GET['id'] ?? null;

if (!$token) {
    http_response_code(401);
    die('Unauthorized');
}

if (!$fileId) {
    http_response_code(400);
    die('File ID is required');
}

// Get file from file service
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, FILE_SERVICE_URL . '/api/files/' . $fileId . '/download');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $token
]);
curl_setopt($ch, CURLOPT_HEADER, true);

$response = curl_exec($ch);
$headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$header = substr($response, 0, $headerSize);
$body = substr($response, $headerSize);
curl_close($ch);

if ($httpCode !== 200) {
    http_response_code($httpCode);
    echo 'File view failed';
    exit;
}

// Extract headers
$headers = [];
foreach (explode("\r\n", $header) as $line) {
    if (strpos($line, ':') !== false) {
        list($key, $value) = explode(':', $line, 2);
        $headers[trim($key)] = trim($value);
    }
}

// Forward Content-Type
if (isset($headers['Content-Type'])) {
    header('Content-Type: ' . $headers['Content-Type']);
}

// Set Content-Disposition to inline for viewing in browser
if (isset($headers['Content-Disposition'])) {
    // Replace 'attachment' with 'inline' to display in browser
    $disposition = str_replace('attachment', 'inline', $headers['Content-Disposition']);
    header('Content-Disposition: ' . $disposition);
}

if (isset($headers['Content-Length'])) {
    header('Content-Length: ' . $headers['Content-Length']);
}

echo $body;
