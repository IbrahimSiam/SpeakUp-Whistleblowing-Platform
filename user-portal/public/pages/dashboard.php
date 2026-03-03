<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api.php';

if (!isset($_SESSION['access_token']) || !isset($_SESSION['report_number'])) {
    header('Location: /pages/login.php');
    exit;
}

// Helper function to format dates in UAE timezone
function formatDateUAE($dateString, $format = 'F j, Y \a\t g:i A') {
    $date = new DateTime($dateString);
    $date->setTimezone(new DateTimeZone('Asia/Dubai'));
    return $date->format($format);
}

// Force LTR layout for this page
$_SESSION['temp_force_ltr'] = true;

$report = getReport($_SESSION['report_number'], $_SESSION['access_token']);

// Get report data
$reportData = null;
$reportId = null;
if ($report && isset($report['success']) && $report['success']) {
    $reportData = $report['data']['report'] ?? $report['data'] ?? null;
    $reportId = $reportData['id'] ?? null;
}

// Handle message submission
$messageSuccess = false;
$messageError = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['message']) && $reportId) {
    // Handle multiple file IDs
    $attachmentFileIds = !empty($_POST['attachment_file_ids']) ? $_POST['attachment_file_ids'] : null;

    // If we have multiple file IDs, send them as comma-separated string
    // Otherwise fall back to single file ID for backward compatibility
    if (empty($attachmentFileIds) && !empty($_POST['attachment_file_id'])) {
        $attachmentFileIds = $_POST['attachment_file_id'];
    }

    $result = sendMessage($reportId, $_POST['message'], $_SESSION['access_token'], $attachmentFileIds);
    if ($result && isset($result['success']) && $result['success']) {
        $messageSuccess = true;
        // Redirect to prevent resubmission
        header('Location: /pages/dashboard.php?msg=sent');
        exit;
    } else {
        $messageError = $result['error']['message'] ?? 'Failed to send message';
    }
}

// Check for success message from redirect
$showMessageSent = isset($_GET['msg']) && $_GET['msg'] === 'sent';

// Get messages using report_id
$messages = null;
if ($reportId) {
    $messages = getMessages($reportId, $_SESSION['access_token']);
} else {
    $messages = ['success' => false, 'data' => []];
}

