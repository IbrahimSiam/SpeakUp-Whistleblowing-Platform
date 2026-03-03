<?php
require_once __DIR__ . '/../config/config.php';
header('Content-Type: application/json');
echo json_encode([
    'session_id' => session_id(),
    'has_token' => isset($_SESSION['access_token']),
    'has_user' => isset($_SESSION['user']),
    'token_length' => isset($_SESSION['access_token']) ? strlen($_SESSION['access_token']) : 0
]);
