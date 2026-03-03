<?php
// User Portal Configuration

// API Gateway URL
define('API_GATEWAY_URL', getenv('API_GATEWAY_URL') ?: 'http://api-gateway');

// Service URLs
define('AUTH_SERVICE_URL', getenv('AUTH_SERVICE_URL') ?: 'http://auth-service:3001');
define('REPORT_SERVICE_URL', getenv('REPORT_SERVICE_URL') ?: 'http://report-service:3002');
define('FORM_BUILDER_SERVICE_URL', getenv('FORM_BUILDER_SERVICE_URL') ?: 'http://form-builder-service:3009');
define('FILE_SERVICE_URL', getenv('FILE_SERVICE_URL') ?: 'http://file-service:3004');
define('MESSAGING_SERVICE_URL', getenv('MESSAGING_SERVICE_URL') ?: 'http://messaging-service:3003');
define('NOTIFICATION_SERVICE_URL', getenv('NOTIFICATION_SERVICE_URL') ?: 'http://notification-service:3005');
define('SETTINGS_SERVICE_URL', getenv('SETTINGS_SERVICE_URL') ?: 'http://settings-service:3008');

// Platform Settings
define('PLATFORM_NAME', getenv('PLATFORM_NAME') ?: 'SpeakUp');
define('ORG_NAME', getenv('ORG_NAME') ?: 'Your Organization');
define('DEFAULT_LANGUAGE', getenv('DEFAULT_LANGUAGE') ?: 'en');

// Session Configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_samesite', 'Strict');

if (!session_id()) {
    session_start();
}

// Error Reporting (disable in production)
$appDebug = getenv('APP_DEBUG') === 'true';
if ($appDebug) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}
