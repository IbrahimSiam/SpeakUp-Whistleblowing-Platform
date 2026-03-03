<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api.php';

// Check if language is selected
if (!isset($_SESSION['language'])) {
    header('Location: /pages/language-selection.php');
    exit;
}

// Fetch companies and reporter types
$companiesResult = getActiveCompanies();
$companies = $companiesResult['data'] ?? [];

$reporterTypesResult = getActiveReporterTypes();
$reporterTypes = $reporterTypesResult['data'] ?? [];

$error = null;
$generatedPassword = generateStrongPassword();

$reportNumberCreated = false;
$reportNumber = null;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $companyId = $_POST['company_id'] ?? '';
    $companyOtherText = $_POST['company_other_text'] ?? '';
    $reporterTypeId = $_POST['reporter_type_id'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    // Validation
    if (empty($reporterTypeId)) {
        $error = 'Please select your role';
    } elseif ($reporterTypeId == 1 && empty($companyId)) {
        // If Employee, company dropdown is required
        $error = 'Please select a company';
    } elseif (empty($password)) {
        $error = 'Password is required';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match';
    } else {
        // Create credentials via API
        $result = createReportCredentials($password);

        if ($result && isset($result['success']) && $result['success']) {
            // Store in session
            $_SESSION['report_number'] = $result['data']['report_number'];
            $_SESSION['password'] = $password;
            $_SESSION['reporter_type_id'] = (int)$reporterTypeId;

            // Store company_id if employee, otherwise store company_other_text
            if ($reporterTypeId == 1) {
                $_SESSION['company_id'] = (int)$companyId;
                $_SESSION['company_other_text'] = null;
            } else {
                $_SESSION['company_id'] = null;
                $_SESSION['company_other_text'] = trim($companyOtherText);
            }

            // Show report number to user before redirecting
            $reportNumberCreated = true;
            $reportNumber = $result['data']['report_number'];
        } else {
            $error = $result['error']['message'] ?? 'Failed to create credentials. Please try again.';
        }
    }
}

$pageTitle = 'Create Credentials - ' . PLATFORM_NAME;

// Force LTR layout for this page (credentials page stays in English)
$_SESSION['temp_force_ltr'] = true;
?>

<?php include __DIR__ . '/../../includes/header.php'; ?>

<style>
/* Hide browser's default password reveal button */
.password-input::-ms-reveal,
.password-input::-ms-clear {
    display: none;
}

.password-input::-webkit-credentials-auto-fill-button,
.password-input::-webkit-contacts-auto-fill-button {
    visibility: hidden;
    pointer-events: none;
    position: absolute;
    right: 0;
}
</style>

