<?php
define('API_GATEWAY_URL', getenv('API_GATEWAY_URL') ?: 'http://api-gateway');
define('AUTH_SERVICE_URL', getenv('AUTH_SERVICE_URL') ?: 'http://auth-service:3001');
define('REPORT_SERVICE_URL', getenv('REPORT_SERVICE_URL') ?: 'http://report-service:3002');
define('FORM_BUILDER_SERVICE_URL', getenv('FORM_BUILDER_SERVICE_URL') ?: 'http://form-builder-service:3009');
define('MESSAGING_SERVICE_URL', getenv('MESSAGING_SERVICE_URL') ?: 'http://messaging-service:3003');
define('FILE_SERVICE_URL', getenv('FILE_SERVICE_URL') ?: 'http://file-service:3004');
define('ANALYTICS_SERVICE_URL', getenv('ANALYTICS_SERVICE_URL') ?: 'http://analytics-service:3006');
define('USER_MANAGEMENT_SERVICE_URL', getenv('USER_MANAGEMENT_SERVICE_URL') ?: 'http://user-management-service:3007');
define('SETTINGS_SERVICE_URL', getenv('SETTINGS_SERVICE_URL') ?: 'http://settings-service:3008');

define('PLATFORM_NAME', getenv('PLATFORM_NAME') ?: 'SpeakUp');
define('ORG_NAME', getenv('ORG_NAME') ?: 'Your Organization');

// Database configuration - reads from .env file
define('DB_HOST', $_ENV['DB_HOST'] ?? getenv('DB_HOST') ?: 'postgres');
define('DB_PORT', $_ENV['DB_PORT'] ?? getenv('DB_PORT') ?: '5432');
define('DB_NAME', $_ENV['DB_NAME'] ?? getenv('DB_NAME') ?: 'auth_db');
define('DB_USER', $_ENV['DB_USER'] ?? getenv('DB_USER') ?: 'postgres');
define('DB_PASSWORD', $_ENV['DB_PASSWORD'] ?? getenv('DB_PASSWORD') ?: 'SecurePassword123!ChangeThis');

ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_samesite', 'Lax'); // Changed from Strict to allow POST forms to new tabs

if (!session_id()) {
    session_start();
}

$appDebug = getenv('APP_DEBUG') === 'true';
if (!$appDebug) {
    error_reporting(0);
    ini_set('display_errors', 0);
}
