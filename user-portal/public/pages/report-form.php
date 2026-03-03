<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api.php';

if (!isset($_SESSION['report_number'])) {
    header('Location: /pages/language-selection.php');
    exit;
}

// Get selected language from session (default to English)
$selectedLanguage = $_SESSION['language'] ?? 'en';

$error = null;
$form = getActiveForm($selectedLanguage);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $answers = [];
    foreach ($_POST as $key => $value) {
        if (strpos($key, 'question_') === 0) {
            $questionKey = str_replace('question_', '', $key);
            $answers[] = [
                'question_key' => $questionKey,
                'answer' => $value
            ];
        }
    }

    $result = createReport(
        $form['data']['form']['id'],
        $_SESSION['language'],
        $answers,
        $_SESSION['report_number'],
        $_SESSION['company_id'] ?? null,
        $_SESSION['reporter_type_id'] ?? null,
        $_SESSION['company_other_text'] ?? null
    );

    if ($result && $result['success']) {
        $_SESSION['report_id'] = $result['data']['id'];
        header('Location: /pages/success.php');
        exit;
    } else {
        // Show validation errors or general error message
        if (isset($result['error']['details']) && !empty($result['error']['details'])) {
            // Show only the validation error messages
            $error = '';
            foreach ($result['error']['details'] as $field => $message) {
                $error .= '- ' . htmlspecialchars($message) . '<br>';
            }
        } else {
            $error = $result['error']['message'] ?? 'Failed to submit report';
        }
    }
}

$pageTitle = 'New Report - ' . PLATFORM_NAME;
?>

<?php include __DIR__ . '/../../includes/header.php'; ?>

<h1 style="font-size: 24px; font-weight: 700; color: #333; padding-top: 20px; padding-bottom: 15px; border-bottom: 2px solid #e0e0e0; margin-bottom: 20px; text-align: center;">
    <?php echo $selectedLanguage === 'ar' ? 'صوتك. التزامنا.' : 'Your Voice. Our Commitment.'; ?>
</h1>