// Debug logging
if (!$report || !isset($report['success']) || !$report['success']) {
    error_log("Report fetch failed: " . json_encode($report));
    error_log("Token: " . substr($_SESSION['access_token'], 0, 50) . "...");
    error_log("Report Number: " . $_SESSION['report_number']);

    // Try to decode the token to see what's in it
    $tokenParts = explode('.', $_SESSION['access_token']);
    if (count($tokenParts) === 3) {
        $payload = json_decode(base64_decode($tokenParts[1]), true);
        error_log("Token payload: " . json_encode($payload));
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    $result = sendMessage($_SESSION['report_number'], $_POST['message'], $_SESSION['access_token']);
    header('Location: /pages/dashboard.php');
    exit;
}

// Helper function to get status color
function getStatusColor($status) {
    switch (strtolower($status)) {
        case 'new':
        case 'pending':
            return ['bg' => 'hsla(32, 95%, 51%, 0.1)', 'text' => 'hsl(32, 95%, 51%)'];
        case 'in_progress':
        case 'investigating':
            return ['bg' => 'hsla(200, 98%, 45%, 0.1)', 'text' => 'hsl(200, 98%, 45%)'];
        case 'resolved':
        case 'closed':
            return ['bg' => 'hsla(147, 62%, 47%, 0.1)', 'text' => 'hsl(147, 62%, 47%)'];
        default:
            return ['bg' => 'hsla(215, 16%, 47%, 0.1)', 'text' => 'hsl(215, 16%, 47%)'];
    }
}

$pageTitle = 'My Report - ' . PLATFORM_NAME;
?>

<?php include __DIR__ . '/../../includes/header.php'; ?>

<div style="min-height: 100vh; background: hsl(var(--muted)); padding: var(--space-2xl) var(--space-base);">
    <div style="max-width: 1200px; margin: 0 auto;">
        <!-- Header -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--space-2xl);">
            <div>
                <h1 style="font-size: var(--text-3xl); font-weight: var(--weight-bold); color: hsl(var(--foreground)); margin-bottom: var(--space-xs);">
                    My Report
                </h1>
                <p style="color: hsl(var(--muted-foreground)); font-size: var(--text-base);">
                    Report Number: <span style="font-family: monospace; font-weight: var(--weight-semibold); color: hsl(var(--primary));"><?php echo htmlspecialchars($_SESSION['report_number']); ?></span>
                </p>
            </div>
            <a href="/pages/logout.php" class="btn btn-secondary" style="width: auto; padding: 0 var(--space-lg);">
                Sign Out
            </a>
        </div>

        <div id="dashboard-layout" style="display: grid; grid-template-columns: 2fr 1fr; gap: var(--space-lg);">
            <!-- Main Content -->
            <div id="main-content" style="display: flex; flex-direction: column; gap: var(--space-lg);">

                <!-- Report Status Card -->
                <div class="card">
                    <h2 style="font-size: var(--text-xl); font-weight: var(--weight-semibold); color: hsl(var(--foreground)); margin-bottom: var(--space-lg);">
                        Report Status
                    </h2>

                    <?php if ($report && isset($report['success']) && $report['success']): ?>
                        <?php
                        $status = $reportData['status'] ?? 'pending';
                        $statusColors = getStatusColor($status);
                        ?>

                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: var(--space-lg); margin-bottom: var(--space-lg);">
                            <!-- Status Badge -->
                            <div>
                                <div style="font-size: var(--text-xs); color: hsl(var(--muted-foreground)); margin-bottom: var(--space-sm); text-transform: uppercase; font-weight: var(--weight-medium); letter-spacing: 0.05em;">
                                    Current Status
                                </div>
                                <div style="display: inline-flex; align-items: center; padding: var(--space-sm) var(--space-base); background: <?php echo $statusColors['bg']; ?>; color: <?php echo $statusColors['text']; ?>; border-radius: var(--radius-lg); font-size: var(--text-sm); font-weight: var(--weight-semibold);">
                                    <?php echo ucfirst(str_replace('_', ' ', $status)); ?>
                                </div>
                            </div>

                            <!-- Submitted Date -->
                            <div>
                                <div style="font-size: var(--text-xs); color: hsl(var(--muted-foreground)); margin-bottom: var(--space-sm); text-transform: uppercase; font-weight: var(--weight-medium); letter-spacing: 0.05em;">
                                    Submitted On
                                </div>
                                <div style="font-size: var(--text-base); font-weight: var(--weight-medium); color: hsl(var(--foreground));">
                                    <?php echo formatDateUAE($reportData['created_at'], 'F j, Y'); ?>
                                </div>
                                <div style="font-size: var(--text-sm); color: hsl(var(--muted-foreground));">
                                    <?php echo formatDateUAE($reportData['created_at'], 'g:i A'); ?> (UAE)
                                </div>
                            </div>

                            <!-- Last Updated -->
                            <div>
                                <div style="font-size: var(--text-xs); color: hsl(var(--muted-foreground)); margin-bottom: var(--space-sm); text-transform: uppercase; font-weight: var(--weight-medium); letter-spacing: 0.05em;">
                                    Last Updated
                                </div>
                                <div style="font-size: var(--text-base); font-weight: var(--weight-medium); color: hsl(var(--foreground));">
                                    <?php echo formatDateUAE($reportData['updated_at'], 'F j, Y'); ?>
                                </div>
                                <div style="font-size: var(--text-sm); color: hsl(var(--muted-foreground));">
                                    <?php echo formatDateUAE($reportData['updated_at'], 'g:i A'); ?> (UAE)
                                </div>
                            </div>
                        </div>

                        <?php if (isset($report['data']['assigned_to_name'])): ?>
                        <div style="padding: var(--space-base); background: hsl(var(--secondary)); border-radius: var(--radius-lg); border-left: 4px solid hsl(var(--primary));">
                            <div style="font-size: var(--text-sm); color: hsl(var(--muted-foreground)); margin-bottom: var(--space-xs);">
                                Assigned to
                            </div>
                            <div style="font-size: var(--text-base); font-weight: var(--weight-medium); color: hsl(var(--foreground));">
                                <?php echo htmlspecialchars($report['data']['assigned_to_name']); ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div style="text-align: center; padding: var(--space-2xl);">
                            <div style="color: hsl(var(--destructive)); margin-bottom: var(--space-base);">
                                Unable to load report details. Please try again later.
                            </div>
                            <?php if (isset($report['error'])): ?>
                                <div style="padding: var(--space-base); background: hsla(var(--destructive) / 0.1); border-radius: var(--radius-lg); font-size: var(--text-sm); color: hsl(var(--destructive)); margin-bottom: var(--space-base);">
                                    <strong>Error:</strong> <?php echo htmlspecialchars($report['error']['message'] ?? 'Unknown error'); ?>
                                </div>
                                <details style="font-size: var(--text-xs); color: hsl(var(--muted-foreground));">
                                    <summary style="cursor: pointer; margin-bottom: var(--space-sm);">Debug Information</summary>
                                    <pre style="background: hsl(var(--muted)); padding: var(--space-sm); border-radius: var(--radius-base); overflow-x: auto;"><?php echo htmlspecialchars(json_encode($report, JSON_PRETTY_PRINT)); ?></pre>
                                </details>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Messages & Communication -->
                <div class="card">
                    <h2 style="font-size: var(--text-xl); font-weight: var(--weight-semibold); color: hsl(var(--foreground)); margin-bottom: var(--space-lg);">
                        Communication
                    </h2>

                    <!-- Messages List -->
                    <div id="messages-container" style="max-height: 500px; overflow-y: auto; margin-bottom: var(--space-lg); padding: var(--space-sm); padding-bottom: var(--space-base);">
                        <?php if ($messages && isset($messages['success']) && $messages['success'] && !empty($messages['data']['messages'])): ?>
                            <?php foreach ($messages['data']['messages'] as $msg): ?>
                                <?php
                                $isReporter = $msg['sender_type'] === 'reporter';
                                $bgColor = $isReporter ? '#f9f9f9' : 'hsl(var(--muted))';
                                ?>
                                <div style="margin-bottom: var(--space-base); padding: var(--space-base); background: <?php echo $bgColor; ?>; border-radius: var(--radius-lg); border-left: 3px solid <?php echo $isReporter ? 'hsl(var(--primary))' : 'hsl(var(--border))'; ?>;">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: var(--space-sm);">
                                        <div style="font-size: var(--text-sm); font-weight: var(--weight-semibold); color: <?php echo $isReporter ? 'hsl(var(--primary))' : 'hsl(var(--foreground))'; ?>;">
                                            <?php echo $isReporter ? 'You' : 'Compliance Team'; ?>
                                        </div>
                                        <div style="font-size: var(--text-xs); color: hsl(var(--muted-foreground));">
                                            <?php echo formatDateUAE($msg['created_at'], 'M j, Y • g:i A'); ?>
                                        </div>
                                    </div>
                                    <div style="color: hsl(var(--foreground)); font-size: var(--text-base); line-height: 1.6;">
                                        <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                                    </div>
                                    <?php
                                    // Handle multiple attachments
                                    $attachmentIds = [];
                                    if (!empty($msg['attachment_file_ids']) && is_array($msg['attachment_file_ids'])) {
                                        $attachmentIds = $msg['attachment_file_ids'];
                                    } elseif (!empty($msg['attachment_file_id'])) {
                                        $attachmentIds = [$msg['attachment_file_id']];
                                    }

                                    if (!empty($attachmentIds)): ?>
                                        <div style="margin-top: var(--space-base); display: flex; flex-direction: column; gap: var(--space-xs);">
                                            <?php foreach ($attachmentIds as $fileId): ?>
                                                <?php
                                                // Get file details
                                                $fileUrl = FILE_SERVICE_URL . '/api/files/' . $fileId;
                                                $ch = curl_init($fileUrl);
                                                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                                                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                                                    'Authorization: Bearer ' . $_SESSION['access_token'],
                                                    'Content-Type: application/json'
                                                ]);
                                                $fileResponse = curl_exec($ch);
                                                curl_close($ch);
                                                $fileResult = json_decode($fileResponse, true);
                                                $fileDetails = $fileResult['data'] ?? null;
                                                ?>
                                                <?php if ($fileDetails): ?>
                                                    <div style="padding: var(--space-sm); background: rgba(255,255,255,0.5); border-radius: var(--radius-base); border: 1px solid hsl(var(--border));">
                                                        <div style="display: flex; align-items: center; gap: var(--space-sm);">
                                                            <span style="font-size: 20px;">📎</span>
                                                            <div style="flex: 1;">
                                                                <div style="font-weight: 400; font-size: var(--text-sm); color: hsl(var(--foreground));">
                                                                    <?php echo htmlspecialchars($fileDetails['original_name']); ?>
                                                                </div>
                                                                <div style="font-size: var(--text-xs); color: hsl(var(--muted-foreground));">
                                                                    <?php echo number_format($fileDetails['file_size'] / 1024, 2); ?> KB
                                                                </div>
                                                            </div>
                                                            <div style="display: flex; gap: var(--space-xs);">
                                                                <a href="/view-file.php?id=<?php echo $fileId; ?>" target="_blank" style="padding: 4px 10px; font-size: var(--text-xs); font-weight: 700; border-radius: var(--radius-base); text-decoration: none; background: #A12B2A; color: white;">View</a>
                                                                <a href="/download-file.php?id=<?php echo $fileId; ?>" style="padding: 4px 10px; font-size: var(--text-xs); font-weight: 700; border-radius: var(--radius-base); text-decoration: none; background: #F1F5F9; color: #A12B2A; border: 1px solid #ABB8C3;">Download</a>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div style="text-align: center; padding: var(--space-3xl); color: hsl(var(--muted-foreground));">
                                <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin: 0 auto var(--space-base); opacity: 0.5;">
                                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                                </svg>
                                <p style="font-size: var(--text-base);">No messages yet</p>
                                <p style="font-size: var(--text-sm); margin-top: var(--space-xs);">The compliance team will respond to your report soon.</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Send Message Form -->
                    <form method="POST" action="" id="messageForm" style="padding-top: var(--space-lg); background: hsl(var(--card));">
                        <?php if ($showMessageSent): ?>
                            <div class="alert alert-success" style="margin-bottom: var(--space-base);">
                                ✅ Message sent successfully!
                            </div>
                        <?php endif; ?>
                        <?php if ($messageError): ?>
                            <div class="alert alert-danger" style="margin-bottom: var(--space-base);">
                                ❌ <?php echo htmlspecialchars($messageError); ?>
                            </div>
                        <?php endif; ?>
                        <div class="form-group" style="margin-bottom: var(--space-base);">
                            <label class="form-label">Send a Message</label>
                            <textarea name="message" class="form-textarea" placeholder="Type your message to the compliance team..." required style="min-height: 100px;"></textarea>
                        </div>

                        <!-- Hidden file input - support multiple files -->
                        <input type="file" id="messageAttachment" style="display: none;" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.txt,.zip" multiple>
                        <input type="hidden" name="attachment_file_ids" id="attachmentFileIds">

                        <!-- Attachment preview -->
                        <div id="attachmentPreview" style="margin-bottom: var(--space-base);"></div>

                        <!-- Send button with attachment icon -->
                        <div style="display: flex; align-items: stretch; gap: var(--space-sm);">
                            <button type="button" onclick="document.getElementById('messageAttachment').click()" class="btn btn-secondary" style="width: auto; padding: 0 var(--space-base); display: flex; align-items: center; gap: 8px; flex-shrink: 0; margin-bottom: 0;" title="Attach file">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"></path>
                                </svg>
                                <span style="font-size: 14px;">Attach</span>
                            </button>
                            <button type="submit" class="btn btn-primary" id="sendMessageBtn" style="flex: 1; padding: 0 var(--space-xl); margin-bottom: 0;">
                                Send Message
                            </button>
                        </div>
                        <div id="attachmentStatus" style="margin-top: var(--space-sm); font-size: 13px;"></div>
                    </form>
                </div>
            </div>

            <!-- Sidebar -->
            <div id="sidebar-content" style="display: flex; flex-direction: column; gap: var(--space-lg);">
                <!-- Information Card -->
                <div class="card">
                    <h3 style="font-size: var(--text-lg); font-weight: var(--weight-semibold); color: hsl(var(--foreground)); margin-bottom: var(--space-base);">
                        ℹ️ Information
                    </h3>
                    <p style="font-size: var(--text-sm); color: hsl(var(--muted-foreground)); line-height: 1.6; margin-bottom: var(--space-base);">
                        Your report is being reviewed by our compliance team. You will receive updates through this dashboard.
                    </p>
                    <p style="font-size: var(--text-sm); color: hsl(var(--muted-foreground)); line-height: 1.6;">
                        Please check back regularly for responses or use the messaging feature to provide additional information.
                    </p>
                </div>

                <!-- Status Guide -->
                <div class="card">
                    <h3 style="font-size: var(--text-lg); font-weight: var(--weight-semibold); color: hsl(var(--foreground)); margin-bottom: var(--space-base);">
                        Status Guide
                    </h3>
                    <div style="display: flex; flex-direction: column; gap: var(--space-base);">
                        <div>
                            <div style="display: inline-flex; padding: 4px 10px; background: hsla(32, 95%, 51%, 0.1); color: hsl(32, 95%, 51%); border-radius: var(--radius-base); font-size: var(--text-xs); font-weight: var(--weight-semibold); margin-bottom: var(--space-xs);">
                                Pending
                            </div>
                            <p style="font-size: var(--text-xs); color: hsl(var(--muted-foreground)); line-height: 1.4;">
                                Report received and awaiting review
                            </p>
                        </div>
                        <div>
                            <div style="display: inline-flex; padding: 4px 10px; background: hsla(200, 98%, 45%, 0.1); color: hsl(200, 98%, 45%); border-radius: var(--radius-base); font-size: var(--text-xs); font-weight: var(--weight-semibold); margin-bottom: var(--space-xs);">
                                Investigating
                            </div>
                            <p style="font-size: var(--text-xs); color: hsl(var(--muted-foreground)); line-height: 1.4;">
                                Team is actively investigating your report
                            </p>
                        </div>
                        <div>
                            <div style="display: inline-flex; padding: 4px 10px; background: hsla(147, 62%, 47%, 0.1); color: hsl(147, 62%, 47%); border-radius: var(--radius-base); font-size: var(--text-xs); font-weight: var(--weight-semibold); margin-bottom: var(--space-xs);">
                                Resolved
                            </div>
                            <p style="font-size: var(--text-xs); color: hsl(var(--muted-foreground)); line-height: 1.4;">
                                Investigation completed and closed
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="card">
                    <h3 style="font-size: var(--text-lg); font-weight: var(--weight-semibold); color: hsl(var(--foreground)); margin-bottom: var(--space-base);">
                        Quick Actions
                    </h3>
                    <div style="display: flex; flex-direction: column; gap: var(--space-sm);">
                        <a href="/pages/report-details.php" class="btn btn-primary" style="width: 100%; text-decoration: none;">
                            📄 View Submission Details
                        </a>
                        <a href="/pages/dashboard.php" class="btn btn-outline" style="width: 100%; text-decoration: none;">
                            🔄 Refresh Status
                        </a>
                        <a href="/pages/logout.php" class="btn btn-secondary" style="width: 100%; text-decoration: none;">
                            🚪 Sign Out
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Responsive Styles -->
<style>
/* Mobile and Tablet Responsive Styles */

