<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/api.php';

// Force LTR layout for this page
$_SESSION['temp_force_ltr'] = true;

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reportNumber = $_POST['report_number'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($reportNumber) || empty($password)) {
        $error = 'Report number and password are required';
    } else {
        $result = reporterLogin($reportNumber, $password);

        if ($result && $result['success']) {
            $_SESSION['access_token'] = $result['data']['access_token'];
            $_SESSION['report_number'] = $reportNumber;
            $_SESSION['report_id'] = $result['data']['reporter']['report_id'];
            header('Location: /pages/dashboard.php');
            exit;
        } else {
            $error = 'Invalid report number or password';
        }
    }
}

$pageTitle = 'Login - ' . PLATFORM_NAME;
?>

<?php include __DIR__ . '/../../includes/header.php'; ?>

<div class="landing-container">
    <div class="left-panel">
        <div class="pattern"></div>

        <!-- Our Commitment Section in Left Panel -->
        <div style="padding: 40px 30px; color: #fff; max-width: 650px;">
            <div style="margin-bottom: 30px;">
                <!-- H2 heading per branding guidelines: Arial Bold -->
                <h2 style="font-family: Arial, 'Helvetica Neue', Helvetica, sans-serif; font-size: 28px; font-weight: 700; margin-bottom: 24px; color: #fff; line-height: 1.3; letter-spacing: -0.01em;">Our Commitment</h2>

                <!-- Body text: Gilroy Regular, 12-16pt, with 1.4-1.6x line height per guidelines -->
                <p style="font-family: Arial, 'Helvetica Neue', Helvetica, sans-serif; font-size: 15px; line-height: 1.6; color: rgba(255,255,255,0.95); margin-bottom: 16px; text-align: left;">
                    Our organization is guided by strong values of integrity, accountability, and ethical conduct. Our Code of Business Conduct reflects our commitment to upholding these values in every aspect of our operations.
                </p>

                <p style="font-family: Arial, 'Helvetica Neue', Helvetica, sans-serif; font-size: 15px; line-height: 1.6; color: rgba(255,255,255,0.95); margin-bottom: 16px; text-align: left;">
                    We believe in fostering a culture where employees and stakeholders feel confident to speak up if they witness or suspect misconduct, policy breaches, or unethical behaviour. Concerns may be raised through any of the available reporting channels — in person, by email to the compliance team, or through the SpeakUp platform.
                </p>

                <p style="font-family: Arial, 'Helvetica Neue', Helvetica, sans-serif; font-size: 15px; line-height: 1.6; color: rgba(255,255,255,0.95); margin-bottom: 16px; text-align: left;">
                    If you prefer to remain anonymous, you may report your concern through this Whistleblowing Platform. All reports are handled confidentially, and your identity will be protected should you choose not to disclose it.
                </p>

                <p style="font-family: Arial, 'Helvetica Neue', Helvetica, sans-serif; font-size: 15px; line-height: 1.6; color: rgba(255,255,255,0.95); margin-bottom: 24px; text-align: left;">
                    Every report is assessed and managed in accordance with the Group's Whistleblowing Policy, which sets out the procedures, safeguards, and principles that ensure concerns are addressed fairly and responsibly.
                </p>

                <!-- Link with Arial Regular -->
                <!-- NOTE: Organizations should replace this href with their own whistleblowing policy document URL -->
                <a href="/assets/docs/whistleblowing-policy.pdf" target="_blank" style="display: inline-block; font-family: Arial, 'Helvetica Neue', Helvetica, sans-serif; color: #fff; text-decoration: none; font-size: 15px; font-weight: 400; transition: all 0.2s ease; position: relative; z-index: 10; cursor: pointer; padding: 8px 0; border-bottom: 2px solid rgba(255,255,255,0.5);" onmouseover="this.style.borderBottomColor='#fff'; this.style.paddingLeft='8px';" onmouseout="this.style.borderBottomColor='rgba(255,255,255,0.5)'; this.style.paddingLeft='0';">
                    View the Whistleblowing Policy →
                </a>
            </div>
        </div>
    </div>

    <div class="right-panel">
        <div class="content-box">
            <div class="logo">
                <img src="/assets/images/logo.png" alt="<?php echo ORG_NAME; ?>" style="max-width: 200px; height: auto; margin: 0 auto; display: block;">
            </div>

            <div class="platform-name"><?php echo PLATFORM_NAME; ?></div>

            <?php if ($error): ?>
                <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label">Report Number</label>
                    <input type="text" name="report_number" class="form-input"
                           placeholder="Enter your 8-digit report number"
                           maxlength="8" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Password</label>
                    <div style="position: relative;">
                        <input type="password" name="password" id="password"
                               class="form-input" placeholder="Enter your password" required>
                        <button type="button" onclick="togglePassword()" id="toggleBtn"
                                style="position: absolute; right: 14px; top: 14px; background: none; border: none; cursor: pointer; padding: 0; display: flex; align-items: center; justify-content: center;">
                            <svg id="eyeIcon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            <svg id="eyeOffIcon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: none;">
                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                <line x1="1" y1="1" x2="23" y2="23"></line>
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">Log in</button>
            </form>

            <div style="text-align: center; margin-top: 20px;">
                <a href="/" class="btn btn-secondary" style="text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 8px;">
                    ← Back to Home
                </a>
            </div>
        </div>
    </div>
</div>

<script>
function togglePassword() {
    const input = document.getElementById('password');
    const eyeIcon = document.getElementById('eyeIcon');
    const eyeOffIcon = document.getElementById('eyeOffIcon');

    if (input.type === 'password') {
        input.type = 'text';
        eyeIcon.style.display = 'none';
        eyeOffIcon.style.display = 'block';
    } else {
        input.type = 'password';
        eyeIcon.style.display = 'block';
        eyeOffIcon.style.display = 'none';
    }
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
