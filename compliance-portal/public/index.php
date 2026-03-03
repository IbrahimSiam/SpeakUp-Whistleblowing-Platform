<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/api.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please enter both username and password';
    } else {
        // Auto-append @example.com if no @ symbol is present
        if (strpos($email, '@') === false) {
            $email = $email . '@example.com';
        }
        $result = complianceLogin($email, $password);

        if (isset($result['success']) && $result['success']) {
            $_SESSION['access_token'] = $result['data']['access_token'];
            $_SESSION['refresh_token'] = $result['data']['refresh_token'];
            $_SESSION['user'] = $result['data']['user'];
            header('Location: /pages/dashboard.php');
            exit;
        } else {
            // Extract error message from error object
            if (isset($result['error']['message'])) {
                $error = $result['error']['message'];
            } elseif (isset($result['error'])) {
                $error = is_array($result['error']) ? 'Invalid credentials. Please try again.' : $result['error'];
            } else {
                $error = 'Invalid credentials. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo PLATFORM_NAME; ?> Compliance Portal</title>
    <link rel="stylesheet" href="/assets/css/style.css?v=<?php echo filemtime(__DIR__ . '/assets/css/style.css'); ?>">
</head>
<body>
    <div class="landing-container">
        <!-- Left Panel with Brand -->
        <div class="left-panel">
            <div class="pattern"></div>
        </div>

        <!-- Right Panel with Login Form -->
        <div class="right-panel">
            <div class="content-box">
                <!-- Logo Section -->
                <div class="logo">
                    <img src="/assets/images/logo.png" alt="<?php echo ORG_NAME; ?>" style="width: 200px; height: auto; margin-bottom: var(--space-base);">
                    <p style="color: hsl(var(--muted-foreground)); font-size: var(--text-sm); margin-top: var(--space-xs);">
                        Compliance Portal
                    </p>
                </div>

                <?php if ($error): ?>
                    <div class="error-message"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <!-- Info Links as Cards -->
                <div style="display: grid; gap: 12px; margin-bottom: 30px;">
                    <!-- How to Use Card -->
                    <a href="/pages/how-to-use.php" style="
                        display: block;
                        padding: 16px 20px;
                        background: white;
                        border: 2px solid #e5e7eb;
                        border-radius: 12px;
                        text-decoration: none;
                        transition: all 0.3s ease;
                        box-shadow: 0 2px 4px rgba(0,0,0,0.04);
                    " onmouseover="this.style.borderColor='#A12B2A'; this.style.background='rgba(161, 43, 42, 0.05)'; this.style.boxShadow='0 4px 12px rgba(161, 43, 42, 0.15)'; this.querySelector('.link-text').style.color='#A12B2A';" onmouseout="this.style.borderColor='#e5e7eb'; this.style.background='white'; this.style.boxShadow='0 2px 4px rgba(0,0,0,0.04)'; this.querySelector('.link-text').style.color='#1F2937';">
                        <div class="link-text" style="font-size: 15px; font-weight: 600; color: #1F2937; transition: color 0.3s ease;">
                            How to Use - Compliance Guide
                        </div>
                    </a>
                </div>

                <!-- Login Form -->
                <form method="POST" action="">
                    <div class="form-group">
                        <label class="form-label">Username</label>
                        <input type="text"
                               name="email"
                               class="form-input"
                               placeholder="Enter your username"
                               required
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Password</label>
                        <div style="position: relative;">
                            <input type="password"
                                   name="password"
                                   id="password"
                                   class="form-input"
                                   placeholder="Enter your password"
                                   required
                                   style="padding-right: 45px;">
                            <button type="button"
                                    onclick="togglePassword()"
                                    style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; padding: 5px; color: hsl(var(--muted-foreground));">
                                <svg id="togglePasswordIcon" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: var(--space-lg);">
                        Sign In
                    </button>
                </form>

                <!-- Footer -->
                <p style="text-align: center; margin-top: var(--space-2xl); color: hsl(var(--muted-foreground)); font-size: var(--text-xs);">
                    &copy; <?php echo date('Y'); ?> SpeakUp Platform. All rights reserved.
                </p>
            </div>
        </div>
    </div>

    <script>
        function togglePassword() {
            const input = document.getElementById('password');
            const icon = document.getElementById('togglePasswordIcon');

            if (input.type === 'password') {
                input.type = 'text';
                // Eye off icon (with slash)
                icon.innerHTML = '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line>';
            } else {
                input.type = 'password';
                // Eye on icon
                icon.innerHTML = '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle>';
            }
        }
    </script>
</body>
</html>