<div style="max-width: 800px; margin: 20px auto;">
    <div class="form-container">
        <?php if ($error): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <?php if ($form && isset($form['data']['form']['sections'])): ?>
                <?php
                $questionIndex = 0;
                $totalSections = count($form['data']['form']['sections']);
                $sectionIndex = 0;
                foreach ($form['data']['form']['sections'] as $section):
                    $sectionIndex++;
                    $isLastSection = ($sectionIndex === $totalSections);
                ?>
                    <div style="<?php echo $isLastSection ? '' : 'margin-bottom: 0;'; ?>">
                        <?php foreach ($section['questions'] as $question):
                            $conditionalAttr = '';
                            $conditionalStyle = '';
                            if (!empty($question['conditional_logic'])) {
                                $conditionalAttr = 'data-conditional=\'' . htmlspecialchars(json_encode(json_decode($question['conditional_logic'])), ENT_QUOTES) . '\'';
                                $conditionalStyle = 'style="display: none;"';
                            }
                        ?>
                            <div class="form-group" data-question-index="<?php echo $questionIndex; ?>" <?php echo $conditionalAttr; ?> <?php echo $conditionalStyle; ?>>
                                <label class="form-label">
                                    <?php echo htmlspecialchars($question['label']); ?>
                                    <?php if ($question['is_required']): ?>
                                        <span class="required">*</span>
                                    <?php endif; ?>
                                </label>

                                <?php if ($question['question_type'] === 'select'): ?>
                                    <select name="question_<?php echo htmlspecialchars($question['question_key']); ?>"
                                            class="form-select"
                                            data-question-index="<?php echo $questionIndex; ?>"
                                            onchange="handleConditionalLogic(this)"
                                            <?php echo $question['is_required'] ? 'required' : ''; ?>>
                                        <option value=""><?php echo $selectedLanguage === 'ar' ? 'اختر خياراً من القائمة' : 'Select an option from the list'; ?></option>
                                        <?php foreach ($question['options'] as $option): ?>
                                            <option value="<?php echo htmlspecialchars($option['option_label']); ?>">
                                                <?php echo htmlspecialchars($option['option_label']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>

                                <?php elseif ($question['question_type'] === 'textarea'): ?>
                                    <?php
                                    // Default placeholder based on language
                                    $defaultPlaceholder = $selectedLanguage === 'ar' ? 'أدخل إجابتك' : 'Enter your answer';
                                    $placeholderText = isset($question['placeholder']) && trim($question['placeholder']) !== '' ? $question['placeholder'] : $defaultPlaceholder;

                                    // Translate common English placeholders to Arabic
                                    if ($selectedLanguage === 'ar') {
                                        $translations = [
                                            'Enter your answer' => 'أدخل إجابتك',
                                            'Enter your answer here' => 'أدخل إجابتك هنا',
                                            'Select an option' => 'اختر خياراً',
                                            'Please specify' => 'يرجى التحديد'
                                        ];
                                        $placeholderText = $translations[$placeholderText] ?? $placeholderText;
                                    }
                                    ?>
                                    <textarea name="question_<?php echo htmlspecialchars($question['question_key']); ?>"
                                              class="form-textarea"
                                              placeholder="<?php echo htmlspecialchars($placeholderText); ?>"
                                              <?php echo $question['is_required'] ? 'required' : ''; ?>></textarea>

                                <?php elseif ($question['question_type'] === 'radio'): ?>
                                    <?php foreach ($question['options'] as $option): ?>
                                        <div style="margin-bottom: 10px;">
                                            <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; font-size: 0.875rem; font-weight: 400; color: #000000;">
                                                <input type="radio"
                                                       name="question_<?php echo htmlspecialchars($question['question_key']); ?>"
                                                       value="<?php echo htmlspecialchars($option['option_label']); ?>"
                                                       data-question-index="<?php echo $questionIndex; ?>"
                                                       onchange="handleConditionalLogic(this)"
                                                       style="width: 16px; height: 16px; cursor: pointer;"
                                                       <?php echo $question['is_required'] ? 'required' : ''; ?>>
                                                <span style="font-size: 0.875rem; color: #000000;"><?php echo htmlspecialchars($option['option_label']); ?></span>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>

                                <?php elseif ($question['question_type'] === 'file'): ?>
                                    <div class="file-upload-container">
                                        <input type="file"
                                               id="file_question_<?php echo htmlspecialchars($question['question_key']); ?>"
                                               name="file_question_<?php echo htmlspecialchars($question['question_key']); ?>"
                                               class="form-file-input"
                                               data-question-key="<?php echo htmlspecialchars($question['question_key']); ?>"
                                               multiple
                                               <?php echo $question['is_required'] ? 'required' : ''; ?>>
                                        <input type="hidden"
                                               name="question_<?php echo htmlspecialchars($question['question_key']); ?>"
                                               id="hidden_question_<?php echo htmlspecialchars($question['question_key']); ?>"
                                               value="">
                                        <div class="file-upload-status" id="status_<?php echo htmlspecialchars($question['question_key']); ?>"></div>
                                        <div class="file-list" id="list_<?php echo htmlspecialchars($question['question_key']); ?>"></div>
                                    </div>

                                    <?php if (isset($question['help_text'])): ?>
                                        <div class="form-help">
                                            <?php echo htmlspecialchars($question['help_text']); ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="form-help">
                                        <small>
                                            <?php if ($selectedLanguage === 'ar'): ?>
                                                📎 الصيغ المقبولة: PDF، Word، Excel، الصور (الحد الأقصى 10 ميجابايت لكل ملف)<br>
                                                💡 <strong>نصيحة:</strong> يمكنك اختيار عدة ملفات دفعة واحدة (Ctrl/Cmd + Click)
                                            <?php else: ?>
                                                📎 Accepted formats: PDF, Word, Excel, Images (Max 10MB per file)<br>
                                                💡 <strong>Tip:</strong> You can select multiple files at once (Ctrl/Cmd + Click)
                                            <?php endif; ?>
                                        </small>
                                    </div>

                                <?php else: ?>
                                    <?php
                                    // Default placeholder based on language
                                    $defaultPlaceholder = $selectedLanguage === 'ar' ? 'أدخل إجابتك' : 'Enter your answer';
                                    $placeholderText = isset($question['placeholder']) && trim($question['placeholder']) !== '' ? $question['placeholder'] : $defaultPlaceholder;

                                    // Translate common English placeholders to Arabic
                                    if ($selectedLanguage === 'ar') {
                                        $translations = [
                                            'Enter your answer' => 'أدخل إجابتك',
                                            'Enter your answer here' => 'أدخل إجابتك هنا',
                                            'Select an option' => 'اختر خياراً',
                                            'Please specify' => 'يرجى التحديد'
                                        ];
                                        $placeholderText = $translations[$placeholderText] ?? $placeholderText;
                                    }
                                    ?>
                                    <input type="text"
                                           name="question_<?php echo htmlspecialchars($question['question_key']); ?>"
                                           class="form-input"
                                           placeholder="<?php echo htmlspecialchars($placeholderText); ?>"
                                           <?php echo $question['is_required'] ? 'required' : ''; ?>>
                                <?php endif; ?>

                                <?php if (isset($question['help_text'])): ?>
                                    <div class="form-help"><?php echo htmlspecialchars($question['help_text']); ?></div>
                                <?php endif; ?>
                            </div>
                        <?php
                            $questionIndex++;
                        endforeach; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <div style="display: flex; gap: 15px; justify-content: flex-end; margin-top: 40px;">
                <button type="button" onclick="history.back()" class="btn btn-secondary" style="width: auto; padding: 14px 30px;">
                    <?php echo $selectedLanguage === 'ar' ? 'رجوع' : 'Back'; ?>
                </button>
                <button type="submit" class="btn btn-primary" style="width: auto; padding: 14px 30px;">
                    <?php echo $selectedLanguage === 'ar' ? 'إرسال التقرير' : 'Submit Report'; ?>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Handle multiple file uploads before form submission
document.addEventListener('DOMContentLoaded', function() {
    const form = document.querySelector('form');
    const fileInputs = document.querySelectorAll('.form-file-input');
    const isArabic = <?php echo $selectedLanguage === 'ar' ? 'true' : 'false'; ?>;

    // Track uploaded files for each question
    const uploadedFiles = {};

    // Translation strings
    const translations = {
        uploading: isArabic ? 'جاري رفع' : 'Uploading',
        of: isArabic ? 'من' : 'of',
        files: isArabic ? 'ملف(ات)...' : 'files...',
        uploadedSuccessfully: isArabic ? 'تم رفع' : 'uploaded successfully',
        file: isArabic ? 'ملف(ات)' : 'file(s)',
        uploaded: isArabic ? 'تم رفع' : 'uploaded',
        failed: isArabic ? 'فشل' : 'failed',
        allUploadsFailed: isArabic ? 'فشل رفع جميع الملفات' : 'All uploads failed',
        fileExceedsLimit: isArabic ? 'الملف يتجاوز الحد الأقصى 10 ميجابايت' : 'File exceeds 10MB limit',
        removeFile: isArabic ? 'إزالة الملف' : 'Remove file',
        atLeastOneFile: isArabic ? 'مطلوب ملف واحد على الأقل' : 'At least one file is required',
        uploadAllFilesAlert: isArabic ? 'يرجى رفع ملف واحد على الأقل لجميع الحقول المطلوبة.' : 'Please upload at least one file for all required fields.'
    };

    // Add change listeners to file inputs
    fileInputs.forEach(input => {
        input.addEventListener('change', async function(e) {
            const questionKey = this.dataset.questionKey;
            const files = Array.from(this.files);
            const statusDiv = document.getElementById('status_' + questionKey);
            const fileListDiv = document.getElementById('list_' + questionKey);
            const hiddenInput = document.getElementById('hidden_question_' + questionKey);

            if (files.length === 0) {
                hiddenInput.value = '';
                statusDiv.textContent = '';
                fileListDiv.innerHTML = '';
                uploadedFiles[questionKey] = [];
                return;
            }

            // Initialize array for this question if not exists
            if (!uploadedFiles[questionKey]) {
                uploadedFiles[questionKey] = [];
            }

            // Don't clear file list - we want to append new files to existing ones
            // fileListDiv.innerHTML = ''; // REMOVED - this was clearing previous uploads

            // Upload each file
            let successCount = 0;
            let failCount = 0;

            for (const file of files) {
                // Validate file size (10MB)
                if (file.size > 10 * 1024 * 1024) {
                    addFileToList(fileListDiv, file.name, file.size, null, true, translations.fileExceedsLimit);
                    failCount++;
                    continue;
                }

                // Show uploading status
                statusDiv.textContent = `${translations.uploading} ${successCount + failCount + 1} ${translations.of} ${files.length} ${translations.files}`;
                statusDiv.className = 'file-upload-status uploading';

                // Upload file
                try {
                    const formData = new FormData();
                    formData.append('file', file);
                    formData.append('file_type', 'form_upload');
                    formData.append('question_key', questionKey);
                    formData.append('report_id', 0); // Temporary - will be updated by ReportService

                    const response = await fetch('/api/files/upload', {
                        method: 'POST',
                        body: formData
                    });

                    const result = await response.json();

                    if (result.success && result.data) {
                        // Add to uploaded files array
                        uploadedFiles[questionKey].push(result.data.id);

                        // Add file to visual list with remove button
                        addFileToList(fileListDiv, file.name, file.size, result.data.id, false, null);
                        successCount++;
                    } else {
                        throw new Error(result.error?.message || 'Upload failed');
                    }
                } catch (error) {
                    console.error('Upload error:', error);
                    addFileToList(fileListDiv, file.name, file.size, null, true, error.message);
                    failCount++;
                }
            }

            // Update status
            if (successCount === files.length) {
                statusDiv.textContent = `✓ ${successCount} ${translations.file} ${translations.uploadedSuccessfully}`;
                statusDiv.className = 'file-upload-status success';
            } else if (successCount > 0) {
                statusDiv.textContent = `⚠ ${successCount} ${translations.uploaded}, ${failCount} ${translations.failed}`;
                statusDiv.className = 'file-upload-status uploading';
            } else {
                statusDiv.textContent = `✗ ${translations.allUploadsFailed}`;
                statusDiv.className = 'file-upload-status error';
            }

            // Store file IDs as JSON array in hidden input
            if (uploadedFiles[questionKey].length > 0) {
                hiddenInput.value = JSON.stringify(uploadedFiles[questionKey].map(id => 'file_id:' + id));
            } else {
                hiddenInput.value = '';
            }
        });
    });

    // Function to add file to visual list
    function addFileToList(container, fileName, fileSize, fileId, isError, errorMsg) {
        const fileItem = document.createElement('div');
        fileItem.className = 'file-item';

        const sizeKB = (fileSize / 1024).toFixed(2);
        const icon = isError ? '❌' : '📎';

        fileItem.innerHTML = `
            <div class="file-item-info">
                <span class="file-item-icon">${icon}</span>
                <div class="file-item-details">
                    <span class="file-item-name">${fileName}</span>
                    <span class="file-item-size">${isError ? errorMsg : sizeKB + ' KB'}</span>
                </div>
            </div>
            ${!isError ? `<span class="file-item-remove" onclick="removeFile(this, '${fileId}')" title="${translations.removeFile}">✕</span>` : ''}
        `;

        container.appendChild(fileItem);
    }

    // Remove file function (global scope)
    window.removeFile = function(button, fileId) {
        const fileItem = button.closest('.file-item');
        const questionKey = fileItem.closest('.file-upload-container').querySelector('.form-file-input').dataset.questionKey;

        // Remove from uploaded files array
        if (uploadedFiles[questionKey]) {
            uploadedFiles[questionKey] = uploadedFiles[questionKey].filter(id => id !== parseInt(fileId));

            // Update hidden input
            const hiddenInput = document.getElementById('hidden_question_' + questionKey);
            if (uploadedFiles[questionKey].length > 0) {
                hiddenInput.value = JSON.stringify(uploadedFiles[questionKey].map(id => 'file_id:' + id));
            } else {
                hiddenInput.value = '';
            }

            // Update status
            const statusDiv = document.getElementById('status_' + questionKey);
            if (uploadedFiles[questionKey].length > 0) {
                statusDiv.textContent = `✓ ${uploadedFiles[questionKey].length} ${translations.file} ${translations.uploaded}`;
                statusDiv.className = 'file-upload-status success';
            } else {
                statusDiv.textContent = '';
                statusDiv.className = 'file-upload-status';
            }
        }

        // Remove from DOM
        fileItem.remove();
    };

    // Intercept form submission to ensure all required files are uploaded
    form.addEventListener('submit', function(e) {
        const fileInputs = document.querySelectorAll('.form-file-input[required]');
        let allFilesUploaded = true;

        fileInputs.forEach(input => {
            const questionKey = input.dataset.questionKey;
            const hiddenInput = document.getElementById('hidden_question_' + questionKey);

            if (!hiddenInput.value || hiddenInput.value === '[]') {
                allFilesUploaded = false;
                const statusDiv = document.getElementById('status_' + questionKey);
                statusDiv.textContent = `✗ ${translations.atLeastOneFile}`;
                statusDiv.className = 'file-upload-status error';
            }
        });

        if (!allFilesUploaded) {
            e.preventDefault();
            alert(translations.uploadAllFilesAlert);
        }
    });
});

function handleConditionalLogic(element) {
    const sourceQuestionIndex = element.dataset.questionIndex;
    let selectedValue = null;

    if (element.type === 'radio') {
        if (element.checked) selectedValue = element.value;
    } else if (element.type === 'checkbox') {
        if (element.checked) selectedValue = element.value;
    } else {
        selectedValue = element.value;
    }

    const allQuestions = document.querySelectorAll('.form-group[data-conditional]');
    allQuestions.forEach(question => {
        try {
            const conditional = JSON.parse(question.dataset.conditional);
            const conditionSourceIndex = conditional.sourceQuestion.replace('q_', '');

            if (conditionSourceIndex === sourceQuestionIndex) {
                if (selectedValue === conditional.answerValue) {
                    question.style.display = 'block';
                    // Enable required fields when shown
                    const inputs = question.querySelectorAll('input, select, textarea');
                    inputs.forEach(input => {
                        if (input.dataset.originalRequired) {
                            input.required = true;
                        }
                    });
                } else {
                    question.style.display = 'none';
                    // Disable required fields when hidden
                    const inputs = question.querySelectorAll('input, select, textarea');
                    inputs.forEach(input => {
                        if (input.required) {
                            input.dataset.originalRequired = 'true';
                            input.required = false;
                        }
                    });
                }
            }
        } catch (e) {
            // Silently handle parsing errors
        }
    });
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
