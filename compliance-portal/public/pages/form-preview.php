<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth-check.php';
require_once __DIR__ . '/../../includes/api.php';

$token = $_SESSION['access_token'];
$user = $_SESSION['user'];

// Get form ID from query parameter
$formId = isset($_GET['id']) ? intval($_GET['id']) : null;
$form = null;
$error = null;

if (!$formId) {
    $error = 'No form ID provided';
} else {
    // Fetch form data
    $apiUrl = "http://form-builder-service:3009/api/forms/{$formId}";
    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $token,
        'Content-Type: application/json'
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $result = json_decode($response, true);
    if ($result && isset($result['success']) && $result['success']) {
        $form = $result['data']['form'];
    } else {
        $error = 'Failed to load form';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Preview - <?php echo PLATFORM_NAME; ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        :root {
            --primary: #A12B2A;
            --primary-hover: #852325;
            --primary-light: #F0FDF4;
            --text-primary: #1F2937;
            --text-secondary: #6B7280;
            --border: #E5E7EB;
            --background: #F9FAFB;
            --surface: #FFFFFF;
            --radius-lg: 14px;
            --shadow-sm: 0 1px 2px 0 rgba(15, 23, 42, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(15, 23, 42, 0.1);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: Arial, "Helvetica Neue", Helvetica, sans-serif;
            background: var(--background);
            color: var(--text-primary);
            line-height: 1.6;
        }

        .container {
            max-width: 900px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        .header {
            background: var(--surface);
            padding: 24px 32px;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
            margin-bottom: 32px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            font-size: 28px;
            font-weight: 700;
            color: var(--text-primary);
        }

        .btn {
            padding: 12px 24px;
            border-radius: var(--radius-lg);
            font-weight: 500;
            font-size: 14px;
            cursor: pointer;
            border: none;
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--primary);
            color: white;
        }

        .btn:hover {
            background: var(--primary-hover);
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #6B7280;
            color: white;
        }

        .btn-secondary:hover {
            background: #4B5563;
        }

        .form-metadata {
            background: var(--surface);
            padding: 24px;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            margin-bottom: 32px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .metadata-item {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .metadata-label {
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            color: var(--text-secondary);
            letter-spacing: 0.5px;
        }

        .metadata-value {
            font-size: 16px;
            font-weight: 500;
            color: var(--text-primary);
        }

        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .badge-active {
            background: #00D084;
            color: white;
        }

        .badge-draft {
            background: #F59E0B;
            color: white;
        }

        .badge-inactive {
            background: #6B7280;
            color: white;
        }

        .badge-language {
            background: #3B82F6;
            color: white;
        }

        .section {
            background: var(--surface);
            padding: 32px;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm);
            margin-bottom: 24px;
        }

        .section-title {
            font-size: 20px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 24px;
            padding-bottom: 12px;
            border-bottom: 2px solid var(--border);
        }

        .question {
            margin-bottom: 28px;
            padding: 20px;
            background: var(--background);
            border-radius: var(--radius-lg);
            border-left: 4px solid var(--primary);
        }

        .question-label {
            font-size: 15px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .required-badge {
            background: #EF4444;
            color: white;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: 700;
        }

        .question-type {
            display: inline-block;
            background: #E5E7EB;
            color: var(--text-secondary);
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
            margin-bottom: 8px;
        }

        .question-options {
            margin-top: 12px;
            padding-left: 20px;
        }

        .option-item {
            padding: 8px 0;
            color: var(--text-secondary);
            font-size: 14px;
        }

        .option-item:before {
            content: "•";
            color: var(--primary);
            font-weight: bold;
            display: inline-block;
            width: 1em;
            margin-left: -1em;
        }

        .conditional-badge {
            background: #8B5CF6;
            color: white;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 500;
            margin-top: 8px;
            display: inline-block;
        }

        .error-message {
            background: #FEE2E2;
            border: 2px solid #EF4444;
            color: #991B1B;
            padding: 20px;
            border-radius: var(--radius-lg);
            text-align: center;
            font-weight: 500;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--text-secondary);
        }

        .empty-state-icon {
            font-size: 64px;
            margin-bottom: 16px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📋 Form Preview</h1>
            <div style="display: flex; gap: 12px;">
                <a href="/pages/forms.php" class="btn btn-secondary">← Back to Forms</a>
                <?php if ($form && $form['status'] !== 'active'): ?>
                    <a href="/pages/form-builder.php?id=<?php echo $formId; ?>" class="btn">✏️ Edit Form</a>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="error-message">
                ⚠️ <?php echo htmlspecialchars($error); ?>
            </div>
        <?php elseif ($form): ?>
            <!-- Form Metadata -->
            <div class="form-metadata">
                <div class="metadata-item">
                    <span class="metadata-label">Form Name</span>
                    <span class="metadata-value"><?php echo htmlspecialchars($form['name']); ?></span>
                </div>
                <div class="metadata-item">
                    <span class="metadata-label">Status</span>
                    <span class="metadata-value">
                        <?php
                        $statusClass = 'badge-draft';
                        if ($form['status'] === 'active') $statusClass = 'badge-active';
                        elseif ($form['status'] === 'inactive') $statusClass = 'badge-inactive';
                        ?>
                        <span class="badge <?php echo $statusClass; ?>">
                            <?php echo ucfirst($form['status']); ?>
                        </span>
                    </span>
                </div>
                <div class="metadata-item">
                    <span class="metadata-label">Language</span>
                    <span class="metadata-value">
                        <span class="badge badge-language">
                            <?php echo $form['language_code'] === 'ar' ? 'العربية' : 'English'; ?>
                        </span>
                    </span>
                </div>
                <div class="metadata-item">
                    <span class="metadata-label">Version</span>
                    <span class="metadata-value"><?php echo $form['version']; ?></span>
                </div>
                <div class="metadata-item">
                    <span class="metadata-label">Created</span>
                    <span class="metadata-value"><?php echo date('M d, Y', strtotime($form['created_at'])); ?></span>
                </div>
                <div class="metadata-item">
                    <span class="metadata-label">Published</span>
                    <span class="metadata-value">
                        <?php echo $form['published_at'] ? date('M d, Y', strtotime($form['published_at'])) : 'Not published'; ?>
                    </span>
                </div>
            </div>

            <!-- Form Sections -->
            <?php if (!empty($form['sections'])): ?>
                <?php foreach ($form['sections'] as $section): ?>
                    <div class="section">
                        <h2 class="section-title"><?php echo htmlspecialchars($section['name']); ?></h2>

                        <?php if (!empty($section['questions'])): ?>
                            <?php foreach ($section['questions'] as $question): ?>
                                <div class="question">
                                    <span class="question-type">
                                        <?php echo strtoupper(str_replace('_', ' ', $question['question_type'])); ?>
                                    </span>
                                    <div class="question-label">
                                        <?php echo htmlspecialchars($question['label']); ?>
                                        <?php if ($question['is_required']): ?>
                                            <span class="required-badge">REQUIRED</span>
                                        <?php endif; ?>
                                    </div>

                                    <?php if ($question['placeholder']): ?>
                                        <div style="color: var(--text-secondary); font-size: 13px; font-style: italic; margin-top: 4px;">
                                            Placeholder: "<?php echo htmlspecialchars($question['placeholder']); ?>"
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($question['help_text']): ?>
                                        <div style="color: var(--text-secondary); font-size: 13px; margin-top: 4px;">
                                            ℹ️ <?php echo htmlspecialchars($question['help_text']); ?>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (!empty($question['options'])): ?>
                                        <div class="question-options">
                                            <strong style="font-size: 13px; color: var(--text-secondary);">Options:</strong>
                                            <?php foreach ($question['options'] as $option): ?>
                                                <div class="option-item">
                                                    <?php echo htmlspecialchars($option['option_label']); ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($question['conditional_logic']): ?>
                                        <span class="conditional-badge">
                                            🔗 Conditional Logic Applied
                                        </span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <div class="empty-state-icon">📭</div>
                                <p>No questions in this section</p>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="section">
                    <div class="empty-state">
                        <div class="empty-state-icon">📝</div>
                        <p>This form has no sections or questions yet</p>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Questions without section -->
            <?php if (!empty($form['questions_without_section'])): ?>
                <div class="section">
                    <h2 class="section-title">Additional Questions</h2>
                    <?php foreach ($form['questions_without_section'] as $question): ?>
                        <div class="question">
                            <span class="question-type">
                                <?php echo strtoupper(str_replace('_', ' ', $question['question_type'])); ?>
                            </span>
                            <div class="question-label">
                                <?php echo htmlspecialchars($question['label']); ?>
                                <?php if ($question['is_required']): ?>
                                    <span class="required-badge">REQUIRED</span>
                                <?php endif; ?>
                            </div>

                            <?php if ($question['placeholder']): ?>
                                <div style="color: var(--text-secondary); font-size: 13px; font-style: italic; margin-top: 4px;">
                                    Placeholder: "<?php echo htmlspecialchars($question['placeholder']); ?>"
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($question['options'])): ?>
                                <div class="question-options">
                                    <strong style="font-size: 13px; color: var(--text-secondary);">Options:</strong>
                                    <?php foreach ($question['options'] as $option): ?>
                                        <div class="option-item">
                                            <?php echo htmlspecialchars($option['option_label']); ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($question['conditional_logic']): ?>
                                <span class="conditional-badge">
                                    🔗 Conditional Logic Applied
                                </span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">❌</div>
                <p>Form not found</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
