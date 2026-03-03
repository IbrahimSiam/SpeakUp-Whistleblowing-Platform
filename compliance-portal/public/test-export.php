<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

echo "Starting test...<br>";

try {
    require_once '/var/www/html/config/config.php';
    echo "Config loaded<br>";
    echo "SETTINGS_SERVICE_URL: " . SETTINGS_SERVICE_URL . "<br>";
    
    require_once '/var/www/html/includes/api.php';
    echo "API loaded<br>";
    
    echo "Testing getCompanyById...<br>";
    $result = getCompanyById(1);
    echo "Result: " . json_encode($result) . "<br>";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "<br>";
    echo "Trace: " . $e->getTraceAsString();
}
