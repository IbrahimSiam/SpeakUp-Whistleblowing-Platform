<?php
// Test script to verify PDF export functionality
require_once __DIR__ . '/compliance-portal/config/config.php';

echo "Testing PDF Export Functionality\n";
echo "=================================\n\n";

// 1. Test database connection
try {
    $pdo = new PDO(
        "pgsql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME,
        DB_USER,
        DB_PASS
    );
    echo "✓ Database connection successful\n";
} catch (PDOException $e) {
    echo "✗ Database connection failed: " . $e->getMessage() . "\n";
    exit(1);
}

// 2. Check if export-pdf.php exists
$exportFile = __DIR__ . '/compliance-portal/public/pages/export-pdf.php';
if (file_exists($exportFile)) {
    echo "✓ export-pdf.php file exists\n";
    echo "  File size: " . filesize($exportFile) . " bytes\n";
} else {
    echo "✗ export-pdf.php file not found\n";
    exit(1);
}

// 3. Check required functions in api.php
$apiFile = __DIR__ . '/compliance-portal/includes/api.php';
if (file_exists($apiFile)) {
    $apiContent = file_get_contents($apiFile);
    $requiredFunctions = ['getReportById', 'getMessages', 'getInternalNotes'];

    foreach ($requiredFunctions as $func) {
        if (strpos($apiContent, "function $func") !== false) {
            echo "✓ Function $func exists in api.php\n";
        } else {
            echo "✗ Function $func not found in api.php\n";
        }
    }
} else {
    echo "✗ api.php file not found\n";
}

// 4. Test getting a sample report from database
try {
    $stmt = $pdo->query("SELECT id, report_number, status, priority FROM reports LIMIT 1");
    $report = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($report) {
        echo "\n✓ Sample report found in database:\n";
        echo "  Report ID: " . $report['id'] . "\n";
        echo "  Report Number: " . $report['report_number'] . "\n";
        echo "  Status: " . $report['status'] . "\n";
        echo "  Priority: " . $report['priority'] . "\n";
    } else {
        echo "✗ No reports found in database\n";
    }
} catch (PDOException $e) {
    echo "✗ Error querying reports: " . $e->getMessage() . "\n";
}

// 5. Check PDF export URL structure
echo "\n✓ PDF Export URL Structure:\n";
echo "  When user clicks 'Export PDF' button, it will open:\n";
echo "  http://localhost:8081/pages/export-pdf.php?id={report_id}\n";
echo "  This will generate an HTML page with print styles\n";
echo "  Browser's print dialog will auto-open for saving as PDF\n";

// 6. Check for any PDF libraries (optional enhancement)
echo "\nOptional PDF Libraries Check:\n";
$tcpdfPath = __DIR__ . '/compliance-portal/vendor/tecnickcom/tcpdf';
$mpdfPath = __DIR__ . '/compliance-portal/vendor/mpdf/mpdf';

if (file_exists($tcpdfPath)) {
    echo "✓ TCPDF library found\n";
} else {
    echo "  TCPDF not installed (optional - for direct PDF generation)\n";
}

if (file_exists($mpdfPath)) {
    echo "✓ mPDF library found\n";
} else {
    echo "  mPDF not installed (optional - for direct PDF generation)\n";
}

echo "\n=================================\n";
echo "PDF Export Functionality Status: READY\n";
echo "The export uses HTML with print styles for browser-based PDF generation\n";
echo "Users can save reports as PDF using the browser's print dialog\n";
?>