<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth-check.php';
require_once __DIR__ . '/../../includes/api.php';

// Helper function to format dates in UAE timezone
function formatDateUAE($dateString, $format = 'F j, Y \a\t g:i A') {
    $date = new DateTime($dateString);
    $date->setTimezone(new DateTimeZone('Asia/Dubai'));
    return $date->format($format);
}

$token = $_SESSION['access_token'];
$user = $_SESSION['user'];
$reportId = $_GET['id'] ?? $_POST['id'] ?? null;
$downloadMode = isset($_GET['download']) && $_GET['download'] == '1';
$printMode = isset($_GET['print']) && $_GET['print'] == '1';

if (!$reportId) {
    die('Report ID is required');
}

// Fetch report data
$reportResult = getReportById($reportId, $token);
$report = $reportResult['data']['report'] ?? $reportResult['data'] ?? null;

if (!$report) {
    die('Report not found');
}

// Get messages and notes with error handling
$messages = [];
try {
    $messagesResult = getMessages($reportId, $token);
    if ($messagesResult && isset($messagesResult['success']) && $messagesResult['success']) {
        $messages = $messagesResult['data']['messages'] ?? $messagesResult['data'] ?? [];
    }
} catch (Exception $e) {
    error_log("Failed to get messages: " . $e->getMessage());
}

$notes = [];
try {
    $notesResult = getInternalNotes($reportId, $token);
    if ($notesResult && isset($notesResult['success']) && $notesResult['success']) {
        $notes = $notesResult['data']['notes'] ?? $notesResult['data'] ?? [];
    }
} catch (Exception $e) {
    error_log("Failed to get notes: " . $e->getMessage());
}

// Get evidence files
$evidenceFiles = [];
try {
    $evidenceResult = getEvidenceFiles($reportId, $token);
    if ($evidenceResult && isset($evidenceResult['success']) && $evidenceResult['success']) {
        $evidenceFiles = $evidenceResult['data']['files'] ?? $evidenceResult['data'] ?? [];
    }
} catch (Exception $e) {
    error_log("Failed to get evidence: " . $e->getMessage());
}

// Get timeline
$timeline = [];
try {
    $timelineResult = getReportTimeline($reportId, $token);
    if ($timelineResult && isset($timelineResult['success']) && $timelineResult['success']) {
        $timeline = $timelineResult['data']['timeline'] ?? $timelineResult['data'] ?? [];
    }
} catch (Exception $e) {
    error_log("Failed to get timeline: " . $e->getMessage());
}

// Get company information if available
$company = null;
if (!empty($report['company_id'])) {
    try {
        $companyResult = getCompanyById($report['company_id']);
        if ($companyResult && isset($companyResult['success']) && $companyResult['success']) {
            $company = $companyResult['data']['company'] ?? $companyResult['data'] ?? null;
        }
    } catch (Exception $e) {
        error_log("Failed to get company: " . $e->getMessage());
    }
}

// Helper functions for file reference detection
function isFileReference($answer) {
    return is_string($answer) && strpos($answer, 'file_id:') === 0;
}

function isMultipleFileReferences($answer) {
    if (is_array($answer)) {
        if (empty($answer)) return false;
        return isset($answer[0]) && is_string($answer[0]) && strpos($answer[0], 'file_id:') === 0;
    }
    if (!is_string($answer) || empty($answer)) {
        return false;
    }
    $decoded = json_decode($answer, true);
    return json_last_error() === JSON_ERROR_NONE && is_array($decoded);
}

function getFileIdFromAnswer($answer) {
    return (int)str_replace('file_id:', '', $answer);
}

function getFileIdsFromAnswer($answer) {
    if (is_array($answer)) {
        $fileIds = [];
        foreach ($answer as $item) {
            if (is_string($item) && strpos($item, 'file_id:') === 0) {
                $fileIds[] = (int)str_replace('file_id:', '', $item);
            }
        }
        return $fileIds;
    }
    $decoded = json_decode($answer, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
        $fileIds = [];
        foreach ($decoded as $fileString) {
            if (is_string($fileString) && strpos($fileString, 'file_id:') === 0) {
                $fileIds[] = (int)str_replace('file_id:', '', $fileString);
            }
        }
        return $fileIds;
    }
    return [];
}

