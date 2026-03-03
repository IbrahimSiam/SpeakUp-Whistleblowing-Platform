<?php
// Start session first
session_start();

// Basic auth check
if (!isset($_SESSION['access_token']) || !isset($_SESSION['user'])) {
    header('Location: /index.php');
    exit;
}

// Get report ID
$reportId = $_POST['id'] ?? $_GET['id'] ?? null;
if (!$reportId) {
    die('Report ID is required');
}

// Simple HTML output for testing
?>
<!DOCTYPE html>
<html>
<head>
    <title>Export PDF - Report <?php echo htmlspecialchars($reportId); ?></title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        h1 { color: #A12B2A; }
    </style>
</head>
<body>
    <h1>Export PDF Test</h1>
    <p>Report ID: <?php echo htmlspecialchars($reportId); ?></p>
    <p>User: <?php echo htmlspecialchars($_SESSION['user']['email'] ?? 'Unknown'); ?></p>

    <button onclick="window.print()">Print / Save as PDF</button>

    <script>
        // Auto-print after 1 second
        setTimeout(function() {
            window.print();
        }, 1000);
    </script>
</body>
</html>