/* Fix body/html height for full background coverage */
html, body {
    min-height: 100vh;
}

/* Ensure main container extends full height */
body > div[style*="min-height: 100vh"] {
    min-height: 100vh !important;
}

/* Desktop only - add border to form separator */
@media (min-width: 769px) {
    form#messageForm {
        border-top: 1px solid hsl(var(--border)) !important;
    }
}

/* Tablet (iPad) - 768px to 1024px */
@media (max-width: 1024px) {
    /* Make main 2-column layout stack on iPad portrait */
    #dashboard-layout {
        grid-template-columns: 1fr !important;
        gap: var(--space-base) !important;
    }

    /* Reorder: Main content first, then sidebar below */
    #main-content {
        order: 1;
    }

    #sidebar-content {
        order: 2;
    }

    /* Adjust report status grid */
    div[style*="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr))"] {
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)) !important;
        gap: var(--space-base) !important;
    }

    /* Reduce padding on cards */
    .card {
        padding: var(--space-base) !important;
    }

    /* Adjust message form */
    textarea {
        min-height: 120px !important;
    }
}

/* Mobile - below 768px */
@media (max-width: 768px) {
    /* Fix main container padding on mobile */
    body > div[style*="min-height: 100vh"] {
        padding: var(--space-base) var(--space-xs) !important;
        min-height: 100vh !important;
    }

    /* Stack main layout */
    #dashboard-layout {
        grid-template-columns: 1fr !important;
        gap: var(--space-sm) !important;
        padding: 0 !important;
    }

    /* Ensure sidebar appears below main content on mobile */
    #main-content {
        order: 1;
    }

    #sidebar-content {
        order: 2;
    }

    /* Stack report status items vertically */
    div[style*="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr))"] {
        grid-template-columns: 1fr !important;
        gap: var(--space-sm) !important;
    }

    /* Reduce card padding on mobile */
    .card {
        padding: var(--space-sm) !important;
        margin-bottom: var(--space-sm) !important;
    }

    /* Smaller headings */
    h2[style*="font-size: var(--text-xl)"] {
        font-size: var(--text-lg) !important;
    }

    /* Messages container - better scrolling */
    #messages-container,
    div[style*="max-height: 500px"] {
        max-height: 300px !important;
        padding-bottom: 16px !important;
        margin-bottom: 16px !important;
    }

    /* Better message layout */
    div[style*="border-radius: var(--radius-lg)"][style*="padding: var(--space-base)"] {
        padding: var(--space-sm) !important;
    }

    /* Message bubbles - better mobile styling */
    div[style*="margin-bottom: var(--space-base)"][style*="border-left: 3px solid"] {
        padding: 12px !important;
    }

    /* Message header - wrap on mobile */
    div[style*="margin-bottom: var(--space-base)"][style*="border-left: 3px solid"] > div[style*="display: flex"][style*="justify-content: space-between"] {
        flex-wrap: wrap !important;
        gap: 4px !important;
    }

    /* Message sender and date - better spacing */
    div[style*="margin-bottom: var(--space-base)"][style*="border-left: 3px solid"] > div[style*="display: flex"] > div {
        flex-shrink: 0 !important;
    }

    /* Message text - better wrapping */
    div[style*="margin-bottom: var(--space-base)"][style*="border-left: 3px solid"] > div[style*="line-height: 1.6"] {
        word-wrap: break-word !important;
        overflow-wrap: break-word !important;
    }

    /* Message attachment container */
    div[style*="margin-bottom: var(--space-base)"][style*="border-left: 3px solid"] div[style*="display: flex; align-items: center"] {
        flex-wrap: wrap !important;
        gap: 8px !important;
    }

    /* Attachment buttons - stack on mobile */
    div[style*="margin-bottom: var(--space-base)"][style*="border-left: 3px solid"] div[style*="display: flex; gap: var(--space-xs)"] {
        flex-direction: column !important;
        width: 100% !important;
        gap: 6px !important;
    }

    /* Attachment buttons - full width */
    div[style*="margin-bottom: var(--space-base)"][style*="border-left: 3px solid"] a[href*="view-file"],
    div[style*="margin-bottom: var(--space-base)"][style*="border-left: 3px solid"] a[href*="download-file"] {
        display: block !important;
        text-align: center !important;
        width: 100% !important;
        padding: 8px 12px !important;
    }

    /* Send Message Form - Mobile fixes */
    form#messageForm {
        margin-top: var(--space-base) !important;
    }

    /* Textarea full width on mobile */
    textarea.form-textarea,
    textarea[name="message"] {
        width: 100% !important;
        min-height: 120px !important;
        font-size: 16px !important;
        padding: 12px !important;
        box-sizing: border-box !important;
        resize: vertical !important;
    }

    /* Button container - wrap on mobile if needed */
    div[style*="display: flex"][style*="align-items: stretch"] {
        flex-wrap: wrap !important;
        gap: 8px !important;
    }

    /* Adjust buttons */
    button, a.btn {
        font-size: 14px !important;
        padding: 10px 16px !important;
    }

    /* Attach button - better sizing */
    button[onclick*="messageAttachment"] {
        padding: 10px 16px !important;
    }

    /* Send Message button - take remaining space */
    button#sendMessageBtn {
        flex: 1 !important;
        min-width: 150px !important;
    }

    /* File attachment preview */
    div[id="attachmentPreview"] > div {
        flex-direction: column !important;
        align-items: flex-start !important;
    }
}