<div class="form-container" style="max-width: 600px;">
    <div class="form-header">
        <h1 class="form-title"><?php echo PLATFORM_NAME; ?></h1>
        <p style="color: #636569; font-size: 14px; margin-top: 8px;">Create your secure credentials to submit a report</p>
    </div>

    <?php if ($error): ?>
        <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if ($reportNumberCreated): ?>
        <!-- Report Number Created Successfully -->
        <div style="background: rgba(161, 43, 42, 0.05); border: 2px solid #A12B2A; border-radius: 8px; padding: 30px; margin-bottom: 30px; text-align: center;">
            <h2 style="color: #A12B2A; font-size: 20px; font-weight: 700; margin-bottom: 15px;">
                ✅ Your credentials have been created!
            </h2>
            <p style="color: #A12B2A; margin-bottom: 20px; font-size: 16px;">
                Your report number is:
            </p>
            <div style="background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
                <div style="font-size: 32px; font-weight: 700; color: #A12B2A; font-family: monospace; letter-spacing: 2px;">
                    <?php echo htmlspecialchars($reportNumber); ?>
                </div>
            </div>
            <div style="background: rgba(161, 43, 42, 0.1); border-left: 4px solid #A12B2A; border-radius: 8px; padding: 15px; margin-bottom: 20px; text-align: left;">
                <div style="color: #A12B2A; font-size: 15px; line-height: 1.6;">
                    <p style="margin: 0 0 10px 0; display: flex; align-items: center; gap: 8px; font-weight: 700;">
                        <span style="font-size: 20px;">⚠️</span>
                        <strong>IMPORTANT:</strong>
                    </p>
                    <ul style="margin: 0; padding-left: 35px; list-style-type: disc;">
                        <li style="margin-bottom: 8px;"><strong>Keep your report number and password credentials safe</strong></li>
                        <li style="margin-bottom: 8px;"><strong>You need them to access your report later and maintain your anonymity</strong></li>
                        <li style="margin-bottom: 0;"><strong>This cannot be recovered later</strong></li>
                    </ul>
                </div>
            </div>
            <a href="/pages/report-form.php" class="btn btn-primary" style="text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 8px;">
                <span>Continue to Report Form</span>
                <span style="font-size: 20px; line-height: 1;">→</span>
            </a>
        </div>
    <?php else: ?>
        <!-- Create Credentials Form -->
        <form method="POST" action="" id="credentialsForm">
            <!-- Reporter Type Selection -->
            <div class="form-group">
                <label class="form-label" style="color: #636569;">
                    I am <span class="required">*</span>
                </label>
                <select name="reporter_type_id" id="reporterTypeId" class="form-input" required onchange="toggleCompanyField()">
                    <option value="">Select your role</option>
                    <?php foreach ($reporterTypes as $type): ?>
                        <option value="<?php echo $type['id']; ?>"
                                <?php echo (isset($_POST['reporter_type_id']) && $_POST['reporter_type_id'] == $type['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($type['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Company Dropdown (for Employees only) -->
            <div class="form-group" id="companyDropdownField" style="display: none;">
                <label class="form-label" style="color: #636569;">
                    Select Company <span class="required">*</span>
                </label>
                <select name="company_id" id="companyId" class="form-input">
                    <option value="">Select your company</option>
                    <?php foreach ($companies as $company): ?>
                        <option value="<?php echo $company['id']; ?>"
                                <?php echo (isset($_POST['company_id']) && $_POST['company_id'] == $company['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($company['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Company Text Field (for Non-Employees) -->
            <div class="form-group" id="companyTextField" style="display: none;">
                <label class="form-label" style="color: #636569;">
                    Please specify
                </label>
                <input type="text"
                       name="company_other_text"
                       id="companyOtherText"
                       class="form-input"
                       placeholder="Enter your organization name (optional)"
                       value="<?php echo htmlspecialchars($_POST['company_other_text'] ?? ''); ?>">
            </div>

            <!-- Password Field -->
            <div class="form-group">
                <label class="form-label" style="color: #636569;">Password <span class="required">*</span></label>
                <div style="position: relative;">
                    <input type="password" name="password" id="password" class="form-input password-input" required minlength="8" style="padding-right: 45px;">
                    <button type="button" onclick="togglePasswordVisibility('password', 'togglePasswordIcon')"
                            style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; padding: 5px; color: #636569; z-index: 10;">
                        <svg id="togglePasswordIcon" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </button>
                </div>
                <div class="form-help" style="color: #636569;">Minimum 8 characters</div>

                <!-- Password strength indicator -->
                <div class="password-strength" id="passwordStrength">
                    <div class="strength-bar"></div>
                    <div class="strength-bar"></div>
                    <div class="strength-bar"></div>
                    <div class="strength-bar"></div>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" style="color: #636569;">Confirm Password <span class="required">*</span></label>
                <div style="position: relative;">
                    <input type="password" name="confirm_password" id="confirmPassword" class="form-input password-input" required minlength="8" style="padding-right: 45px;">
                    <button type="button" onclick="togglePasswordVisibility('confirmPassword', 'toggleConfirmPasswordIcon')"
                            style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; padding: 5px; color: #636569; z-index: 10;">
                        <svg id="toggleConfirmPasswordIcon" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </button>
                </div>
            </div>

            <div class="password-suggestion" onclick="useGeneratedPassword()" style="padding: 10px 12px;">
                <div style="flex: 1;">
                    <div style="font-size: 11px; color: #636569; margin-bottom: 4px;">Use generated password</div>
                    <div style="font-size: 13px; font-weight: 700; font-family: monospace; color: #000000;" id="generatedPassword">
                        <?php echo htmlspecialchars($generatedPassword); ?>
                    </div>
                </div>
                <span style="color: #A12B2A; font-size: 16px; cursor: pointer;" onclick="event.stopPropagation(); regeneratePassword();">🔄</span>
            </div>

            <!-- Important Note -->
            <div style="background: rgba(161, 43, 42, 0.1); border-left: 4px solid #A12B2A; border-radius: 8px; padding: 20px; margin-bottom: 30px;">
                <h3 style="color: #A12B2A; font-size: 18px; font-weight: 700; margin-bottom: 12px; display: flex; align-items: center; gap: 8px;">
                    <span style="font-size: 24px;">⚠️</span>
                    Important Note
                </h3>
                <p style="color: #A12B2A; font-size: 15px; line-height: 1.6; margin: 0;">
                    Please keep this password securely for future reference, as it will allow you to log in again to track your report or provide additional information while maintaining your anonymity. <strong>If lost, these credentials cannot be recovered or regenerated anonymously.</strong>
                </p>
            </div>

            <button type="submit" class="btn btn-primary">Create Credentials & Continue</button>
        </form>
    <?php endif; ?>
</div>

<script>
// Toggle company field based on reporter type
function toggleCompanyField() {
    const reporterTypeId = document.getElementById('reporterTypeId').value;
    const companyDropdownField = document.getElementById('companyDropdownField');
    const companyTextField = document.getElementById('companyTextField');
    const companyIdSelect = document.getElementById('companyId');
    const companyOtherTextInput = document.getElementById('companyOtherText');

    // If Employee (id = 1), show dropdown; otherwise show text field
    if (reporterTypeId == '1') {
        companyDropdownField.style.display = 'block';
        companyTextField.style.display = 'none';
        companyIdSelect.required = true;
        companyOtherTextInput.required = false;
        companyOtherTextInput.value = '';
    } else if (reporterTypeId != '') {
        companyDropdownField.style.display = 'none';
        companyTextField.style.display = 'block';
        companyIdSelect.required = false;
        companyOtherTextInput.required = false; // Optional field
        companyIdSelect.value = '';
    } else {
        // No selection, hide both
        companyDropdownField.style.display = 'none';
        companyTextField.style.display = 'none';
        companyIdSelect.required = false;
        companyOtherTextInput.required = false;
    }
}

// Run on page load to handle form resubmission with errors
document.addEventListener('DOMContentLoaded', function() {
    toggleCompanyField();
});

// Password strength checker
const passwordField = document.getElementById('password');
if (passwordField) {
    passwordField.addEventListener('input', function() {
        const password = this.value;
        const strengthBars = document.querySelectorAll('.strength-bar');
        let strength = 0;

        if (password.length >= 8) strength++;
        if (/[a-z]/.test(password) && /[A-Z]/.test(password)) strength++;
        if (/\d/.test(password)) strength++;
        if (/[^a-zA-Z0-9]/.test(password)) strength++;

        strengthBars.forEach((bar, index) => {
            bar.classList.toggle('active', index < strength);
        });
    });
}

function useGeneratedPassword() {
    const generatedPassword = document.getElementById('generatedPassword').textContent.trim();
    document.getElementById('password').value = generatedPassword;
    document.getElementById('confirmPassword').value = generatedPassword;
    document.getElementById('password').dispatchEvent(new Event('input'));
}

function regeneratePassword() {
    const newPassword = generatePassword();
    document.getElementById('generatedPassword').textContent = newPassword;
}

function generatePassword() {
    const uppercase = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    const lowercase = 'abcdefghijklmnopqrstuvwxyz';
    const numbers = '0123456789';
    const special = '!@#$%^&*';
    const all = uppercase + lowercase + numbers + special;

    let password = '';
    password += uppercase[Math.floor(Math.random() * uppercase.length)];
    password += lowercase[Math.floor(Math.random() * lowercase.length)];
    password += numbers[Math.floor(Math.random() * numbers.length)];
    password += special[Math.floor(Math.random() * special.length)];

    for (let i = 4; i < 12; i++) {
        password += all[Math.floor(Math.random() * all.length)];
    }

    return password.split('').sort(() => Math.random() - 0.5).join('');
}

function togglePasswordVisibility(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon = document.getElementById(iconId);

    if (input.type === 'password') {
        input.type = 'text';
        icon.innerHTML = '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line>';
    } else {
        input.type = 'password';
        icon.innerHTML = '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle>';
    }
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
