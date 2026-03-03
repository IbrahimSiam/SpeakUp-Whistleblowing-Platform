<?php
// Ultra simple debug version
session_start();

header('Content-Type: application/json');

// Return diagnostic info
$response = [
    'success' => true,
    'debug' => [
        'session_exists' => isset($_SESSION['access_token']),
        'session_id' => session_id(),
        'has_file' => isset($_FILES['file']),
        'file_error' => $_FILES['file']['error'] ?? 'no file',
        'post_data' => $_POST,
        'method' => $_SERVER['REQUEST_METHOD'],
        'token_length' => isset($_SESSION['access_token']) ? strlen($_SESSION['access_token']) : 0
    ]
];

echo json_encode($response);