/* Small Mobile - below 480px */
@media (max-width: 480px) {
    /* Even tighter spacing */
    body {
        padding: 0 !important;
        margin: 0 !important;
    }

    /* Ensure full background coverage */
    body > div[style*="min-height: 100vh"] {
        padding: var(--space-sm) var(--space-xs) !important;
        min-height: 100vh !important;
        box-sizing: border-box !important;
    }

    .card {
        padding: var(--space-xs) !important;
        border-radius: var(--radius-base) !important;
    }

    /* Smaller text */
    h2[style*="font-size: var(--text-xl)"] {
        font-size: var(--text-base) !important;
        margin-bottom: var(--space-sm) !important;
    }

    /* Stack status badges */
    div[style*="display: inline-flex"] {
        display: flex !important;
        width: 100%;
    }

    /* Message bubbles - tighter on small mobile */
    div[style*="margin-bottom: var(--space-base)"][style*="border-left: 3px solid"] {
        padding: 10px !important;
        margin-bottom: 12px !important;
    }

    /* Message header - stack vertically on very small screens */
    div[style*="margin-bottom: var(--space-base)"][style*="border-left: 3px solid"] > div[style*="display: flex"][style*="justify-content: space-between"] {
        flex-direction: column !important;
        align-items: flex-start !important;
        gap: 4px !important;
    }

    /* Message date - smaller text */
    div[style*="margin-bottom: var(--space-base)"][style*="border-left: 3px solid"] div[style*="font-size: var(--text-xs)"] {
        font-size: 11px !important;
    }

    /* Message text - smaller font on small screens */
    div[style*="margin-bottom: var(--space-base)"][style*="border-left: 3px solid"] > div[style*="line-height: 1.6"] {
        font-size: 14px !important;
    }

    /* Adjust message form - better for small screens */
    textarea.form-textarea,
    textarea[name="message"] {
        min-height: 100px !important;
        font-size: 16px !important;
        padding: 10px !important;
    }

    /* Stack buttons vertically on very small screens */
    div[style*="display: flex"][style*="align-items: stretch"] {
        flex-direction: column !important;
    }

    button[onclick*="messageAttachment"],
    button#sendMessageBtn {
        width: 100% !important;
        flex: none !important;
    }

    button#sendMessageBtn {
        order: 2;
    }

    button[onclick*="messageAttachment"] {
        order: 1;
    }
}
</style>

