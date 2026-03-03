<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth-check.php';
require_once __DIR__ . '/../../includes/api.php';

$token = $_SESSION['access_token'];
$user = $_SESSION['user'];

$message = null;
$error = null;

// Connect directly to settings database
try {
    $dsn = "pgsql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=settings_db";
    $pdo = new PDO($dsn, DB_USER, DB_PASSWORD, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    // Fetch current settings
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
    $currentSettings = [];
    while ($row = $stmt->fetch()) {
        $currentSettings[$row['setting_key']] = $row['setting_value'];
    }
} catch (PDOException $e) {
    $error = 'Database connection failed';
    $currentSettings = [];
}

// Default values if not set
$platformName = $currentSettings['platform_name'] ?? PLATFORM_NAME;
$orgName = $currentSettings['org_name'] ?? ORG_NAME;  // Fixed: use 'org_name' to match database key
$supportEmail = $currentSettings['support_email'] ?? '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'general_settings') {
        // Update general settings directly in database
        try {
            $pdo->beginTransaction();

            $updateStmt = $pdo->prepare("
                INSERT INTO settings (setting_key, setting_value, setting_type, description, is_public, updated_at)
                VALUES (:key, :value, 'string', :description, true, CURRENT_TIMESTAMP)
                ON CONFLICT (setting_key)
                DO UPDATE SET setting_value = EXCLUDED.setting_value, updated_at = CURRENT_TIMESTAMP
            ");

            // Update platform name
            $updateStmt->execute([
                'key' => 'platform_name',
                'value' => $_POST['platform_name'] ?? $platformName,
                'description' => 'Platform name'
            ]);

            // Update organization name
            $updateStmt->execute([
                'key' => 'org_name',
                'value' => $_POST['org_name'] ?? $orgName,
                'description' => 'Organization name'
            ]);

            // Update support email
            $updateStmt->execute([
                'key' => 'support_email',
                'value' => $_POST['support_email'] ?? '',
                'description' => 'Support email address'
            ]);

            $pdo->commit();

            $message = 'General settings saved successfully!';
            // Update local values
            $platformName = $_POST['platform_name'];
            $orgName = $_POST['org_name'];
            $supportEmail = $_POST['support_email'];
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = 'Failed to save general settings.';
        }
    }

    elseif ($action === 'change_password') {
        // Validate passwords
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
            $error = 'All password fields are required.';
        } elseif ($newPassword !== $confirmPassword) {
            $error = 'New password and confirmation do not match.';
        } elseif (strlen($newPassword) < 8) {
            $error = 'New password must be at least 8 characters long.';
        } else {
            // Call auth service to change password
            $response = apiRequest(AUTH_SERVICE_URL . '/api/auth/change-password', 'POST', [
                'user_id' => $user['id'],
                'current_password' => $currentPassword,
                'new_password' => $newPassword
            ], $token);

            if ($response && isset($response['success']) && $response['success']) {
                $message = 'Password changed successfully!';
            } else {
                $error = $response['error']['message'] ?? 'Failed to change password. Please check your current password.';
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
    <title>Settings - <?php echo PLATFORM_NAME; ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        /* Settings page specific styles */
        .settings-container {
            max-width: 800px;
        }

        .settings-card {
            background: white;
            border-radius: 14px;
            padding: 30px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
        }

        .settings-card h2 {
            margin-bottom: 25px;
            color: #1F2937;
            font-size: 20px;
            font-weight: 600;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            color: #4B5563;
            font-size: 14px;
            font-weight: 500;
        }

        .form-input {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid #E5E7EB;
            border-radius: 14px;
            font-size: 14px;
            transition: all 0.2s;
        }

        .form-input:focus {
            outline: none;
            border-color: #852325;
            box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.1);
        }

        .btn-primary {
            background: #852325;
            color: white;
            border: none;
            padding: 10px 24px;
            border-radius: 14px;
            font-weight: 500;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-primary:hover {
            background: #15803D;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(22, 163, 74, 0.2);
        }

        .alert {
            padding: 15px 20px;
            border-radius: 14px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .alert-success {
            background: #F0FDF4;
            color: #852325;
            border: 1px solid #BBF7D0;
        }

        .alert-error {
            background: #FEF2F2;
            color: #EF4444;
            border: 1px solid #FECACA;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            margin-bottom: 15px;
        }

        .checkbox-group input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        .password-requirements {
            font-size: 12px;
            color: #6B7280;
            margin-top: 5px;
        }

        .section-disabled {
            opacity: 0.5;
            pointer-events: none;
        }

        .coming-soon {
            background: #F3F4F6;
            color: #6B7280;
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 12px;
            display: inline-block;
            margin-left: 10px;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

        <div class="main-content">
            <div class="top-nav">
                <h1>Settings</h1>
                <?php include __DIR__ . '/../../includes/user-profile-dropdown.php'; ?>
            </div>

            <div class="content-area">
                <div class="settings-container">
                    <?php if ($message): ?>
                        <div class="alert alert-success">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20 6 9 17l-5-5"></path>
                            </svg>
                            <?php echo htmlspecialchars($message); ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($error): ?>
                        <div class="alert alert-error">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="12" x2="12" y1="8" y2="12"></line>
                                <line x1="12" x2="12.01" y1="16" y2="16"></line>
                            </svg>
                            <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>

                    <!-- General Settings -->
                    <div class="settings-card">
                        <h2>General Settings</h2>
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="general_settings">

                            <div class="form-group">
                                <label class="form-label">Platform Name</label>
                                <input type="text" name="platform_name" class="form-input"
                                       value="<?php echo htmlspecialchars($platformName); ?>" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Organization Name</label>
                                <input type="text" name="org_name" class="form-input"
                                       value="<?php echo htmlspecialchars($orgName); ?>" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Support Email</label>
                                <input type="email" name="support_email" class="form-input"
                                       value="<?php echo htmlspecialchars($supportEmail); ?>"
                                       placeholder="support@example.com">
                            </div>

                            <button type="submit" class="btn-primary">Save Changes</button>
                        </form>
                    </div>

                    <!-- Email Notifications (Coming Soon) -->
                    <div class="settings-card section-disabled">
                        <h2>
                            Email Notifications
                            <span class="coming-soon">Coming Soon</span>
                        </h2>
                        <form method="POST" action="">
                            <div class="form-group">
                                <label class="checkbox-group">
                                    <input type="checkbox" name="notify_new_report" checked disabled>
                                    <span>Notify me when a new report is submitted</span>
                                </label>
                            </div>

                            <div class="form-group">
                                <label class="checkbox-group">
                                    <input type="checkbox" name="notify_assignment" checked disabled>
                                    <span>Notify me when a report is assigned to me</span>
                                </label>
                            </div>

                            <div class="form-group">
                                <label class="checkbox-group">
                                    <input type="checkbox" name="notify_messages" disabled>
                                    <span>Notify me of new messages on my reports</span>
                                </label>
                            </div>

                            <button type="submit" class="btn-primary" disabled>Save Preferences</button>
                        </form>
                    </div>

                    <!-- Security Settings -->
                    <div class="settings-card">
                        <h2>Security Settings</h2>
                        <form method="POST" action="" onsubmit="return validatePasswordForm()">
                            <input type="hidden" name="action" value="change_password">

                            <div class="form-group">
                                <label class="form-label">Current Password</label>
                                <input type="password" name="current_password" class="form-input"
                                       id="current_password" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label">New Password</label>
                                <input type="password" name="new_password" class="form-input"
                                       id="new_password" required minlength="8">
                                <div class="password-requirements">
                                    Password must be at least 8 characters long
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Confirm New Password</label>
                                <input type="password" name="confirm_password" class="form-input"
                                       id="confirm_password" required minlength="8">
                            </div>

                            <button type="submit" class="btn-primary">Change Password</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function validatePasswordForm() {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;

            if (newPassword !== confirmPassword) {
                alert('New password and confirmation do not match.');
                return false;
            }

            if (newPassword.length < 8) {
                alert('New password must be at least 8 characters long.');
                return false;
            }

            return true;
        }

        // Auto-hide success/error messages after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
    </script>
</body>
</html>