function getFileDetails($fileId, $token) {
    $apiUrl = FILE_SERVICE_URL . '/api/files/' . $fileId;
    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $token
    ]);
    $response = curl_exec($ch);
    curl_close($ch);

    $result = json_decode($response, true);
    return $result['data'] ?? null;
}

// Generate HTML for PDF
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>SpeakUp_Report_<?php echo htmlspecialchars($report['report_number']); ?>_<?php echo date('Ymd'); ?></title>
    <style>
        @page {
            size: A4;
            margin: 15mm;
        }

        body {
            font-family: Arial, "Helvetica Neue", Helvetica, sans-serif;
            line-height: 1.5;
            color: #2c3e50;
            margin: 0;
            padding: 0;
            font-size: 11pt;
        }

        .page-container {
            max-width: 210mm;
            margin: 0 auto;
            padding: 10mm;
        }

        /* Header */
        .pdf-header {
            text-align: center;
            border-bottom: 4px solid #A12B2A;
            padding-bottom: 15px;
            margin-bottom: 25px;
            position: relative;
        }

        .pdf-header h1 {
            color: #A12B2A;
            margin: 0 0 5px 0;
            font-size: 24pt;
            font-weight: bold;
        }

        .pdf-header .subtitle {
            color: #666;
            font-size: 12pt;
            margin: 5px 0;
        }

        .pdf-header .export-info {
            position: absolute;
            top: 0;
            right: 0;
            font-size: 8pt;
            color: #999;
            text-align: right;
        }

        /* Report Number Badge */
        .report-number-box {
            background: linear-gradient(135deg, #A12B2A 0%, #852325 100%);
            color: white;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .report-number-box .label {
            font-size: 9pt;
            opacity: 0.9;
            margin-bottom: 5px;
        }

        .report-number-box .number {
            font-size: 22pt;
            font-weight: bold;
            font-family: 'Courier New', monospace;
            letter-spacing: 2px;
        }

        /* Section Styling */
        .section {
            margin-bottom: 25px;
            page-break-inside: avoid;
        }

        .section-title {
            font-size: 14pt;
            font-weight: bold;
            color: #A12B2A;
            border-bottom: 2px solid #A12B2A;
            padding-bottom: 8px;
            margin-bottom: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Info Grid */
        .info-grid {
            display: table;
            width: 100%;
            margin-bottom: 15px;
        }

        .info-row {
            display: table-row;
            page-break-inside: avoid;
        }

        .info-label {
            display: table-cell;
            width: 35%;
            padding: 8px 10px;
            font-weight: bold;
            color: #555;
            background: #f8f9fa;
            border-right: 2px solid white;
        }

        .info-value {
            display: table-cell;
            padding: 8px 10px;
            color: #2c3e50;
            background: #f8f9fa;
        }

        /* Badges */
        .badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 15px;
            font-size: 9pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-pending { background: #FFF3CD; color: #856404; }
        .status-under-review { background: #CCE5FF; color: #004085; }
        .status-in-progress { background: #D1ECF1; color: #0C5460; }
        .status-resolved { background: #D4EDDA; color: #155724; }
        .status-closed { background: #F8D7DA; color: #721C24; }

        .priority-low { background: #D4EDDA; color: #155724; }
        .priority-medium { background: #FFF3CD; color: #856404; }
        .priority-high { background: #F8D7DA; color: #721C24; }
        .priority-critical { background: #721C24; color: white; }

        /* Tags */
        .tags-container {
            margin: 10px 0;
        }

        .tag {
            display: inline-block;
            padding: 4px 12px;
            margin: 3px;
            border-radius: 12px;
            font-size: 9pt;
            background: #E9ECEF;
            color: #495057;
        }

        /* Messages & Notes */
        .message-box, .note-box {
            background: #ffffff;
            border: 1px solid #dee2e6;
            border-left: 4px solid #A12B2A;
            padding: 12px;
            margin-bottom: 12px;
            border-radius: 4px;
            page-break-inside: avoid;
        }

        .note-box {
            border-left-color: #F39C12;
            background: #FFFBF0;
        }

        .message-header, .note-header {
            font-size: 9pt;
            color: #666;
            margin-bottom: 8px;
            padding-bottom: 5px;
            border-bottom: 1px solid #e0e0e0;
        }

        .message-sender, .note-author {
            font-weight: bold;
            color: #A12B2A;
        }

        .note-author {
            color: #E67E22;
        }

        .message-time, .note-time {
            float: right;
            font-style: italic;
        }

        .message-body, .note-content {
            color: #2c3e50;
            line-height: 1.6;
        }

        /* Timeline */
        .timeline-item {
            position: relative;
            padding-left: 30px;
            padding-bottom: 15px;
            border-left: 2px solid #A12B2A;
            margin-left: 10px;
            page-break-inside: avoid;
        }

        .timeline-item:last-child {
            border-left-color: transparent;
        }

        .timeline-dot {
            position: absolute;
            left: -6px;
            top: 5px;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #A12B2A;
            border: 2px solid white;
            box-shadow: 0 0 0 2px #A12B2A;
        }

        .timeline-date {
            font-size: 9pt;
            color: #999;
            margin-bottom: 3px;
        }

        .timeline-event {
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 3px;
        }

        .timeline-details {
            font-size: 9pt;
            color: #666;
        }

        /* Evidence/Files Table */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
            page-break-inside: avoid;
        }

        thead {
            background: #A12B2A;
            color: white;
        }

        th {
            padding: 10px;
            text-align: left;
            font-weight: bold;
            font-size: 10pt;
        }

        td {
            padding: 8px 10px;
            border-bottom: 1px solid #dee2e6;
            font-size: 9pt;
        }

        tbody tr:nth-child(even) {
            background: #f8f9fa;
        }

        /* Footer */
        .pdf-footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 3px solid #A12B2A;
            text-align: center;
            font-size: 8pt;
            color: #666;
        }

        .confidential {
            color: #DC3545;
            font-weight: bold;
            text-transform: uppercase;
            margin-top: 10px;
            font-size: 10pt;
        }

        /* Print Controls */
        .print-controls {
            position: fixed;
            top: 15px;
            right: 15px;
            z-index: 1000;
            background: white;
            padding: 12px;
            border: 2px solid #A12B2A;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        .print-controls button {
            background: #A12B2A;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 13px;
            margin-right: 8px;
            font-weight: 500;
            transition: background 0.3s;
        }

        .print-controls button:hover {
            background: #852325;
        }

        .print-controls button:last-child {
            background: #6c757d;
        }

        .print-controls button:last-child:hover {
            background: #5a6268;
        }

        @media print {
            .print-controls {
                display: none !important;
            }
            body {
                margin: 0;
                padding: 0;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .page-container {
                padding: 0;
            }
            .page-break {
                page-break-after: always;
            }
        }

        /* Two Column Layout */
        .two-column {
            display: table;
            width: 100%;
            margin-bottom: 15px;
        }

        .column {
            display: table-cell;
            width: 48%;
            padding: 10px;
            vertical-align: top;
        }

        .column:first-child {
            padding-right: 15px;
        }
    </style>
</head>
<body>
    <?php if (!$printMode): ?>
    <div class="print-controls" id="printControls">
        <button onclick="downloadPDF()">💾 Download PDF</button>
        <button onclick="window.print()">🖨️ Print</button>
        <button onclick="window.close()">✕ Close</button>
    </div>
    <?php endif; ?>

    <div class="page-container">
        <!-- Header -->
        <div class="pdf-header">
            <div class="export-info">
                Exported: <?php echo formatDateUAE('now', 'd/m/Y H:i'); ?> (UAE)<br>
                By: <?php echo htmlspecialchars($user['name'] ?? $user['email']); ?>
            </div>
            <h1><?php echo htmlspecialchars(PLATFORM_NAME); ?></h1>
            <div class="subtitle">Compliance Portal - Detailed Report</div>
        </div>

        <!-- Report Number -->
        <div class="report-number-box">
            <div class="label">Report Reference Number</div>
            <div class="number"><?php echo htmlspecialchars($report['report_number'] ?? 'N/A'); ?></div>
        </div>

        <!-- Report Overview -->
        <div class="section">
            <div class="section-title">📋 Report Overview</div>
            <div class="info-grid">
                <?php if (!empty($report['company_name']) || ($company && !empty($company['name']))): ?>
                <div class="info-row">
                    <div class="info-label">Company</div>
                    <div class="info-value"><?php echo htmlspecialchars($company['name'] ?? $report['company_name'] ?? 'Not specified'); ?></div>
                </div>
                <?php endif; ?>

                <?php if (!empty($report['reporter_type'])): ?>
                <div class="info-row">
                    <div class="info-label">Reporter Type</div>
                    <div class="info-value"><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $report['reporter_type']))); ?></div>
                </div>
                <?php endif; ?>

                <div class="info-row">
                    <div class="info-label">Current Status</div>
                    <div class="info-value">
                        <span class="badge status-<?php echo strtolower(str_replace('_', '-', $report['status'])); ?>">
                            <?php echo ucwords(str_replace('_', ' ', $report['status'])); ?>
                        </span>
                    </div>
                </div>
                <div class="info-row">
                    <div class="info-label">Priority Level</div>
                    <div class="info-value">
                        <span class="badge priority-<?php echo strtolower($report['priority'] ?? 'medium'); ?>">
                            <?php echo ucfirst($report['priority'] ?? 'medium'); ?>
                        </span>
                    </div>
                </div>
                <div class="info-row">
                    <div class="info-label">Submission Date</div>
                    <div class="info-value"><?php echo formatDateUAE($report['created_at'], 'F d, Y \a\t H:i'); ?> (UAE)</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Last Updated</div>
                    <div class="info-value"><?php echo formatDateUAE($report['updated_at'], 'F d, Y \a\t H:i'); ?> (UAE)</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Assigned To</div>
                    <div class="info-value"><?php echo htmlspecialchars($report['assigned_to_name'] ?? 'Unassigned'); ?></div>
                </div>
                <?php if (!empty($report['category_name'])): ?>
                <div class="info-row">
                    <div class="info-label">Category</div>
                    <div class="info-value"><?php echo htmlspecialchars($report['category_name']); ?></div>
                </div>
                <?php endif; ?>
            </div>

            <?php if (!empty($report['tags'])): ?>
            <div class="tags-container">
                <strong>Tags:</strong>
                <?php foreach ($report['tags'] as $tag): ?>
                    <span class="tag" style="background-color: <?php echo htmlspecialchars($tag['color']); ?>20; color: <?php echo htmlspecialchars($tag['color']); ?>; border: 1px solid <?php echo htmlspecialchars($tag['color']); ?>;">
                        <?php echo htmlspecialchars($tag['name']); ?>
                    </span>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Report Details/Answers -->
        <?php if (!empty($report['answers'])): ?>
        <div class="section">
            <div class="section-title">📝 Report Details & Responses</div>
            <?php foreach ($report['answers'] as $answer):
                // Get question text - use question_label if available (translated/formatted), otherwise fallback to question_key
                $questionText = $answer['question_label'] ?? $answer['question_key'] ?? $answer['question'] ?? '';

                // Only clean up if we're using question_key (when question_label is not available)
                if (!isset($answer['question_label'])) {
                    $questionText = str_replace('_', ' ', $questionText);
                    $questionText = preg_replace('/^s\d+\s+q\d+\s+/', '', $questionText);
                    $questionText = ucfirst(trim($questionText));
                }

                // Get answer value
                $answerValue = $answer['answer'] ?? $answer['answer_value'] ?? '';

                // Skip completely empty answers
                if (empty($answerValue) && $answerValue !== '0') continue;
            ?>
            <div style="margin-bottom: 15px; padding: 12px; background: #f8f9fa; border-radius: 6px; border-left: 3px solid #A12B2A;">
                <div style="font-weight: bold; color: #333; margin-bottom: 8px;">
                    <?php echo htmlspecialchars($questionText); ?>
                </div>
                <div style="color: #666; line-height: 1.6;">
                    <?php if (isFileReference($answerValue)): ?>
                        <?php
                        $fileId = getFileIdFromAnswer($answerValue);
                        $fileDetails = getFileDetails($fileId, $token);
                        if ($fileDetails):
                        ?>
                            <div style="padding: 10px; background: #fff; border-radius: 4px; border: 1px solid #ddd; margin-top: 5px;">
                                <span style="font-size: 18px;">📎</span>
                                <strong><?php echo htmlspecialchars($fileDetails['original_name']); ?></strong>
                                (<?php echo number_format($fileDetails['file_size'] / 1024, 2); ?> KB)
                            </div>
                        <?php else: ?>
                            <span style="color: #999;">File not found (ID: <?php echo $fileId; ?>)</span>
                        <?php endif; ?>

                    <?php elseif (isMultipleFileReferences($answerValue)): ?>
                        <?php
                        $fileIds = getFileIdsFromAnswer($answerValue);
                        foreach ($fileIds as $fileId):
                            $fileDetails = getFileDetails($fileId, $token);
                            if ($fileDetails):
                        ?>
                            <div style="padding: 10px; background: #fff; border-radius: 4px; border: 1px solid #ddd; margin-top: 5px;">
                                <span style="font-size: 18px;">📎</span>
                                <strong><?php echo htmlspecialchars($fileDetails['original_name']); ?></strong>
                                (<?php echo number_format($fileDetails['file_size'] / 1024, 2); ?> KB)
                            </div>
                        <?php
                            endif;
                        endforeach;
                        ?>

                    <?php else: ?>
                        <?php echo nl2br(htmlspecialchars($answerValue)); ?>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="section">
            <div class="section-title">📝 Report Details & Responses</div>
            <p style="color: #999; font-style: italic; text-align: center; padding: 20px;">No submission details available.</p>
        </div>
        <?php endif; ?>

        <!-- Evidence Files -->
        <div class="section page-break">
            <div class="section-title">📎 Evidence & Attachments</div>
            <?php if (!empty($evidenceFiles)): ?>
            <table>
                <thead>
                    <tr>
                        <th>File Name</th>
                        <th>Type</th>
                        <th>Size</th>
                        <th>Uploaded</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($evidenceFiles as $file): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($file['original_name'] ?? $file['file_name']); ?></td>
                        <td><?php echo strtoupper(htmlspecialchars($file['file_type'] ?? 'N/A')); ?></td>
                        <td><?php echo htmlspecialchars($file['file_size'] ?? 'N/A'); ?></td>
                        <td><?php echo formatDateUAE($file['created_at'], 'M d, Y H:i'); ?> (UAE)</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <p style="color: #999; font-style: italic; text-align: center; padding: 20px;">No evidence files or attachments have been uploaded for this report.</p>
            <?php endif; ?>
        </div>

        <!-- Communication History -->
        <?php if (!empty($messages)): ?>
        <div class="section page-break">
            <div class="section-title">💬 Communication History (<?php echo count($messages); ?> messages)</div>
            <?php foreach ($messages as $message): ?>
            <div class="message-box">
                <div class="message-header">
                    <span class="message-sender">
                        <?php echo htmlspecialchars($message['sender_name'] ?? 'Unknown'); ?>
                        (<?php echo ucfirst($message['sender_type'] ?? 'user'); ?>)
                    </span>
                    <span class="message-time"><?php echo formatDateUAE($message['created_at'], 'M d, Y H:i'); ?> (UAE)</span>
                </div>
                <div class="message-body"><?php echo nl2br(htmlspecialchars($message['message'])); ?></div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="section">
            <div class="section-title">💬 Communication History</div>
            <p style="color: #999; font-style: italic; text-align: center; padding: 20px;">No messages found for this report.</p>
        </div>
        <?php endif; ?>

        <!-- Internal Notes -->
        <?php if (!empty($notes)): ?>
        <div class="section">
            <div class="section-title">📌 Internal Notes (<?php echo count($notes); ?> notes)</div>
            <p style="font-size: 9pt; color: #999; font-style: italic;">⚠️ Confidential - Internal Use Only</p>
            <?php foreach ($notes as $note): ?>
            <div class="note-box">
                <div class="note-header">
                    <span class="note-author"><?php echo htmlspecialchars($note['created_by_name'] ?? 'System'); ?></span>
                    <span class="note-time"><?php echo formatDateUAE($note['created_at'], 'M d, Y H:i'); ?> (UAE)</span>
                </div>
                <div class="note-content"><?php echo nl2br(htmlspecialchars($note['note'])); ?></div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="section">
            <div class="section-title">📌 Internal Notes</div>
            <p style="color: #999; font-style: italic; text-align: center; padding: 20px;">No internal notes found for this report.</p>
        </div>
        <?php endif; ?>

        <!-- Timeline -->
        <?php if (!empty($timeline)): ?>
        <div class="section page-break">
            <div class="section-title">📅 Report Timeline</div>
            <?php foreach ($timeline as $event): ?>
            <div class="timeline-item">
                <div class="timeline-dot"></div>
                <div class="timeline-date"><?php echo formatDateUAE($event['created_at'], 'F d, Y H:i'); ?> (UAE)</div>
                <div class="timeline-event"><?php echo htmlspecialchars($event['event_type'] ?? 'Event'); ?></div>
                <?php if (!empty($event['description'])): ?>
                <div class="timeline-details"><?php echo htmlspecialchars($event['description']); ?></div>
                <?php endif; ?>
                <?php if (!empty($event['user_name'])): ?>
                <div class="timeline-details">By: <?php echo htmlspecialchars($event['user_name']); ?></div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Footer -->
        <div class="pdf-footer">
            <div>Generated on <?php echo formatDateUAE('now', 'F d, Y \a\t H:i:s'); ?> (UAE)</div>
            <div>Generated by: <?php echo htmlspecialchars($user['name'] ?? $user['email']); ?></div>
            <div>Document Reference: RPT-<?php echo $reportId; ?>-<?php echo formatDateUAE('now', 'Ymd-His'); ?></div>
            <div class="confidential">⚠️ CONFIDENTIAL DOCUMENT - <?php echo strtoupper(PLATFORM_NAME); ?></div>
            <div style="margin-top: 10px; font-size: 7pt;">
                This document contains confidential information. Unauthorized disclosure or distribution is prohibited.
            </div>
        </div>
    </div>

    <script>
        // Set proper filename for PDF export
        const reportNumber = '<?php echo htmlspecialchars($report['report_number']); ?>';
        const currentDate = '<?php echo formatDateUAE('now', 'Ymd'); ?>';
        const urlParams = new URLSearchParams(window.location.search);
        const suggestedFilename = urlParams.get('filename');
        const filename = suggestedFilename || `SpeakUp_Report_${reportNumber}_${currentDate}`;
        const downloadMode = <?php echo $downloadMode ? 'true' : 'false'; ?>;

        // Update document title (used as default filename in browsers)
        document.title = filename;

        // Function to download PDF with proper filename
        function downloadPDF() {
            // Hide the print controls before generating PDF
            const controls = document.getElementById('printControls');
            if (controls) {
                controls.style.display = 'none';
            }

            // Trigger print dialog with proper filename
            document.title = filename;

            // Small delay to ensure controls are hidden
            setTimeout(function() {
                window.print();

                // Show controls again after print dialog closes
                setTimeout(function() {
                    if (controls) {
                        controls.style.display = 'block';
                    }
                }, 500);
            }, 100);
        }

        // Auto-trigger download in download mode or print mode
        document.addEventListener('DOMContentLoaded', function() {
            const printMode = <?php echo $printMode ? 'true' : 'false'; ?>;

            if (downloadMode || printMode) {
                // Hide controls permanently in download/print mode
                const controls = document.getElementById('printControls');
                if (controls) {
                    controls.style.display = 'none';
                }

                // Auto-trigger print dialog after short delay
                setTimeout(function() {
                    window.print();
                }, 800);
            }
        });

        // Hide controls when printing
        window.addEventListener('beforeprint', function() {
            const controls = document.getElementById('printControls');
            if (controls) {
                controls.style.display = 'none';
            }
        });

        // Show controls after printing (only if not in download mode)
        window.addEventListener('afterprint', function() {
            if (!downloadMode) {
                const controls = document.getElementById('printControls');
                if (controls) {
                    controls.style.display = 'block';
                }
            }
        });
    </script>
</body>
</html>