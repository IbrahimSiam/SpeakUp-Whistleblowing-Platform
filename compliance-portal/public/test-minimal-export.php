<?php
echo "Step 1: Starting<br>\n";
flush();

require_once '/var/www/html/config/config.php';
echo "Step 2: Config loaded<br>\n";
flush();

echo "Step 3: Session access_token exists: " . (isset($_SESSION['access_token']) ? 'YES' : 'NO') . "<br>\n";
echo "Step 4: POST id: " . ($_POST['id'] ?? 'NOT SET') . "<br>\n";
flush();

if (!isset($_SESSION['access_token'])) {
    die("Auth failed - redirecting would happen here");
}

require_once '/var/www/html/includes/api.php';
echo "Step 5: API loaded<br>\n";
flush();

$reportId = $_POST['id'] ?? '22';
echo "Step 6: Getting report $reportId<br>\n";
flush();

$token = $_SESSION['access_token'];
$result = getReportById($reportId, $token);
echo "Step 7: Report result: " . json_encode($result) . "<br>\n";
flush();

echo "Step 8: Done!<br>\n";
