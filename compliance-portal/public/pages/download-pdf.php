<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth-check.php';

// Simply redirect to export-pdf with download mode
$reportId = $_GET['id'] ?? null;

if (!$reportId) {
    die('Report ID is required');
}

// Redirect to export page with download mode (auto-triggers print dialog)
header('Location: /pages/export-pdf.php?id=' . urlencode($reportId) . '&download=1');
exit;
