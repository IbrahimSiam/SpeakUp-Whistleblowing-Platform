<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api.php';

if (!isset($_SESSION['report_number'])) {
    header('Location: /');
    exit;
}

// Force LTR layout for this page
$_SESSION['temp_force_ltr'] = true;

$reportNumber = $_SESSION['report_number'];
$password = $_SESSION['password'] ?? null;
$error = null;
$success = false;
$codeSent = false;
$codeVerified = false;

// Handle email submission - send verification code
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email']) && !isset($_POST['verification_code'])) {
    $email = $_POST['email'];

    // Generate 6-digit verification code
    $verificationCode = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

    // Store code in session temporarily (expires in 10 minutes)
    $_SESSION['email_verification'] = [
        'code' => $verificationCode,
        'email' => $email,
        'expires' => time() + 600, // 10 minutes
        'attempts' => 0
    ];

    // Send verification code email (only once)
    $result = sendVerificationCode($email, $verificationCode);

    if ($result && isset($result['success']) && $result['success']) {
        $codeSent = true;
        // Redirect to prevent form resubmission
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    } else {
        $error = 'Failed to send verification code. Please check your email address and try again.';
        unset($_SESSION['email_verification']);
    }
}

// Handle verification code submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verification_code'])) {
    if (!isset($_SESSION['email_verification'])) {
        $error = 'Verification session expired. Please request a new code.';
    } elseif (time() > $_SESSION['email_verification']['expires']) {
        $error = 'Verification code expired. Please request a new code.';
        unset($_SESSION['email_verification']);
    } elseif ($_SESSION['email_verification']['attempts'] >= 3) {
        $error = 'Too many failed attempts. Please request a new code.';
        unset($_SESSION['email_verification']);
    } else {
        $submittedCode = preg_replace('/[^0-9]/', '', $_POST['verification_code']);

        if ($submittedCode === $_SESSION['email_verification']['code']) {
            // Code is correct - send report details email
            $email = $_SESSION['email_verification']['email'];
            $result = sendReportDetailsEmail($email, $reportNumber, $password);

            if ($result && isset($result['success']) && $result['success']) {
                $codeVerified = true;
                $success = true;
                // Clear verification session
                unset($_SESSION['email_verification']);
            } else {
                $error = 'Failed to send report details. Please try again.';
            }
        } else {
            $_SESSION['email_verification']['attempts']++;
            $remainingAttempts = 3 - $_SESSION['email_verification']['attempts'];

            if ($remainingAttempts > 0) {
                $error = "Invalid verification code. You have $remainingAttempts attempt(s) remaining.";
                $codeSent = true; // Keep showing the code input form
            } else {
                $error = 'Too many failed attempts. Please request a new code.';
                unset($_SESSION['email_verification']);
            }
        }
    }
}

// Check if code was sent in this session
if (isset($_SESSION['email_verification']) && !$codeVerified) {
    $codeSent = true;
}

$pageTitle = 'Report Submitted - ' . PLATFORM_NAME;
?>

<?php include __DIR__ . '/../../includes/header.php'; ?>

<div style="min-height: 80vh; display: flex; align-items: center; justify-content: center; padding: 40px 20px;">
    <div style="max-width: 650px; width: 100%; background: white; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); padding: 60px; text-align: center;">

        <div style="margin-bottom: 50px;">
            <h1 style="font-size: 24px; color: #A12B2A; font-weight: 400; margin-bottom: 15px; line-height: 1.4;">
                Thank you for sharing your concern.<br>
                You can expect a response within one week.
            </h1>
            <div style="font-size: 24px; color: #A12B2A; font-weight: 700; margin-top: 15px;">
                Your report number is: <strong style="font-weight: 700; font-size: 28px;"><?php echo htmlspecialchars($reportNumber); ?></strong>
            </div>
            <p style="margin-top: 20px; color: #A12B2A; font-weight: 400;">
                ⚠️ Please save this report number! You will need it to check your report status.
            </p>
        </div>

        <?php if ($success): ?>
            <div style="background-color: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
                ✅ Report details sent to your email successfully!<br>
                <small>Please check your inbox for your report number and password.</small>
            </div>
            <div style="margin-top: 25px;">
                <a href="/pages/login.php" style="color: #A12B2A; text-decoration: underline; font-size: 15px;">
                    Sign in to My Report
                </a>
                <span style="color: #ccc; margin: 0 10px;">|</span>
                <a href="/pages/language-selection.php" style="color: #A12B2A; text-decoration: underline; font-size: 15px;">
                    Submit Another Report
                </a>
            </div>
        <?php elseif ($codeSent): ?>
            <div style="margin-top: 50px; padding-top: 40px; border-top: 1px solid #e0e0e0;">
                <h2 style="font-size: 18px; color: #333; font-weight: 700; margin-bottom: 10px;">
                    Enter Verification Code
                </h2>
                <p style="font-size: 14px; color: #666; margin-bottom: 15px; line-height: 1.5;">
                    We've sent a 6-digit code to <strong><?php echo htmlspecialchars($_SESSION['email_verification']['email'] ?? ''); ?></strong>
                </p>
                <p style="font-size: 12px; color: #999; margin-bottom: 25px;">
                    Code expires in 10 minutes. Check your inbox and enter the code below.
                </p>

                <?php if ($error): ?>
                    <div style="background-color: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-group">
                        <input type="text" name="verification_code" class="form-input" placeholder="000000" maxlength="6" pattern="[0-9]{6}" style="text-align: center; font-size: 24px; letter-spacing: 8px; font-weight: bold;" required autocomplete="off">
                    </div>
                    <button type="submit" class="btn btn-primary">
                        Verify Code
                    </button>
                </form>

                <form method="POST" action="" style="margin-top: 20px;">
                    <input type="hidden" name="email" value="<?php echo htmlspecialchars($_SESSION['email_verification']['email'] ?? ''); ?>">
                    <button type="submit" style="background: none; border: none; color: #A12B2A; text-decoration: underline; cursor: pointer; font-size: 14px;">
                        Resend Code
                    </button>
                </form>

                <div style="margin-top: 25px;">
                    <a href="/pages/login.php" style="color: #A12B2A; text-decoration: underline; font-size: 15px;">
                        Sign in to My Report
                    </a>
                    <span style="color: #ccc; margin: 0 10px;">|</span>
                    <a href="/pages/language-selection.php" style="color: #A12B2A; text-decoration: underline; font-size: 15px;">
                        Submit Another Report
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div style="margin-top: 50px; padding-top: 40px; border-top: 1px solid #e0e0e0;">
                <h2 style="font-size: 18px; color: #333; font-weight: 700; margin-bottom: 10px;">
                    Receive Report Details via Email (Optional)
                </h2>
                <p style="font-size: 14px; color: #666; margin-bottom: 15px; line-height: 1.5;">
                    Enter your email to receive your report number and password.
                </p>
                <p style="font-size: 12px; color: #999; margin-bottom: 25px;">
                    Your email address will not be stored and remains completely confidential.
                </p>

                <?php if ($error): ?>
                    <div style="background-color: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-group">
                        <input type="email" name="email" class="form-input" placeholder="your.email@example.com" required>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        Send Verification Code
                    </button>
                </form>

                <div style="margin-top: 25px;">
                    <a href="/pages/login.php" style="color: #A12B2A; text-decoration: underline; font-size: 15px;">
                        Sign in to My Report
                    </a>
                    <span style="color: #ccc; margin: 0 10px;">|</span>
                    <a href="/pages/language-selection.php" style="color: #A12B2A; text-decoration: underline; font-size: 15px;">
                        Submit Another Report
                    </a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
