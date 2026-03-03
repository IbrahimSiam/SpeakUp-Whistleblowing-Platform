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
$reportId = $_GET['id'] ?? null;

if (!$reportId) {
    header('Location: /pages/reports-list.php');
    exit;
}

$reportResult = getReportById($reportId, $token);
$report = $reportResult['data']['report'] ?? $reportResult['data'] ?? null;

if (!$report) {
    header('Location: /pages/reports-list.php');
    exit;
}

$messagesResult = getMessages($reportId, $token);
$messages = $messagesResult['data']['messages'] ?? [];

$notesResult = getInternalNotes($reportId, $token);
$notes = $notesResult['data']['notes'] ?? [];

$timelineResult = getReportTimeline($reportId, $token);
$timelineEvents = $timelineResult['data']['timeline'] ?? [];

// Get all available tags and report tags
$allTagsResult = getAllTags($token);
$allTags = $allTagsResult['data']['tags'] ?? [];

// Get all users for assignment dropdown
$allUsersResult = getAllUsers($token);
$allUsers = $allUsersResult['data']['users'] ?? [];

// Get evidence files for this report
$evidenceResult = getEvidenceFiles($reportId, $token);
$evidenceFiles = $evidenceResult['data']['files'] ?? [];

// Get tags already assigned to this report (if not included in report data)
if (!isset($report['tags'])) {
    $reportTagsResult = getReportTags($reportId, $token);
    $report['tags'] = $reportTagsResult['data']['tags'] ?? [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $success = false;
        $errorMessage = '';

        if ($_POST['action'] === 'update_status') {
            $result = updateReportStatus($reportId, $_POST['status'], $token);
            if ($result && isset($result['success']) && $result['success']) {
                $success = true;
            } else {
                $errorMessage = $result['error']['message'] ?? 'Failed to update status';
                error_log("Status update failed for report $reportId: " . json_encode($result));
            }
        } elseif ($_POST['action'] === 'update_priority') {
            $result = updateReportPriority($reportId, $_POST['priority'], $token);
            if ($result && isset($result['success']) && $result['success']) {
                $success = true;
            } else {
                $errorMessage = $result['error']['message'] ?? 'Failed to update priority';
                error_log("Priority update failed for report $reportId: " . json_encode($result));
            }
        } elseif ($_POST['action'] === 'send_message') {
            // Handle multiple file IDs
            $attachmentFileIds = !empty($_POST['attachment_file_ids']) ? $_POST['attachment_file_ids'] : null;

            // If we have multiple file IDs, send them as comma-separated string
            // Otherwise fall back to single file ID for backward compatibility
            if (empty($attachmentFileIds) && !empty($_POST['attachment_file_id'])) {
                $attachmentFileIds = $_POST['attachment_file_id'];
            }

            $result = sendMessage($reportId, $_POST['message'], $token, $attachmentFileIds);
            if ($result && isset($result['success']) && $result['success']) {
                $success = true;
            } else {
                $errorMessage = $result['error']['message'] ?? 'Failed to send message';
            }
        } elseif ($_POST['action'] === 'assign') {
            $userId = $_POST['user_id'] ?? null;
            if ($userId) {
                $result = assignReport($reportId, $userId, $token);
                if ($result && isset($result['success']) && $result['success']) {
                    $success = true;
                } else {
                    $errorMessage = $result['error']['message'] ?? 'Failed to assign report';
                    error_log("Assignment failed for report $reportId to user $userId: " . json_encode($result));
                }
            }
        } elseif ($_POST['action'] === 'add_note') {
            $note = $_POST['note'] ?? '';
            if (!empty($note)) {
                $result = addInternalNote($reportId, $note, $token);
                if ($result && isset($result['success']) && $result['success']) {
                    $success = true;
                } else {
                    $errorMessage = $result['error']['message'] ?? 'Failed to add note';
                    error_log("Note add failed for report $reportId: " . json_encode($result));
                }
            } else {
                $errorMessage = 'Note cannot be empty';
            }
        } elseif ($_POST['action'] === 'add_tag') {
            $tagId = $_POST['tag_id'] ?? null;
            if ($tagId) {
                $result = addTagToReport($reportId, $tagId, $token);
                if ($result && isset($result['success']) && $result['success']) {
                    $success = true;
                } else {
                    $errorMessage = $result['error']['message'] ?? 'Failed to add tag';
                }
            }
        } elseif ($_POST['action'] === 'remove_tag') {
            $tagId = $_POST['tag_id'] ?? null;
            if ($tagId) {
                $result = removeTagFromReport($reportId, $tagId, $token);
                if ($result && isset($result['success']) && $result['success']) {
                    $success = true;
                } else {
                    $errorMessage = $result['error']['message'] ?? 'Failed to remove tag';
                }
            }
        }

        // Redirect after handling to prevent form resubmission
        $activeTab = $_POST['active_tab'] ?? '';
        $tabParam = $activeTab ? '&tab=' . urlencode($activeTab) : '';

        if ($success) {
            header('Location: /pages/report-details.php?id=' . $reportId . '&success=1' . $tabParam);
        } else {
            header('Location: /pages/report-details.php?id=' . $reportId . '&error=' . urlencode($errorMessage) . $tabParam);
        }
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Report #<?php echo $reportId; ?> - <?php echo PLATFORM_NAME; ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        .content-area { display: flex; overflow: hidden; }
        .report-main { flex: 1; overflow-y: auto; padding: 30px; }
        .report-sidebar { width: 300px; background: white; border-left: 1px solid #e0e0e0; padding: 30px; overflow-y: auto; }
        .sidebar-section { margin-bottom: 30px; }
        .sidebar-title { font-size: 14px; font-weight: 600; color: #333; margin-bottom: 15px; text-transform: uppercase; letter-spacing: 0.5px; }
        .tag {
            display: inline-flex;
            align-items: center;
            padding: var(--space-xs) var(--space-base);
            border-radius: var(--radius-lg);
            font-size: var(--text-sm);
            font-weight: var(--weight-medium);
            margin-right: var(--space-xs);
            margin-bottom: var(--space-xs);
            transition: all 0.2s ease;
            border: 1px solid transparent;
        }

        .tag:hover {
            transform: translateY(-1px);
            box-shadow: var(--shadow-sm);
        }

        .tag-remove {
            margin-left: var(--space-sm);
            cursor: pointer;
            font-weight: var(--weight-bold);
            opacity: 0.6;
            transition: opacity 0.2s ease;
            font-size: var(--text-base);
            line-height: 1;
        }

        .tag-remove:hover {
            opacity: 1;
        }

        /* Priority Badge Styles - Following Design System */
        .priority-badge {
            display: inline-flex;
            align-items: center;
            padding: var(--space-xs) var(--space-base);
            border-radius: var(--radius-lg);
            font-size: var(--text-sm);
            font-weight: var(--weight-semibold);
            border: 1px solid transparent;
            cursor: pointer;
            transition: all 0.2s ease;
            background: hsl(var(--card));
            min-width: 100px;
        }

        .priority-badge:hover {
            transform: translateY(-1px);
            box-shadow: var(--shadow-base);
        }

        .priority-low {
            background: hsla(147, 62%, 47%, 0.1);
            color: hsl(147, 62%, 35%);
            border-color: hsla(147, 62%, 47%, 0.3);
        }

        .priority-medium {
            background: hsla(32, 95%, 51%, 0.1);
            color: hsl(32, 95%, 45%);
            border-color: hsla(32, 95%, 51%, 0.3);
        }

        .priority-high {
            background: hsla(0, 72%, 51%, 0.1);
            color: hsl(0, 72%, 45%);
            border-color: hsla(0, 72%, 51%, 0.3);
        }

        .priority-critical {
            background: hsla(0, 100%, 27%, 0.1);
            color: hsl(0, 100%, 27%);
            border-color: hsla(0, 100%, 27%, 0.3);
        }

        .priority-select {
            border-radius: var(--radius-lg);
            font-weight: var(--weight-medium);
            transition: all 0.2s ease;
        }

        .priority-select[data-priority="low"] {
            background: hsla(147, 62%, 47%, 0.05);
            border-color: hsla(147, 62%, 47%, 0.3);
            color: hsl(147, 62%, 35%);
        }

        .priority-select[data-priority="medium"] {
            background: hsla(32, 95%, 51%, 0.05);
            border-color: hsla(32, 95%, 51%, 0.3);
            color: hsl(32, 95%, 45%);
        }

        .priority-select[data-priority="high"] {
            background: hsla(0, 72%, 51%, 0.05);
            border-color: hsla(0, 72%, 51%, 0.3);
            color: hsl(0, 72%, 45%);
        }

        .priority-select[data-priority="critical"] {
            background: hsla(0, 100%, 27%, 0.05);
            border-color: hsla(0, 100%, 27%, 0.3);
            color: hsl(0, 100%, 27%);
        }
        .tabs { display: flex; border-bottom: 2px solid #e0e0e0; margin-bottom: 20px; }
        .tab { padding: 12px 24px; cursor: pointer; border-bottom: 3px solid transparent; transition: all 0.3s; }
        .tab:hover { background: #f9f9f9; }
        .tab.active { border-bottom-color: #0D5249; color: #0D5249; font-weight: 600; }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        .detail-row { display: flex; padding: 12px 0; border-bottom: 1px solid #f0f0f0; }
        .detail-label { width: 200px; font-weight: 600; color: #666; }
        .detail-value { flex: 1; color: #333; }
        .message-item { background: #f9f9f9; padding: 15px; border-radius: 8px; margin-bottom: 15px; }
        .message-header { display: flex; justify-content: space-between; margin-bottom: 10px; }
        .message-sender { font-weight: 600; color: #0D5249; }
        .message-time { font-size: 12px; color: #999; }
        .message-body { color: #333; line-height: 1.6; }
        @media (max-width: 1024px) { .report-sidebar { display: none; } }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

        <div class="main-content">
            <div class="top-nav">
                <div>
                    <h1>Report: <?php echo htmlspecialchars($report['report_number'] ?? 'Unknown'); ?></h1>
                    <span class="status-badge status-<?php echo strtolower(str_replace('_', '-', $report['status'])); ?>">
                        <?php echo ucwords(str_replace('_', ' ', $report['status'])); ?>
                    </span>
                </div>
                <?php include __DIR__ . '/../../includes/user-profile-dropdown.php'; ?>
            </div>

            <div class="content-area">
                <div class="report-main">
                    <div style="background: white; border-radius: 8px; padding: 25px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                        <div class="tabs">
                            <div class="tab active" onclick="switchTab('overview')">Overview</div>
                            <div class="tab" onclick="switchTab('details')">Details</div>
                            <div class="tab" onclick="switchTab('evidence')">Evidence</div>
                            <div class="tab" onclick="switchTab('messages')">Messages (<?php echo count($messages); ?>)</div>
                            <div class="tab" onclick="switchTab('timeline')">Timeline</div>
                            <div class="tab" onclick="switchTab('notes')">Notes</div>
                        </div>

                        <script>
                        // Define switchTab function immediately after tabs are rendered
                        function switchTab(tabName) {
                            // Remove active class from all tabs and content
                            document.querySelectorAll('.tab').forEach(tab => tab.classList.remove('active'));
                            document.querySelectorAll('.tab-content').forEach(content => content.classList.remove('active'));

                            // Add active class to the clicked tab button
                            const tabButton = document.querySelector(`.tab[onclick*="${tabName}"]`);
                            if (tabButton) {
                                tabButton.classList.add('active');
                            }

                            // Add active class to the corresponding tab content
                            const tabContent = document.getElementById(tabName + '-tab');
                            if (tabContent) {
                                tabContent.classList.add('active');
                            }
                        }
                        </script>

                    <div id="overview-tab" class="tab-content active">
                        <div class="detail-row">
                            <div class="detail-label">Report Number</div>
                            <div class="detail-value" style="font-family: monospace; font-weight: 600; color: #0D5249;">
                                <?php echo htmlspecialchars($report['report_number'] ?? $report['id']); ?>
                            </div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Company</div>
                            <div class="detail-value">
                                <?php echo htmlspecialchars($report['company_name'] ?? 'Not specified'); ?>
                            </div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Reporter Type</div>
                            <div class="detail-value">
                                <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $report['reporter_type'] ?? 'Not specified'))); ?>
                            </div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Priority</div>
                            <div class="detail-value">
                                <?php
                                $priority = $report['priority'] ?? 'medium';
                                $priorityColors = [
                                    'critical' => '#8b0000',
                                    'high' => '#e74c3c',
                                    'medium' => '#f39c12',
                                    'low' => '#27ae60'
                                ];
                                ?>
                                <form method="POST" action="" style="display: inline-block;">
                                    <input type="hidden" name="action" value="update_priority">
                                    <select name="priority" onchange="this.form.submit()" class="priority-badge priority-<?php echo strtolower($priority); ?>">
                                        <option value="low" <?php echo strtolower($priority) === 'low' ? 'selected' : ''; ?>>Low</option>
                                        <option value="medium" <?php echo strtolower($priority) === 'medium' ? 'selected' : ''; ?>>Medium</option>
                                        <option value="high" <?php echo strtolower($priority) === 'high' ? 'selected' : ''; ?>>High</option>
                                        <option value="critical" <?php echo strtolower($priority) === 'critical' ? 'selected' : ''; ?>>Critical</option>
                                    </select>
                                </form>
                            </div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Assigned To</div>
                            <div class="detail-value"><?php echo htmlspecialchars($report['assigned_to_name'] ?? 'Unassigned'); ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Submitted</div>
                            <div class="detail-value">
                                <?php
                                $createdAt = $report['created_at'] ?? null;
                                echo $createdAt ? formatDateUAE($createdAt, 'F d, Y H:i') . ' (UAE)' : 'Unknown';
                                ?>
                            </div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Last Updated</div>
                            <div class="detail-value">
                                <?php
                                $updatedAt = $report['updated_at'] ?? null;
                                echo $updatedAt ? formatDateUAE($updatedAt, 'F d, Y H:i') . ' (UAE)' : 'Unknown';
                                ?>
                            </div>
                        </div>
                    </div>

                    <div id="details-tab" class="tab-content">
                        <h3 style="margin-bottom: 20px;">Submitted Information</h3>
                        <?php
                        // Helper functions for file reference detection
                        function isFileReference($answer) {
                            return is_string($answer) && strpos($answer, 'file_id:') === 0;
                        }

                        function isMultipleFileReferences($answer) {
                            // Handle already decoded JSON arrays from API
                            if (is_array($answer)) {
                                if (empty($answer)) return false;
                                // Check if first element is a file_id string
                                return isset($answer[0]) && is_string($answer[0]) && strpos($answer[0], 'file_id:') === 0;
                            }
                            // Handle JSON string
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
                            // Handle already decoded arrays from API
                            if (is_array($answer)) {
                                $fileIds = [];
                                foreach ($answer as $fileString) {
                                    if (is_string($fileString) && strpos($fileString, 'file_id:') === 0) {
                                        $fileIds[] = (int)str_replace('file_id:', '', $fileString);
                                    }
                                }
                                return $fileIds;
                            }
                            // Handle JSON string
                            $fileStrings = json_decode($answer, true);
                            $fileIds = [];
                            if (is_array($fileStrings)) {
                                foreach ($fileStrings as $fileString) {
                                    if (is_string($fileString) && strpos($fileString, 'file_id:') === 0) {
                                        $fileIds[] = (int)str_replace('file_id:', '', $fileString);
                                    }
                                }
                            }
                            return $fileIds;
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
                        ?>
                        <?php if (isset($report['answers']) && is_array($report['answers'])): ?>
                            <?php foreach ($report['answers'] as $answer): ?>
                                <?php
                                // Get question text - use question_label if available, otherwise fallback to question_key
                                $questionText = $answer['question_label'] ?? $answer['question_key'] ?? $answer['question'] ?? '';

                                // Only clean up if we're using question_key (when question_label is not available)
                                if (!isset($answer['question_label'])) {
                                    $questionText = str_replace('_', ' ', $questionText);
                                    $questionText = preg_replace('/^s\d+\s+q\d+\s+/', '', $questionText);
                                    $questionText = ucfirst(trim($questionText));
                                }

                                // Get answer value
                                $answerValue = $answer['answer'] ?? $answer['answer_value'] ?? '';

                                // Skip empty answers
                                if (empty($answerValue)) continue;
                                ?>
                                <div style="margin-bottom: 20px; padding: 15px; background: #f9f9f9; border-radius: 8px; border-left: 3px solid #0D5249;">
                                    <div style="font-weight: 600; color: #333; margin-bottom: 8px;">
                                        <?php echo htmlspecialchars($questionText); ?>
                                    </div>
                                    <div style="color: #666; line-height: 1.6;">
                                        <?php if (isFileReference($answerValue)): ?>
                                            <?php
                                            $fileId = getFileIdFromAnswer($answerValue);
                                            $fileDetails = getFileDetails($fileId, $token);
                                            if ($fileDetails):
                                            ?>
                                                <div class="file-display" style="display: flex; align-items: center; gap: 16px; padding: 16px; background: #f9fafb; border-radius: 14px; border: 1px solid #e5e7eb; transition: all 0.2s ease; margin-bottom: 8px;">
                                                    <span style="font-size: 24px; flex-shrink: 0;">📎</span>
                                                    <div style="flex: 1;">
                                                        <div style="font-weight: 500; color: #1f2937; font-size: 16px; margin-bottom: 4px;">
                                                            <?php echo htmlspecialchars($fileDetails['original_name']); ?>
                                                        </div>
                                                        <div style="color: #6b7280; font-size: 14px;">
                                                            (<?php echo number_format($fileDetails['file_size'] / 1024, 2); ?> KB)
                                                        </div>
                                                    </div>
                                                    <div style="display: flex; gap: 8px;">
                                                        <a href="/api/files/view.php?id=<?php echo $fileId; ?>" target="_blank" style="height: 36px; padding: 0 16px; font-size: 14px; font-weight: 500; border-radius: 14px; transition: all 0.2s ease; display: inline-flex; align-items: center; gap: 4px; text-decoration: none; background: #A12B2A; color: white; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">View</a>
                                                        <a href="/api/files/download.php?id=<?php echo $fileId; ?>" style="height: 36px; padding: 0 16px; font-size: 14px; font-weight: 500; border-radius: 14px; transition: all 0.2s ease; display: inline-flex; align-items: center; gap: 4px; text-decoration: none; background: #f0fdf4; color: #166534; border: 1px solid #e5e7eb;">Download</a>
                                                    </div>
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
                                                <div class="file-display" style="display: flex; align-items: center; gap: 16px; padding: 16px; background: #f9fafb; border-radius: 14px; border: 1px solid #e5e7eb; transition: all 0.2s ease; margin-bottom: 8px;">
                                                    <span style="font-size: 24px; flex-shrink: 0;">📎</span>
                                                    <div style="flex: 1;">
                                                        <div style="font-weight: 500; color: #1f2937; font-size: 16px; margin-bottom: 4px;">
                                                            <?php echo htmlspecialchars($fileDetails['original_name']); ?>
                                                        </div>
                                                        <div style="color: #6b7280; font-size: 14px;">
                                                            (<?php echo number_format($fileDetails['file_size'] / 1024, 2); ?> KB)
                                                        </div>
                                                    </div>
                                                    <div style="display: flex; gap: 8px;">
                                                        <a href="/api/files/view.php?id=<?php echo $fileId; ?>" target="_blank" style="height: 36px; padding: 0 16px; font-size: 14px; font-weight: 500; border-radius: 14px; transition: all 0.2s ease; display: inline-flex; align-items: center; gap: 4px; text-decoration: none; background: #A12B2A; color: white; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">View</a>
                                                        <a href="/api/files/download.php?id=<?php echo $fileId; ?>" style="height: 36px; padding: 0 16px; font-size: 14px; font-weight: 500; border-radius: 14px; transition: all 0.2s ease; display: inline-flex; align-items: center; gap: 4px; text-decoration: none; background: #f0fdf4; color: #166534; border: 1px solid #e5e7eb;">Download</a>
                                                    </div>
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
                        <?php else: ?>
                            <p style="color: #999;">No submission details available.</p>
                        <?php endif; ?>
                    </div>

                    <div id="evidence-tab" class="tab-content">
                        <h3 style="margin-bottom: 15px;">Evidence & Attachments</h3>

                        <!-- Upload Form -->
                        <div style="background: linear-gradient(135deg, hsl(1 59% 40% / 0.03) 0%, #ffffff 100%); padding: 25px; border-radius: var(--radius-lg); margin-bottom: 30px; border: 2px solid hsl(var(--border)); box-shadow: 0 2px 8px rgba(0,0,0,0.04);">
                            <h4 style="margin-bottom: 20px; color: hsl(var(--foreground)); font-weight: var(--weight-semibold); font-size: var(--text-lg);">
                                Upload Evidence
                            </h4>
                            <form id="evidenceUploadForm" enctype="multipart/form-data">
                                <input type="hidden" name="report_id" value="<?php echo $reportId; ?>">
                                <input type="hidden" name="report_number" value="<?php echo htmlspecialchars($report['report_number']); ?>">
                                <input type="hidden" name="file_type" value="evidence">

                                <!-- Drag and Drop Area -->
                                <div id="dropZone" style="position: relative; margin-bottom: var(--space-lg);">
                                    <input type="file" name="file" id="evidenceFile" required
                                           style="position: absolute; width: 0; height: 0; opacity: 0;">
                                    <label for="evidenceFile" id="dropZoneLabel" style="
                                        display: block;
                                        padding: 48px 24px;
                                        border: 3px dashed hsl(var(--primary));
                                        border-radius: var(--radius-lg);
                                        background: white;
                                        cursor: pointer;
                                        text-align: center;
                                        transition: all 0.3s ease;
                                    ">
                                        <div id="dropZoneContent">
                                            <div style="font-size: 18px; font-weight: 600; color: hsl(var(--foreground)); margin-bottom: 8px;">
                                                Drop your file here or click to browse
                                            </div>
                                            <div style="font-size: 14px; color: hsl(var(--muted-foreground)); margin-bottom: 12px;">
                                                Drag and drop or click to select a file from your computer
                                            </div>
                                            <div style="display: inline-block; padding: 8px 20px; background: hsl(var(--primary)); color: white; border-radius: var(--radius-base); font-weight: 600; font-size: 14px; margin-top: 8px;">
                                                Choose File
                                            </div>
                                        </div>
                                        <div id="filePreview" style="display: none;">
                                            <div style="display: flex; align-items: center; justify-content: center; gap: 12px;">
                                                <div style="text-align: left;">
                                                    <div id="fileName" style="font-size: 16px; font-weight: 600; color: hsl(var(--foreground)); margin-bottom: 4px;"></div>
                                                    <div id="fileSize" style="font-size: 14px; color: hsl(var(--muted-foreground));"></div>
                                                </div>
                                            </div>
                                            <button type="button" onclick="clearFile()" class="btn btn-secondary" style="margin-top: 16px;">
                                                Remove file
                                            </button>
                                        </div>
                                    </label>
                                    <div style="font-size: 13px; color: hsl(var(--muted-foreground)); margin-top: 12px; text-align: center;">
                                        <span style="font-weight: 500;">Supported formats:</span> PDF, JPG, PNG, DOC, DOCX, XLS, XLSX, TXT
                                        <span style="margin: 0 8px;">•</span>
                                        <span style="font-weight: 500;">Max size:</span> 10MB
                                    </div>
                                </div>

                                <div class="form-group" style="margin-bottom: var(--space-lg);">
                                    <label class="form-label" style="font-weight: var(--weight-medium); margin-bottom: var(--space-sm); display: block; font-size: 14px;">
                                        Description (Optional)
                                    </label>
                                    <input type="text" name="description" class="form-input" placeholder="Add a brief description of this file..."
                                           style="border-radius: var(--radius-base); border: 1px solid hsl(var(--border)); padding: 12px 16px; font-size: 14px; width: 100%;">
                                </div>

                                <button type="submit" class="btn btn-primary" id="uploadBtn"
                                        style="border-radius: var(--radius-base); font-weight: var(--weight-semibold); padding: 14px 32px; font-size: 15px; transition: all 0.2s ease; box-shadow: 0 4px 12px rgba(21, 182, 127, 0.3);">
                                    <span id="uploadText">Upload Evidence</span>
                                    <span id="uploadSpinner" style="display: none;">Uploading...</span>
                                </button>
                            </form>
                            <div id="uploadMessage" style="margin-top: var(--space-lg);"></div>
                        </div>

                        <!-- Evidence Files List -->
                        <h4 style="margin-bottom: 15px; color: #333;">Uploaded Files (<?php echo count($evidenceFiles); ?>)</h4>
                        <?php if (empty($evidenceFiles)): ?>
                            <p style="color: #999; font-style: italic;">No evidence files uploaded for this report yet.</p>
                        <?php else: ?>
                            <div style="display: grid; gap: 15px;">
                                <?php foreach ($evidenceFiles as $file): ?>
                                    <div style="background: white; border: 1px solid #e0e0e0; border-radius: 8px; padding: 15px; display: flex; align-items: center; justify-content: space-between;">
                                        <div style="flex: 1;">
                                            <div style="font-weight: 600; color: #333; margin-bottom: 5px;">
                                                <?php echo htmlspecialchars($file['original_name'] ?? $file['original_filename'] ?? $file['file_name'] ?? $file['filename'] ?? 'Unknown file'); ?>
                                            </div>
                                            <?php if (!empty($file['description'])): ?>
                                                <div style="font-size: 13px; color: #666; margin-bottom: 5px;">
                                                    <?php echo htmlspecialchars($file['description']); ?>
                                                </div>
                                            <?php endif; ?>
                                            <div style="font-size: 12px; color: #999;">
                                                <?php echo number_format($file['file_size'] / 1024, 2); ?> KB •
                                                Uploaded <?php echo formatDateUAE($file['created_at'] ?? $file['uploaded_at'] ?? 'now', 'M d, Y'); ?> (UAE)
                                            </div>
                                        </div>
                                        <div style="display: flex; gap: 10px;">
                                            <a href="/api/files/view.php?id=<?php echo $file['id']; ?>"
                                               class="btn btn-primary" style="padding: 8px 15px; font-size: 13px;"
                                               target="_blank">
                                                View
                                            </a>
                                            <a href="/api/files/download.php?id=<?php echo $file['id']; ?>"
                                               class="btn btn-secondary" style="padding: 8px 15px; font-size: 13px;"
                                               target="_blank">
                                                Download
                                            </a>
                                            <button onclick="deleteEvidence(<?php echo $file['id']; ?>)"
                                                    class="btn"
                                                    style="padding: 8px 15px; font-size: 13px; background: #ef4444; border-color: #ef4444; color: white; transition: all 0.2s ease;">
                                                Delete
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div id="messages-tab" class="tab-content">
                        <div style="margin-bottom: 30px;">
                            <h3 style="margin-bottom: 15px;">Send Message</h3>

                            <?php if (isset($_GET['success']) && $_GET['success'] == 1 && isset($_GET['tab']) && $_GET['tab'] == 'messages'): ?>
                                <div style="padding: 12px; border-radius: 6px; background: #d4edda; color: #155724; border: 1px solid #c3e6cb; margin-bottom: 15px;">
                                    ✅ Message sent successfully!
                                </div>
                            <?php endif; ?>

                            <?php if (isset($_GET['error']) && isset($_GET['tab']) && $_GET['tab'] == 'messages'): ?>
                                <div style="padding: 12px; border-radius: 6px; background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; margin-bottom: 15px;">
                                    ❌ <?php echo htmlspecialchars(urldecode($_GET['error'])); ?>
                                </div>
                            <?php endif; ?>

                            <form method="POST" action="" id="complianceMessageForm">
                                <input type="hidden" name="action" value="send_message">
                                <input type="hidden" name="active_tab" value="messages">
                                <div class="form-group">
                                    <textarea name="message" class="form-input" rows="4"
                                              placeholder="Type your message..." required></textarea>
                                </div>

                                <!-- Hidden file input - support multiple files -->
                                <input type="file" id="complianceMessageAttachment" style="display: none;" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.txt,.zip" multiple>
                                <input type="hidden" name="attachment_file_ids" id="complianceAttachmentFileIds">

                                <!-- Attachment preview -->
                                <div id="complianceAttachmentPreview" style="margin-bottom: 15px;"></div>

                                <!-- Send button with attachment icon -->
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <button type="button" onclick="document.getElementById('complianceMessageAttachment').click()" class="btn btn-secondary" style="display: flex; align-items: center; gap: 8px; padding: 10px 16px;" title="Attach file">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"></path>
                                        </svg>
                                        <span>Attach</span>
                                    </button>
                                    <button type="submit" class="btn btn-primary" style="flex: 1;">Send Message</button>
                                </div>
                                <div id="complianceAttachmentStatus" style="margin-top: 10px; font-size: 13px;"></div>
                            </form>
                        </div>

                        <h3 style="margin-bottom: 15px;">Message History</h3>
                        <?php
                        // Define function to get file details (outside the loop to avoid redeclaration)
                        if (!function_exists('getFileDetailsForCompliance')) {
                            function getFileDetailsForCompliance($fileId, $token) {
                                $apiUrl = FILE_SERVICE_URL . '/api/files/' . $fileId;
                                $ch = curl_init($apiUrl);
                                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                                    'Authorization: Bearer ' . $token,
                                    'Content-Type: application/json'
                                ]);
                                $response = curl_exec($ch);
                                curl_close($ch);
                                $result = json_decode($response, true);
                                return $result['data'] ?? null;
                            }
                        }
                        ?>
                        <?php if (empty($messages)): ?>
                            <p style="color: #999; text-align: center; padding: 40px;">No messages yet</p>
                        <?php else: ?>
                            <?php foreach ($messages as $message): ?>
                                <div class="message-item">
                                    <div class="message-header">
                                        <span class="message-sender">
                                            <?php echo $message['sender_type'] === 'compliance' ? 'Compliance Team' : 'Reporter'; ?>
                                        </span>
                                        <span class="message-time"><?php echo formatDateUAE($message['created_at'], 'M d, Y H:i'); ?> (UAE)</span>
                                    </div>
                                    <div class="message-body"><?php echo nl2br(htmlspecialchars($message['message'])); ?></div>

                                    <?php
                                    // Handle multiple attachments
                                    $attachmentIds = [];
                                    if (!empty($message['attachment_file_ids']) && is_array($message['attachment_file_ids'])) {
                                        $attachmentIds = $message['attachment_file_ids'];
                                    } elseif (!empty($message['attachment_file_id'])) {
                                        $attachmentIds = [$message['attachment_file_id']];
                                    }

                                    if (!empty($attachmentIds)): ?>
                                        <div style="margin-top: 12px; display: flex; flex-direction: column; gap: 8px;">
                                            <?php foreach ($attachmentIds as $fileId): ?>
                                                <?php
                                                $fileDetails = getFileDetailsForCompliance($fileId, $token);
                                                ?>
                                                <?php if ($fileDetails): ?>
                                                    <div style="padding: 12px; background: #f9f9f9; border-radius: 6px; border: 1px solid #e0e0e0;">
                                                        <div style="display: flex; align-items: center; gap: 12px;">
                                                            <span style="font-size: 20px;">📎</span>
                                                            <div style="flex: 1;">
                                                                <div style="font-weight: 500; font-size: 13px; color: #333;">
                                                                    <?php echo htmlspecialchars($fileDetails['original_name']); ?>
                                                                </div>
                                                                <div style="font-size: 11px; color: #666;">
                                                                    <?php echo number_format($fileDetails['file_size'] / 1024, 2); ?> KB
                                                                </div>
                                                            </div>
                                                            <div style="display: flex; gap: 8px;">
                                                                <a href="/api/files/view.php?id=<?php echo $fileId; ?>" target="_blank" class="btn btn-primary" style="padding: 6px 12px; font-size: 12px;">View</a>
                                                                <a href="/api/files/download.php?id=<?php echo $fileId; ?>" class="btn btn-secondary" style="padding: 6px 12px; font-size: 12px;">Download</a>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <div id="timeline-tab" class="tab-content">
                        <h3 style="margin-bottom: 15px;">Report Timeline</h3>
                        <div style="border-left: 2px solid #e0e0e0; padding-left: 20px; margin-left: 10px;">
                            <?php
                            // Define event type colors and icons
                            $eventStyles = [
                                'report_created' => ['color' => '#0D5249', 'icon' => '📝'],
                                'status_changed' => ['color' => '#3498db', 'icon' => '🔄'],
                                'assigned' => ['color' => '#9b59b6', 'icon' => '👤'],
                                'priority_changed' => ['color' => '#e74c3c', 'icon' => '⚠️'],
                                'message_sent' => ['color' => '#16a085', 'icon' => '💬'],
                                'evidence_uploaded' => ['color' => '#f39c12', 'icon' => '📎'],
                                'note_added' => ['color' => '#95a5a6', 'icon' => '📋'],
                                'tag_added' => ['color' => '#27ae60', 'icon' => '🏷️'],
                                'tag_removed' => ['color' => '#c0392b', 'icon' => '🏷️'],
                            ];
                            ?>

                            <?php if (empty($timelineEvents)): ?>
                                <div style="position: relative; margin-bottom: 25px;">
                                    <div style="position: absolute; left: -27px; width: 12px; height: 12px; border-radius: 50%; background: #0D5249;"></div>
                                    <div style="font-size: 12px; color: #999; margin-bottom: 5px;"><?php echo formatDateUAE($report['created_at'], 'F d, Y H:i'); ?> (UAE)</div>
                                    <div style="font-weight: 600; color: #333;">Report Submitted</div>
                                    <div style="color: #666; font-size: 14px;">Report was created and submitted to the system</div>
                                </div>
                            <?php else: ?>
                                <?php foreach (array_reverse($timelineEvents) as $event): ?>
                                    <?php
                                    $style = $eventStyles[$event['event_type']] ?? ['color' => '#95a5a6', 'icon' => '📌'];
                                    ?>
                                    <div style="position: relative; margin-bottom: 25px;">
                                        <div style="position: absolute; left: -27px; width: 12px; height: 12px; border-radius: 50%; background: <?php echo $style['color']; ?>;"></div>
                                        <div style="font-size: 12px; color: #999; margin-bottom: 5px;">
                                            <?php echo formatDateUAE($event['created_at'], 'F d, Y H:i'); ?> (UAE)
                                        </div>
                                        <div style="font-weight: 600; color: #333;">
                                            <span style="margin-right: 5px;"><?php echo $style['icon']; ?></span>
                                            <?php echo htmlspecialchars($event['description']); ?>
                                        </div>
                                        <?php if (!empty($event['user_name'])): ?>
                                            <div style="color: #666; font-size: 13px; margin-top: 3px;">
                                                by <?php echo htmlspecialchars($event['user_name']); ?>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($event['old_value']) || !empty($event['new_value'])): ?>
                                            <div style="color: #666; font-size: 13px; margin-top: 5px; font-family: monospace;">
                                                <?php if (!empty($event['old_value'])): ?>
                                                    <span style="color: #e74c3c; text-decoration: line-through;"><?php echo htmlspecialchars($event['old_value']); ?></span>
                                                    →
                                                <?php endif; ?>
                                                <?php if (!empty($event['new_value'])): ?>
                                                    <span style="color: #27ae60; font-weight: 500;"><?php echo htmlspecialchars($event['new_value']); ?></span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div id="notes-tab" class="tab-content">
                        <h3 style="margin-bottom: 15px;">Internal Notes</h3>
                        <p style="color: #999; margin-bottom: 20px;">Add internal notes that are not visible to the reporter.</p>
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="add_note">
                            <input type="hidden" name="active_tab" value="notes">
                            <div class="form-group">
                                <textarea name="note" class="form-input" rows="4" placeholder="Type your internal note here..." required></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">Add Note</button>
                        </form>
                        <div style="margin-top: 30px;">
                            <h4 style="margin-bottom: 15px; color: #333;">Note History</h4>
                            <?php if (empty($notes)): ?>
                                <p style="color: #999; font-style: italic;">No internal notes yet.</p>
                            <?php else: ?>
                                <?php foreach ($notes as $note): ?>
                                    <div style="background: #f9f9f9; padding: 15px; border-radius: 8px; margin-bottom: 15px; border-left: 3px solid #0D5249;">
                                        <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                                            <span style="font-weight: 600; color: #0D5249;">
                                                <?php echo htmlspecialchars($note['user_name'] ?? 'System'); ?>
                                            </span>
                                            <span style="font-size: 12px; color: #999;">
                                                <?php echo formatDateUAE($note['created_at'], 'M d, Y H:i'); ?> (UAE)
                                            </span>
                                        </div>
                                        <div style="color: #333; line-height: 1.6;">
                                            <?php echo nl2br(htmlspecialchars($note['note'])); ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div id="actions-tab" class="tab-content" style="display: none;">
                        <h3 style="margin-bottom: 15px;">Update Status</h3>
                        <form method="POST" action="" style="margin-bottom: 30px;">
                            <input type="hidden" name="action" value="update_status">
                            <div class="form-group">
                                <label class="form-label">New Status</label>
                                <select name="status" class="form-input" required>
                                    <option value="pending" <?php echo $report['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="in_progress" <?php echo $report['status'] === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                    <option value="resolved" <?php echo $report['status'] === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                                    <option value="closed" <?php echo $report['status'] === 'closed' ? 'selected' : ''; ?>>Closed</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary">Update Status</button>
                        </form>

                        <h3 style="margin-bottom: 15px;">Assign Report</h3>
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="assign">
                            <div class="form-group">
                                <label class="form-label">Assign To</label>
                                <input type="number" name="user_id" class="form-input"
                                       placeholder="User ID" required>
                            </div>
                            <button type="submit" class="btn btn-primary">Assign</button>
                        </form>
                    </div>
                    </div>
                </div>

                <!-- Right Sidebar -->
                <div class="report-sidebar">
                    <div class="sidebar-section">
                        <h3 class="sidebar-title">Quick Actions</h3>
                        <button class="btn btn-primary" style="width: 100%; margin-bottom: 10px;" onclick="switchTab('messages')">Send Message</button>
                        <button class="btn btn-secondary" style="width: 100%; margin-bottom: 10px;" onclick="switchTab('evidence')">Upload Evidence</button>
                        <button class="btn btn-secondary" style="width: 100%;" onclick="exportPDF()">Download PDF</button>
                    </div>

                    <div class="sidebar-section">
                        <h3 class="sidebar-title">Priority</h3>
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="update_priority">
                            <div class="form-group">
                                <label class="form-label">Set Priority</label>
                                <?php
                                $currentPriority = $report['priority'] ?? 'medium';
                                $priorityColors = [
                                    'critical' => '#8b0000',
                                    'high' => '#e74c3c',
                                    'medium' => '#f39c12',
                                    'low' => '#27ae60'
                                ];
                                ?>
                                <select name="priority" class="form-input priority-select" onchange="this.form.submit()" data-priority="<?php echo strtolower($currentPriority); ?>">
                                    <option value="low" <?php echo strtolower($currentPriority) === 'low' ? 'selected' : ''; ?>>Low Priority</option>
                                    <option value="medium" <?php echo strtolower($currentPriority) === 'medium' ? 'selected' : ''; ?>>Medium Priority</option>
                                    <option value="high" <?php echo strtolower($currentPriority) === 'high' ? 'selected' : ''; ?>>High Priority</option>
                                    <option value="critical" <?php echo strtolower($currentPriority) === 'critical' ? 'selected' : ''; ?>>Critical Priority</option>
                                </select>
                            </div>
                        </form>
                    </div>

                    <div class="sidebar-section">
                        <h3 class="sidebar-title">Assignment</h3>
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="assign">
                            <div class="form-group">
                                <label class="form-label">Assigned To</label>
                                <select name="user_id" class="form-input" onchange="this.form.submit()">
                                    <option value="">Unassigned</option>
                                    <?php foreach ($allUsers as $user): ?>
                                        <option value="<?php echo $user['id']; ?>" <?php echo ($report['assigned_to'] ?? null) == $user['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($user['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </form>
                    </div>

                    <div class="sidebar-section">
                        <h3 class="sidebar-title">Status</h3>
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="update_status">
                            <div class="form-group">
                                <label class="form-label">Current Status</label>
                                <select name="status" class="form-input" onchange="this.form.submit()">
                                    <option value="pending" <?php echo $report['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="in_progress" <?php echo $report['status'] === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                    <option value="resolved" <?php echo $report['status'] === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                                    <option value="closed" <?php echo $report['status'] === 'closed' ? 'selected' : ''; ?>>Closed</option>
                                </select>
                            </div>
                        </form>
                    </div>

                    <div class="sidebar-section">
                        <h3 class="sidebar-title">Tags</h3>
                        <div class="form-group">
                            <label class="form-label">Current Tags</label>
                            <div id="report-tags" style="margin-bottom: var(--space-base);">
                                <?php if (!empty($report['tags'])): ?>
                                    <?php foreach ($report['tags'] as $tag): ?>
                                        <span class="tag" style="background-color: <?php echo htmlspecialchars($tag['color']); ?>20; color: <?php echo htmlspecialchars($tag['color']); ?>;">
                                            <?php echo htmlspecialchars($tag['name']); ?>
                                            <span class="tag-remove" onclick="removeTag(<?php echo $tag['id']; ?>)" title="Remove tag">×</span>
                                        </span>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p style="color: hsl(var(--muted-foreground)); font-size: var(--text-sm); margin: 0;">No tags assigned</p>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Add tag form -->
                        <form onsubmit="event.preventDefault(); addTag(); return false;">
                            <div class="form-group">
                                <label class="form-label">Add New Tag</label>
                                <select id="tag-selector" class="form-input" style="margin-bottom: var(--space-sm);">
                                    <option value="">Select a tag...</option>
                                    <?php
                                    $assignedTagIds = array_column($report['tags'], 'id');
                                    foreach ($allTags as $tag):
                                        if (!in_array($tag['id'], $assignedTagIds)):
                                    ?>
                                        <option value="<?php echo $tag['id']; ?>" data-color="<?php echo htmlspecialchars($tag['color']); ?>">
                                            <?php echo htmlspecialchars($tag['name']); ?>
                                        </option>
                                    <?php
                                        endif;
                                    endforeach;
                                    ?>
                                    <option value="create_new" style="font-weight: var(--weight-semibold); color: hsl(var(--primary));">+ Create New Tag</option>
                                </select>
                                <button type="submit" class="btn btn-primary" style="width: 100%;">
                                    Add Tag
                                </button>
                            </div>
                        </form>

                        <div style="margin-top: var(--space-base); padding-top: var(--space-base); border-top: 1px solid hsl(var(--border));">
                            <a href="/pages/tags-management.php" class="btn btn-secondary" style="width: 100%; text-decoration: none; display: block; text-align: center; font-size: var(--text-sm);">
                                Manage All Tags
                            </a>
                        </div>
                    </div>

                    <div class="sidebar-section">
                        <h3 class="sidebar-title">Related Cases</h3>
                        <div style="font-size: 13px; color: #666;">
                            <p style="color: #999; font-style: italic;">No related cases found</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000; align-items: center; justify-content: center;">
        <div style="background: white; border-radius: 12px; padding: 30px; max-width: 450px; width: 90%; box-shadow: 0 10px 40px rgba(0,0,0,0.3);">
            <h3 style="margin: 0 0 15px 0; color: #333; font-size: 20px; font-weight: 600;">Delete File</h3>
            <p style="margin: 0 0 25px 0; color: #666; line-height: 1.6;">Are you sure you want to delete this file? This action cannot be undone.</p>
            <div style="display: flex; gap: 12px; justify-content: flex-end;">
                <button onclick="closeDeleteModal()" class="btn btn-secondary" style="padding: 10px 24px;">Cancel</button>
                <button onclick="confirmDelete()" class="btn" style="padding: 10px 24px; background: #ef4444; border-color: #ef4444; color: white;">Delete</button>
            </div>
        </div>
    </div>

    <script>
        // switchTab function is now defined inline near the tabs HTML

        function addTag() {
            const selector = document.getElementById('tag-selector');
            const tagId = selector.value;

            if (!tagId) {
                alert('Please select a tag to add');
                return;
            }

            // Check if user wants to create a new tag
            if (tagId === 'create_new') {
                // Redirect to tags management page
                window.location.href = '/pages/tags-management.php';
                return;
            }

            // Create a form and submit it
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '';

            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'add_tag';
            form.appendChild(actionInput);

            const tagInput = document.createElement('input');
            tagInput.type = 'hidden';
            tagInput.name = 'tag_id';
            tagInput.value = tagId;
            form.appendChild(tagInput);

            document.body.appendChild(form);
            form.submit();
        }

        function removeTag(tagId) {
            if (!confirm('Are you sure you want to remove this tag?')) {
                return;
            }

            // Create a form and submit it
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = '';

            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'remove_tag';
            form.appendChild(actionInput);

            const tagInput = document.createElement('input');
            tagInput.type = 'hidden';
            tagInput.name = 'tag_id';
            tagInput.value = tagId;
            form.appendChild(tagInput);

            document.body.appendChild(form);
            form.submit();
        }

        // File size formatter
        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
        }

        // Handle file selection
        const fileInput = document.getElementById('evidenceFile');
        const dropZone = document.getElementById('dropZone');
        const dropZoneLabel = document.getElementById('dropZoneLabel');
        const dropZoneContent = document.getElementById('dropZoneContent');
        const filePreview = document.getElementById('filePreview');

        fileInput?.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const fileNameEl = document.getElementById('fileName');
                const fileSizeEl = document.getElementById('fileSize');
                if (fileNameEl) fileNameEl.textContent = file.name;
                if (fileSizeEl) fileSizeEl.textContent = formatFileSize(file.size);
                dropZoneContent.style.display = 'none';
                filePreview.style.display = 'block';
                dropZoneLabel.style.borderColor = 'hsl(var(--primary))';
                dropZoneLabel.style.background = 'hsl(var(--secondary))';
            }
        });

        // Clear file
        window.clearFile = function() {
            fileInput.value = '';
            dropZoneContent.style.display = 'block';
            filePreview.style.display = 'none';
            dropZoneLabel.style.borderColor = 'hsl(var(--primary))';
            dropZoneLabel.style.background = 'white';
        };

        // Drag and drop handlers
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            dropZone?.addEventListener(eventName, preventDefaults, false);
        });

        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }

        ['dragenter', 'dragover'].forEach(eventName => {
            dropZone?.addEventListener(eventName, function() {
                dropZoneLabel.style.borderColor = 'hsl(var(--accent))';
                dropZoneLabel.style.background = 'hsl(var(--secondary))';
                dropZoneLabel.style.transform = 'scale(1.02)';
            });
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropZone?.addEventListener(eventName, function() {
                dropZoneLabel.style.borderColor = 'hsl(var(--primary))';
                dropZoneLabel.style.background = 'white';
                dropZoneLabel.style.transform = 'scale(1)';
            });
        });

        dropZone?.addEventListener('drop', function(e) {
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                fileInput.files = files;
                fileInput.dispatchEvent(new Event('change'));
            }
        });

        // Handle evidence file upload
        document.getElementById('evidenceUploadForm')?.addEventListener('submit', async function(e) {
            e.preventDefault();

            const fileInput = document.getElementById('evidenceFile');
            const file = fileInput.files[0];

            if (!file) {
                showUploadMessage('Please select a file', 'error');
                return;
            }

            // Check file size (10MB limit)
            if (file.size > 10 * 1024 * 1024) {
                showUploadMessage('File size exceeds 10MB limit', 'error');
                return;
            }

            const formData = new FormData(this);
            const uploadBtn = document.getElementById('uploadBtn');
            const uploadText = document.getElementById('uploadText');
            const uploadSpinner = document.getElementById('uploadSpinner');

            try {
                uploadBtn.disabled = true;
                uploadText.style.display = 'none';
                uploadSpinner.style.display = 'inline';

                const response = await fetch('/api/files/upload.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    showUploadMessage('File uploaded successfully!', 'success');
                    setTimeout(() => {
                        const reportId = <?php echo json_encode($reportId); ?>;
                        window.location.href = '/pages/report-details.php?id=' + reportId + '&tab=evidence';
                    }, 1500);
                } else {
                    showUploadMessage('Upload failed: ' + (result.error?.message || 'Unknown error'), 'error');
                }
            } catch (error) {
                showUploadMessage('Upload failed: ' + error.message, 'error');
            } finally {
                uploadBtn.disabled = false;
                uploadText.style.display = 'inline';
                uploadSpinner.style.display = 'none';
            }
        });

        function showUploadMessage(message, type) {
            const messageDiv = document.getElementById('uploadMessage');
            messageDiv.innerHTML = `<div style="padding: 12px; border-radius: 6px; background: ${type === 'success' ? '#d4edda' : '#f8d7da'}; color: ${type === 'success' ? '#155724' : '#721c24'}; border: 1px solid ${type === 'success' ? '#c3e6cb' : '#f5c6cb'};">${message}</div>`;

            if (type === 'success') {
                setTimeout(() => {
                    messageDiv.innerHTML = '';
                }, 3000);
            }
        }

        let fileToDelete = null;

        function deleteEvidence(fileId) {
            fileToDelete = fileId;
            const modal = document.getElementById('deleteModal');
            modal.style.display = 'flex';
        }

        function closeDeleteModal() {
            const modal = document.getElementById('deleteModal');
            modal.style.display = 'none';
            fileToDelete = null;
        }

        async function confirmDelete() {
            if (!fileToDelete) return;

            const modal = document.getElementById('deleteModal');
            modal.style.display = 'none';

            try {
                const response = await fetch('/api/files/delete.php?id=' + fileToDelete, {
                    method: 'POST'
                });

                const result = await response.json();

                if (result.success) {
                    // Reload and stay on evidence tab
                    const reportId = <?php echo json_encode($reportId); ?>;
                    window.location.href = '/pages/report-details.php?id=' + reportId + '&tab=evidence';
                } else {
                    alert('Delete failed: ' + (result.error?.message || 'Unknown error'));
                }
            } catch (error) {
                alert('Delete failed: ' + error.message);
            } finally {
                fileToDelete = null;
            }
        }

        function exportPDF() {
            // Open download preparation page
            const reportId = <?php echo json_encode($reportId); ?>;
            window.open('/pages/download-pdf.php?id=' + encodeURIComponent(reportId), '_blank');
        }

        // Restore active tab from URL parameter on page load
        window.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const activeTab = urlParams.get('tab');

            if (activeTab) {
                // Small delay to ensure DOM is fully loaded
                setTimeout(function() {
                    switchTab(activeTab);
                }, 100);
            }

            // Handle multiple compliance message attachment uploads
            const complianceAttachmentInput = document.getElementById('complianceMessageAttachment');
            const complianceAttachmentFileIdsInput = document.getElementById('complianceAttachmentFileIds');
            const complianceAttachmentStatus = document.getElementById('complianceAttachmentStatus');
            const complianceAttachmentPreview = document.getElementById('complianceAttachmentPreview');

            // Store uploaded file IDs
            let complianceUploadedFileIds = [];

            if (complianceAttachmentInput) {
                complianceAttachmentInput.addEventListener('change', async function(e) {
                    const files = Array.from(this.files);
                    if (files.length === 0) return;

                    // Validate each file size (10MB)
                    for (let file of files) {
                        if (file.size > 10 * 1024 * 1024) {
                            complianceAttachmentStatus.innerHTML = '<div style="color: #ef4444; font-size: 13px;">❌ File "' + file.name + '" exceeds 10MB limit</div>';
                            this.value = '';
                            return;
                        }
                    }

                    // Show uploading status
                    complianceAttachmentStatus.innerHTML = '<div style="color: #A12B2A; font-size: 13px;">⏳ Uploading ' + files.length + ' file(s)...</div>';

                    // Upload each file
                    let successCount = 0;
                    for (let file of files) {
                        try {
                            const formData = new FormData();
                            formData.append('file', file);
                            formData.append('file_type', 'message_attachment');
                            formData.append('report_id', <?php echo json_encode($reportId); ?>);
                            formData.append('report_number', '<?php echo htmlspecialchars($report['report_number'] ?? ''); ?>');

                            const response = await fetch('/api/files/upload.php', {
                                method: 'POST',
                                body: formData
                            });

                            const result = await response.json();

                            if (result.success && result.data) {
                                // Store file ID
                                complianceUploadedFileIds.push({
                                    id: result.data.id,
                                    name: file.name,
                                    size: file.size
                                });
                                successCount++;
                            } else {
                                throw new Error(result.error?.message || 'Upload failed');
                            }
                        } catch (error) {
                            console.error('Upload error for ' + file.name + ':', error);
                            complianceAttachmentStatus.innerHTML = '<div style="color: #ef4444; font-size: 13px;">❌ Failed to upload "' + file.name + '": ' + error.message + '</div>';
                        }
                    }

                    // Update hidden input with all file IDs
                    complianceAttachmentFileIdsInput.value = complianceUploadedFileIds.map(f => f.id).join(',');

                    // Show success
                    if (successCount > 0) {
                        complianceAttachmentStatus.innerHTML = '<div style="color: #A12B2A; font-size: 13px;">✅ ' + successCount + ' file(s) uploaded successfully</div>';
                        renderComplianceAttachmentPreviews();
                    }

                    // Clear input so user can add more files
                    this.value = '';
                });
            }

            // Render compliance attachment previews
            function renderComplianceAttachmentPreviews() {
                if (complianceUploadedFileIds.length === 0) {
                    complianceAttachmentPreview.innerHTML = '';
                    return;
                }

                let html = '<div style="display: flex; flex-direction: column; gap: 8px;">';
                complianceUploadedFileIds.forEach((file, index) => {
                    const sizeKB = (file.size / 1024).toFixed(2);
                    html += `
                        <div style="padding: 12px; background: #f9f9f9; border-radius: 6px; border: 1px solid #e0e0e0; display: flex; align-items: center; gap: 12px;">
                            <span style="font-size: 20px;">📎</span>
                            <div style="flex: 1;">
                                <div style="font-weight: 500; font-size: 13px; color: #333;">${file.name}</div>
                                <div style="font-size: 11px; color: #666;">${sizeKB} KB</div>
                            </div>
                            <button type="button" onclick="removeComplianceAttachment(${index})" style="padding: 4px 12px; font-size: 12px; background: #ef4444; color: white; border: none; border-radius: 4px; cursor: pointer;">Remove</button>
                        </div>
                    `;
                });
                html += '</div>';
                complianceAttachmentPreview.innerHTML = html;
            }
        });

        // Remove specific compliance attachment
        function removeComplianceAttachment(index) {
            if (index === undefined) {
                // Remove all
                complianceUploadedFileIds = [];
            } else {
                // Remove specific file
                complianceUploadedFileIds.splice(index, 1);
            }

            // Update hidden input
            document.getElementById('complianceAttachmentFileIds').value = complianceUploadedFileIds.map(f => f.id).join(',');

            // Update preview
            renderComplianceAttachmentPreviews();

            // Clear status if no files
            if (complianceUploadedFileIds.length === 0) {
                document.getElementById('complianceAttachmentStatus').innerHTML = '';
            } else {
                document.getElementById('complianceAttachmentStatus').innerHTML = '<div style="color: #A12B2A; font-size: 13px;">✅ ' + complianceUploadedFileIds.length + ' file(s) attached</div>';
            }
        }
    </script>
</body>
</html>
