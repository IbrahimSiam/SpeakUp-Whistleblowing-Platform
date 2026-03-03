<?php
/**
 * API Proxy for Company Management
 * This handles AJAX requests from the frontend and forwards them to the settings service
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api.php';

header('Content-Type: application/json');

// Check authentication (return JSON error instead of redirect)
if (!isset($_SESSION['access_token']) || !isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => ['message' => 'Unauthorized - Please login']]);
    exit;
}

// Load permission helper functions
require_once __DIR__ . '/../../includes/auth-check.php';

// Require manage_companies permission
if (!isSuperAdmin() && !hasPermission('manage_companies')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => ['message' => 'Permission denied']]);
    exit;
}

$token = $_SESSION['access_token'];
$method = $_SERVER['REQUEST_METHOD'];

// Get company ID from URL path or query string
$requestUri = $_SERVER['REQUEST_URI'];
$companyId = null;

// Try to get from URL path first (e.g., /api/companies.php/123)
if (preg_match('/\/api\/companies\.php\/(\d+)/', $requestUri, $matches)) {
    $companyId = $matches[1];
}
// Also check query string (e.g., /api/companies.php?id=123)
if (!$companyId && isset($_GET['id'])) {
    $companyId = (int)$_GET['id'];
}

switch ($method) {
    case 'GET':
        // Get all companies or single company
        if ($companyId) {
            $result = apiRequest(SETTINGS_SERVICE_URL . '/api/companies/' . $companyId, 'GET', null, $token);
        } else {
            $result = getAllCompanies($token);
        }
        echo json_encode($result);
        break;

    case 'POST':
        // Create new company
        $data = json_decode(file_get_contents('php://input'), true);
        $result = apiRequest(SETTINGS_SERVICE_URL . '/api/companies', 'POST', $data, $token);
        echo json_encode($result);
        break;

    case 'PUT':
        // Update company
        if (!$companyId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => ['message' => 'Company ID required']]);
            exit;
        }
        $data = json_decode(file_get_contents('php://input'), true);
        $result = apiRequest(SETTINGS_SERVICE_URL . '/api/companies/' . $companyId, 'PUT', $data, $token);
        echo json_encode($result);
        break;

    case 'DELETE':
        // Deactivate company
        if (!$companyId) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => ['message' => 'Company ID required']]);
            exit;
        }
        $result = apiRequest(SETTINGS_SERVICE_URL . '/api/companies/' . $companyId, 'DELETE', null, $token);
        echo json_encode($result);
        break;

    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => ['message' => 'Method not allowed']]);
}
