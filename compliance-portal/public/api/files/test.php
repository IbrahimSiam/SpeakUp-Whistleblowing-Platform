<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Test 1: Config loading...\n";
require_once __DIR__ . '/../../../config/config.php';
echo "Config loaded OK\n";

echo "Test 2: Session check...\n";
echo "Session ID: " . session_id() . "\n";
echo "Access token exists: " . (isset($_SESSION['access_token']) ? 'YES' : 'NO') . "\n";
echo "User exists: " . (isset($_SESSION['user']) ? 'YES' : 'NO') . "\n";

echo "Test 3: FILE_SERVICE_URL...\n";
echo "FILE_SERVICE_URL: " . FILE_SERVICE_URL . "\n";

echo "Test 4: POST data...\n";
echo "FILES: " . json_encode($_FILES) . "\n";
echo "POST: " . json_encode($_POST) . "\n";

echo "\nAll tests passed!";