<script>
// Handle multiple message attachment uploads
document.addEventListener('DOMContentLoaded', function() {
    const attachmentInput = document.getElementById('messageAttachment');
    const attachmentFileIdsInput = document.getElementById('attachmentFileIds');
    const attachmentStatus = document.getElementById('attachmentStatus');
    const attachmentPreview = document.getElementById('attachmentPreview');
    const messageForm = document.getElementById('messageForm');

    // Store uploaded file IDs
    let uploadedFileIds = [];

    if (attachmentInput) {
        attachmentInput.addEventListener('change', async function(e) {
            const files = Array.from(this.files);
            if (files.length === 0) return;

            // Validate each file size (10MB)
            for (let file of files) {
                if (file.size > 10 * 1024 * 1024) {
                    attachmentStatus.innerHTML = '<div style="color: #ef4444; font-size: 14px;">❌ File "' + file.name + '" exceeds 10MB limit</div>';
                    this.value = '';
                    return;
                }
            }

            // Show uploading status
            attachmentStatus.innerHTML = '<div style="color: #A12B2A; font-size: 14px;">⏳ Uploading ' + files.length + ' file(s)...</div>';

            // Upload each file
            let successCount = 0;
            for (let file of files) {
                try {
                    const formData = new FormData();
                    formData.append('file', file);
                    formData.append('file_type', 'message_attachment');
                    formData.append('report_id', <?php echo $reportId ?? 0; ?>);
                    formData.append('report_number', '<?php echo $_SESSION['report_number'] ?? 'temp'; ?>');

                    const response = await fetch('/api/files/upload', {
                        method: 'POST',
                        body: formData
                    });

                    const result = await response.json();

                    if (result.success && result.data) {
                        // Store file ID
                        uploadedFileIds.push({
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
                    attachmentStatus.innerHTML = '<div style="color: #ef4444; font-size: 14px;">❌ Failed to upload "' + file.name + '": ' + error.message + '</div>';
                }
            }

            // Update hidden input with all file IDs
            attachmentFileIdsInput.value = uploadedFileIds.map(f => f.id).join(',');

            // Show success
            if (successCount > 0) {
                attachmentStatus.innerHTML = '<div style="color: #A12B2A; font-size: 14px;">✅ ' + successCount + ' file(s) uploaded successfully</div>';
                renderAttachmentPreviews();
            }

            // Clear input so user can add more files
            this.value = '';
        });
    }

    // Render attachment previews
    function renderAttachmentPreviews() {
        if (uploadedFileIds.length === 0) {
            attachmentPreview.innerHTML = '';
            return;
        }

        let html = '<div style="display: flex; flex-direction: column; gap: 8px;">';
        uploadedFileIds.forEach((file, index) => {
            const sizeKB = (file.size / 1024).toFixed(2);
            html += `
                <div style="padding: 12px; background: #f9fafb; border-radius: 8px; border: 1px solid #e5e7eb; display: flex; align-items: center; gap: 12px;">
                    <span style="font-size: 24px;">📎</span>
                    <div style="flex: 1;">
                        <div style="font-weight: 400; font-size: 14px; color: #1f2937;">${file.name}</div>
                        <div style="font-size: 12px; color: #6b7280;">${sizeKB} KB</div>
                    </div>
                    <button type="button" onclick="removeAttachment(${index})" style="padding: 4px 12px; font-size: 12px; background: #ef4444; color: white; border: none; border-radius: 6px; cursor: pointer;">Remove</button>
                </div>
            `;
        });
        html += '</div>';
        attachmentPreview.innerHTML = html;
    }

    // Remove specific attachment
    window.removeAttachment = function(index) {
        if (index === undefined) {
            // Remove all
            uploadedFileIds = [];
        } else {
            // Remove specific file
            uploadedFileIds.splice(index, 1);
        }

        // Update hidden input
        attachmentFileIdsInput.value = uploadedFileIds.map(f => f.id).join(',');

        // Update preview
        renderAttachmentPreviews();

        // Clear status if no files
        if (uploadedFileIds.length === 0) {
            attachmentStatus.innerHTML = '';
        } else {
            attachmentStatus.innerHTML = '<div style="color: #A12B2A; font-size: 14px;">✅ ' + uploadedFileIds.length + ' file(s) attached</div>';
        }
    };
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
