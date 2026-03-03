<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api.php';

if (!isset($_SESSION['access_token']) || !isset($_SESSION['report_number'])) {
    header('Location: /pages/login.php');
    exit;
}

// Force LTR layout for this page
$_SESSION['temp_force_ltr'] = true;

$report = getReport($_SESSION['report_number'], $_SESSION['access_token']);
$reportData = ($report && isset($report['success']) && $report['success']) ? ($report['data']['report'] ?? $report['data']) : null;

$pageTitle = 'Report Details - ' . PLATFORM_NAME;
?>

<?php include __DIR__ . '/../../includes/header.php'; ?>

<div style="min-height: 100vh; background: hsl(var(--muted)); padding: var(--space-2xl) var(--space-base);">
    <div style="max-width: 900px; margin: 0 auto;">
        <!-- Header -->
        <div style="margin-bottom: var(--space-2xl);">
            <div style="display: flex; align-items: center; gap: var(--space-base); margin-bottom: var(--space-base);">
                <a href="/pages/dashboard.php" style="
                    display: inline-flex;
                    align-items: center;
                    gap: 8px;
                    padding: 10px 20px;
                    background: #A12B2A;
                    border: none;
                    border-radius: 12px;
                    text-decoration: none;
                    font-size: 14px;
                    font-weight: 700;
                    color: white;
                    transition: all 0.3s ease;
                    box-shadow: 0 10px 24px rgba(161, 43, 42, 0.25);
                " onmouseover="this.style.background='#8A2524'; this.style.transform='translateY(-2px)'; this.style.boxShadow='0 15px 30px rgba(161, 43, 42, 0.35)';" onmouseout="this.style.background='#A12B2A'; this.style.transform='translateY(0)'; this.style.boxShadow='0 10px 24px rgba(161, 43, 42, 0.25)';">
                    ← Back to Dashboard
                </a>
            </div>
            <h1 style="font-size: var(--text-3xl); font-weight: var(--weight-bold); color: hsl(var(--foreground)); margin-bottom: var(--space-xs);">
                Report Submission Details
            </h1>
            <p style="color: hsl(var(--muted-foreground)); font-size: var(--text-base);">
                Report Number: <span style="font-family: monospace; font-weight: var(--weight-semibold); color: hsl(var(--primary));"><?php echo htmlspecialchars($_SESSION['report_number']); ?></span>
            </p>
        </div>

        <?php if ($reportData): ?>
            <!-- Report Information -->
            <div class="card" style="margin-bottom: var(--space-lg);">
                <h2 style="font-size: var(--text-xl); font-weight: var(--weight-semibold); color: hsl(var(--foreground)); margin-bottom: var(--space-lg);">
                    Report Information
                </h2>

                <div style="display: grid; gap: var(--space-base);">
                    <div style="display: grid; grid-template-columns: 200px 1fr; gap: var(--space-base); padding: 15px; background: #f9f9f9; border-radius: 8px;">
                        <div style="font-weight: 600; color: #333;">Report Number:</div>
                        <div style="font-family: monospace; font-weight: 700; color: hsl(var(--primary)); font-size: 20px; letter-spacing: 1px;">
                            <?php echo htmlspecialchars($reportData['report_number']); ?>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 200px 1fr; gap: var(--space-base); padding: 15px; background: #f9f9f9; border-radius: 8px;">
                        <div style="font-weight: 600; color: #333;">Status:</div>
                        <div>
                            <span style="padding: var(--space-xs) var(--space-base); background: hsla(200, 98%, 45%, 0.1); color: hsl(200, 98%, 45%); border-radius: var(--radius-lg); font-size: var(--text-sm); font-weight: var(--weight-semibold);">
                                <?php echo ucfirst(str_replace('_', ' ', $reportData['status'])); ?>
                            </span>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 200px 1fr; gap: var(--space-base); padding: 15px; background: #f9f9f9; border-radius: 8px;">
                        <div style="font-weight: 600; color: #333;">Submitted On:</div>
                        <div style="color: #666;"><?php
                            $date = new DateTime($reportData['created_at']);
                            $date->setTimezone(new DateTimeZone('Asia/Dubai'));
                            echo $date->format('F j, Y \a\t g:i A');
                        ?> (UAE Time)</div>
                    </div>

                    <div style="display: grid; grid-template-columns: 200px 1fr; gap: var(--space-base); padding: 15px; background: #f9f9f9; border-radius: 8px;">
                        <div style="font-weight: 600; color: #333;">Priority:</div>
                        <div style="font-weight: var(--weight-semibold); color: <?php echo $reportData['priority'] === 'high' ? 'hsl(var(--destructive))' : ($reportData['priority'] === 'medium' ? 'hsl(var(--warning))' : 'hsl(var(--muted-foreground))'); ?>;">
                            <?php echo ucfirst($reportData['priority'] ?? 'Medium'); ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Submission Answers -->
            <?php if (isset($reportData['answers']) && !empty($reportData['answers'])): ?>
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

            function getFileDetailsForUser($fileId) {
                $apiUrl = FILE_SERVICE_URL . '/api/files/' . $fileId;
                $token = $_SESSION['access_token'] ?? '';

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
            ?>
            <div class="card">
                <h2 style="font-size: var(--text-xl); font-weight: var(--weight-semibold); color: hsl(var(--foreground)); margin-bottom: var(--space-lg);">
                    Your Responses
                </h2>

                <div style="display: flex; flex-direction: column; gap: var(--space-lg);">
                    <?php foreach ($reportData['answers'] as $answer): ?>
                        <div style="margin-bottom: 20px; padding: 15px; background: #f9f9f9; border-radius: 8px; border-left: 3px solid hsl(var(--primary));">
                            <div style="font-weight: 600; color: #333; margin-bottom: 8px;">
                                <?php
                                // Get the question label - try different field names
                                $questionLabel = $answer['question_label'] ?? $answer['question_key'] ?? 'Question';
                                // Clean up the question key to make it readable
                                $questionLabel = str_replace('_', ' ', $questionLabel);
                                $questionLabel = preg_replace('/^s\d+\s+q\d+\s+/', '', $questionLabel);
                                $questionLabel = ucfirst(trim($questionLabel));
                                echo htmlspecialchars($questionLabel);
                                ?>
                            </div>
                            <div style="color: #666; line-height: 1.6;">
                                <?php
                                // Get the answer text - try different field names
                                $answerText = $answer['answer_text'] ?? $answer['answer'] ?? $answer['answer_value'] ?? '';

                                if (empty($answerText)) {
                                    echo '<em style="color: hsl(var(--muted-foreground));">No answer provided</em>';
                                } elseif (isFileReference($answerText)) {
                                    // Single file upload
                                    $fileId = getFileIdFromAnswer($answerText);
                                    $fileDetails = getFileDetailsForUser($fileId);
                                    if ($fileDetails):
                                    ?>
                                        <div style="display: flex; align-items: center; gap: 16px; padding: 12px; background: #f9fafb; border-radius: 8px; border: 1px solid #e5e7eb; margin-top: 8px;">
                                            <span style="font-size: 24px;">📎</span>
                                            <div style="flex: 1;">
                                                <div style="font-weight: 400; color: #1f2937; font-size: 14px;">
                                                    <?php echo htmlspecialchars($fileDetails['original_name']); ?>
                                                </div>
                                                <div style="color: #6b7280; font-size: 12px;">
                                                    <?php echo number_format($fileDetails['file_size'] / 1024, 2); ?> KB
                                                </div>
                                            </div>
                                            <div style="display: flex; gap: 8px;">
                                                <a href="/view-file.php?id=<?php echo $fileId; ?>" target="_blank" style="padding: 6px 12px; font-size: 12px; font-weight: 700; border-radius: 6px; text-decoration: none; background: #A12B2A; color: white;">View</a>
                                                <a href="/download-file.php?id=<?php echo $fileId; ?>" style="padding: 6px 12px; font-size: 12px; font-weight: 700; border-radius: 6px; text-decoration: none; background: #F1F5F9; color: #A12B2A; border: 1px solid #ABB8C3;">Download</a>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <em style="color: #999;">File not found</em>
                                    <?php endif;
                                } elseif (isMultipleFileReferences($answerText)) {
                                    // Multiple file uploads
                                    $fileIds = getFileIdsFromAnswer($answerText);
                                    foreach ($fileIds as $fileId):
                                        $fileDetails = getFileDetailsForUser($fileId);
                                        if ($fileDetails):
                                    ?>
                                        <div style="display: flex; align-items: center; gap: 16px; padding: 12px; background: #f9fafb; border-radius: 8px; border: 1px solid #e5e7eb; margin-top: 8px;">
                                            <span style="font-size: 24px;">📎</span>
                                            <div style="flex: 1;">
                                                <div style="font-weight: 400; color: #1f2937; font-size: 14px;">
                                                    <?php echo htmlspecialchars($fileDetails['original_name']); ?>
                                                </div>
                                                <div style="color: #6b7280; font-size: 12px;">
                                                    <?php echo number_format($fileDetails['file_size'] / 1024, 2); ?> KB
                                                </div>
                                            </div>
                                            <div style="display: flex; gap: 8px;">
                                                <a href="/view-file.php?id=<?php echo $fileId; ?>" target="_blank" style="padding: 6px 12px; font-size: 12px; font-weight: 700; border-radius: 6px; text-decoration: none; background: #A12B2A; color: white;">View</a>
                                                <a href="/download-file.php?id=<?php echo $fileId; ?>" style="padding: 6px 12px; font-size: 12px; font-weight: 700; border-radius: 6px; text-decoration: none; background: #F1F5F9; color: #A12B2A; border: 1px solid #ABB8C3;">Download</a>
                                            </div>
                                        </div>
                                    <?php
                                        endif;
                                    endforeach;
                                } else {
                                    // Regular text answer
                                    echo nl2br(htmlspecialchars($answerText));
                                }
                                ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

        <?php else: ?>
            <div class="card">
                <div style="text-align: center; padding: var(--space-2xl);">
                    <div style="font-size: var(--text-4xl); margin-bottom: var(--space-base);">⚠️</div>
                    <div style="color: hsl(var(--destructive)); margin-bottom: var(--space-base); font-weight: var(--weight-medium);">
                        Unable to load report details
                    </div>
                    <p style="color: hsl(var(--muted-foreground)); margin-bottom: var(--space-lg);">
                        Please try again later or contact support if the problem persists.
                    </p>
                    <a href="/pages/dashboard.php" class="btn btn-primary">
                        Back to Dashboard
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
/* Mobile Responsive Styles for File Attachments */
@media (max-width: 768px) {
    /* File display container - stack vertically on mobile */
    div[style*="display: flex"][style*="gap: 16px"][style*="background: #f9fafb"] {
        flex-direction: column !important;
        align-items: flex-start !important;
        gap: 12px !important;
    }

    /* File info section - full width */
    div[style*="display: flex"][style*="gap: 16px"][style*="background: #f9fafb"] > div[style*="flex: 1"] {
        width: 100%;
    }

    /* Button container - full width and stack buttons */
    div[style*="display: flex"][style*="gap: 16px"][style*="background: #f9fafb"] > div[style*="display: flex"][style*="gap: 8px"] {
        width: 100% !important;
        flex-direction: column !important;
        gap: 8px !important;
    }

    /* Buttons - full width on mobile */
    div[style*="display: flex"][style*="gap: 16px"][style*="background: #f9fafb"] a {
        display: block !important;
        text-align: center !important;
        width: 100% !important;
    }

    /* Report Information section - better mobile spacing */
    div[style*="display: grid"][style*="grid-template-columns: 200px 1fr"] {
        grid-template-columns: 1fr !important;
        gap: 8px !important;
    }

    /* Your Responses section - better padding on mobile */
    div[style*="padding: 15px"][style*="background: #f9f9f9"] {
        padding: 12px !important;
    }
}

@media (max-width: 480px) {
    /* Even tighter spacing on small mobile */
    div[style*="display: flex"][style*="gap: 16px"][style*="background: #f9fafb"] {
        padding: 10px !important;
        gap: 10px !important;
    }

    /* Smaller buttons on small screens */
    div[style*="display: flex"][style*="gap: 16px"][style*="background: #f9fafb"] a {
        padding: 8px 12px !important;
        font-size: 13px !important;
    }
}
</style>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
