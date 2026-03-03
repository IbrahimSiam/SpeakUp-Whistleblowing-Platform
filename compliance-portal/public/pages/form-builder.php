<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth-check.php';
require_once __DIR__ . '/../../includes/api.php';

$token = $_SESSION['access_token'];
$user = $_SESSION['user'];

// Check if editing existing form
$formId = isset($_GET['id']) ? intval($_GET['id']) : null;
$existingForm = null;

// Get language from URL parameter (for new forms)
$preselectedLanguage = isset($_GET['lang']) ? $_GET['lang'] : 'en';

if ($formId) {
    // Fetch existing form data - use internal service communication
    $apiUrl = "http://form-builder-service:3009/api/forms/{$formId}";
    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $token,
        'Content-Type: application/json'
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    error_log("Fetching form {$formId} from {$apiUrl}, HTTP Code: {$httpCode}, cURL Error: {$curlError}, Response: " . substr($response, 0, 200));

    $result = json_decode($response, true);
    if ($result && isset($result['success']) && $result['success']) {
        $existingForm = $result['data']['form'];
        error_log("Form loaded successfully: " . $existingForm['name']);
    } else {
        error_log("Failed to load form: " . json_encode($result));
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Form Builder - <?php echo PLATFORM_NAME; ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        /* Design System Colors - Fresh Garden Green Theme */
        :root {
            --primary: #15B67F;
            --primary-hover: #16A34A;
            --primary-light: #F0FDF4;
            --secondary: #22C55E;
            --accent: #14B8A6;
            --text-primary: #1F2937;
            --text-secondary: #6B7280;
            --text-muted: #9CA3AF;
            --border: #E5E7EB;
            --background: #F9FAFB;
            --surface: #FFFFFF;
            --error: #EF4444;
            --warning: #F59E0B;
            --success: #10B981;
            --radius-lg: 14px;
            --radius-xl: 20px;
            --radius-2xl: 28px;
            --shadow-sm: 0 1px 2px 0 rgba(15, 23, 42, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(15, 23, 42, 0.1);
            --shadow-lg: 0 10px 24px rgba(0,0,0,.08);
            --shadow-xl: 0 20px 40px rgba(0,0,0,.12);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            overflow: hidden;
            font-family: Arial, "Helvetica Neue", Helvetica, sans-serif;
            color: var(--text-primary);
        }

        .dashboard-container {
            display: flex;
            height: 100vh;
            flex-direction: column;
            background: var(--background);
        }

        /* Top Bar - Modern & Clean */
        .top-bar {
            background: var(--surface);
            padding: 16px 32px;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--shadow-sm);
            z-index: 10;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from { transform: translateY(-100%); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .form-name {
            font-size: 20px;
            font-weight: 600;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .form-name-input {
            outline: none;
            color: var(--text-primary);
            min-width: 300px;
        }

        .form-name-input:hover {
            background: var(--background);
            border-color: var(--border) !important;
        }

        .form-name-input:focus {
            background: var(--surface);
            border-color: var(--primary) !important;
            box-shadow: 0 0 0 3px rgba(21, 182, 127, 0.1);
        }

        .top-actions {
            display: flex;
            gap: 12px;
            animation: fadeIn 0.5s ease 0.2s both;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Modern Button Styles */
        .btn {
            padding: 10px 20px;
            border-radius: var(--radius-lg);
            font-weight: 500;
            font-size: 14px;
            cursor: pointer;
            border: none;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: var(--shadow-sm);
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .btn:active {
            transform: translateY(0);
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-hover);
            box-shadow: 0 10px 20px rgba(21, 182, 127, 0.3);
        }

        .btn-secondary {
            background: var(--surface);
            color: var(--text-primary);
            border: 1px solid var(--border);
        }

        .btn-secondary:hover {
            background: var(--background);
            border-color: var(--primary);
        }

        .btn-success {
            background: linear-gradient(135deg, var(--secondary), var(--primary));
            color: white;
            box-shadow: 0 4px 12px rgba(34, 197, 94, 0.25);
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(34, 197, 94, 0.35);
        }

        /* Main Content Area */
        .main-content-builder {
            flex: 1;
            display: flex;
            overflow: hidden;
            position: relative;
        }

        /* Left Panel - Modern Sidebar */
        .left-panel {
            width: 280px;
            background: var(--surface);
            border-right: 1px solid var(--border);
            overflow-y: auto;
            padding: 24px 16px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: var(--shadow-sm);
            animation: slideInLeft 0.4s ease;
        }

        @keyframes slideInLeft {
            from { transform: translateX(-100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        .left-panel.collapsed {
            width: 70px;
            padding: 24px 8px;
        }

        .left-panel.collapsed .panel-title { display: none; }
        .left-panel.collapsed .question-type-label { display: none; }
        .left-panel.collapsed .question-type { justify-content: center; padding: 14px; }

        /* Toggle Sidebar Button */
        .toggle-sidebar {
            position: absolute;
            top: 24px;
            left: 280px;
            z-index: 100;
            background: var(--surface);
            border: 1px solid var(--border);
            border-left: none;
            padding: 12px 10px;
            cursor: pointer;
            border-radius: 0 var(--radius-lg) var(--radius-lg) 0;
            transition: all 0.3s ease;
            box-shadow: var(--shadow-md);
            color: var(--text-secondary);
            font-size: 16px;
        }

        .toggle-sidebar:hover {
            background: var(--primary-light);
            color: var(--primary);
            transform: translateX(3px);
        }

        .toggle-sidebar.collapsed { left: 70px; }

        .panel-title {
            font-size: 12px;
            font-weight: 600;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin-bottom: 20px;
            padding-left: 4px;
        }

        /* Question Type Cards */
        .question-type {
            padding: 14px 16px;
            background: var(--surface);
            border: 2px solid var(--border);
            border-radius: var(--radius-lg);
            margin-bottom: 12px;
            cursor: move;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.2s ease;
            box-shadow: var(--shadow-sm);
        }

        .question-type:hover {
            background: var(--primary-light);
            border-color: var(--primary);
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .question-type:active {
            transform: scale(0.98);
        }

        .question-type.dragging {
            opacity: 0.5;
            transform: scale(0.95);
        }

        .question-type-icon {
            font-size: 20px;
            filter: grayscale(50%);
            transition: filter 0.2s ease;
        }

        .question-type:hover .question-type-icon {
            filter: grayscale(0%);
        }

        .question-type-label {
            font-size: 14px;
            color: var(--text-primary);
            font-weight: 500;
        }

        /* Center Panel */
        .center-panel {
            flex: 1;
            padding: 32px;
            overflow-y: auto;
            background: var(--background);
        }

        .center-panel::-webkit-scrollbar {
            width: 8px;
        }

        .center-panel::-webkit-scrollbar-track {
            background: transparent;
        }

        .center-panel::-webkit-scrollbar-thumb {
            background: var(--border);
            border-radius: 4px;
        }

        .center-panel::-webkit-scrollbar-thumb:hover {
            background: var(--text-muted);
        }

        .form-preview {
            max-width: 900px;
            margin: 0 auto;
            background: var(--surface);
            padding: 48px;
            border-radius: var(--radius-2xl);
            box-shadow: var(--shadow-lg);
            animation: fadeInUp 0.5s ease;
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Section Cards */
        .section {
            margin-bottom: 48px;
            border: 2px dashed transparent;
            padding: 32px;
            border-radius: var(--radius-xl);
            transition: all 0.3s ease;
            background: var(--surface);
        }

        .section:hover {
            border-color: var(--primary);
            background: var(--primary-light);
            box-shadow: 0 0 0 4px rgba(21, 182, 127, 0.1);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 2px solid var(--border);
        }

        .section-title {
            font-size: 20px;
            font-weight: 600;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-actions {
            display: flex;
            gap: 8px;
            opacity: 0;
            transition: opacity 0.2s ease;
        }

        .section:hover .section-actions {
            opacity: 1;
        }

        .icon-btn {
            background: var(--surface);
            border: 1px solid var(--border);
            cursor: pointer;
            font-size: 16px;
            color: var(--text-secondary);
            padding: 8px;
            border-radius: var(--radius-lg);
            transition: all 0.2s ease;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .icon-btn:hover {
            color: var(--primary);
            background: var(--primary-light);
            border-color: var(--primary);
            transform: scale(1.1);
        }

        /* Question Cards */
        .question-item {
            margin-bottom: 24px;
            padding: 24px;
            border: 2px solid var(--border);
            border-radius: var(--radius-xl);
            cursor: pointer;
            transition: all 0.3s ease;
            background: var(--surface);
            position: relative;
            overflow: hidden;
        }

        .question-item::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: var(--primary);
            transform: scaleY(0);
            transition: transform 0.3s ease;
        }

        .question-item:hover {
            border-color: var(--primary);
            box-shadow: var(--shadow-md);
            transform: translateX(4px);
        }

        .question-item:hover::before {
            transform: scaleY(1);
        }

        .question-item.selected {
            border-color: var(--primary);
            border-width: 3px;
            background: linear-gradient(90deg, rgba(21, 182, 127, 0.08) 0%, rgba(21, 182, 127, 0.02) 100%);
            box-shadow: 0 8px 24px rgba(21, 182, 127, 0.2), 0 0 0 4px rgba(21, 182, 127, 0.1);
            transform: translateX(4px);
        }

        .question-item.selected::before {
            transform: scaleY(1);
            width: 6px;
            box-shadow: 0 0 12px rgba(21, 182, 127, 0.5);
        }

        .question-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 16px;
        }

        .question-label {
            font-size: 15px;
            font-weight: 500;
            color: var(--text-primary);
            flex: 1;
            line-height: 1.5;
        }

        .required-badge {
            color: var(--error);
            font-size: 16px;
            margin-left: 6px;
        }

        .question-actions {
            display: flex;
            gap: 6px;
            opacity: 0;
            transition: opacity 0.2s ease;
        }

        .question-item:hover .question-actions {
            opacity: 1;
        }

        .question-preview {
            margin-top: 12px;
        }

        /* Question Preview Form Elements */
        .question-item .question-preview select,
        .question-item .question-preview input[type="text"],
        .question-item .question-preview input[type="email"],
        .question-item .question-preview input[type="date"],
        .question-item .question-preview input[type="file"],
        .question-item .question-preview textarea {
            width: 100% !important;
            padding: 12px 16px !important;
            border: 2px solid var(--border) !important;
            border-radius: var(--radius-lg) !important;
            font-size: 14px !important;
            font-family: inherit !important;
            transition: all 0.2s ease !important;
            background: var(--surface) !important;
            color: var(--text-primary) !important;
            cursor: pointer !important;
            box-sizing: border-box !important;
        }

        /* Select dropdown wrapper positioning */
        .question-item .question-preview {
            position: relative !important;
            display: block !important;
        }

        /* Select wrapper with arrow */
        .question-item .select-wrapper,
        .select-wrapper {
            position: relative !important;
            display: block !important;
            width: 100% !important;
        }

        /* Select element styling - remove all backgrounds */
        .question-item .question-preview select,
        .question-item .select-wrapper select,
        .select-wrapper select {
            appearance: none !important;
            -webkit-appearance: none !important;
            -moz-appearance: none !important;
            background: var(--surface) !important;
            background-color: var(--surface) !important;
            background-image: none !important;
            padding-right: 45px !important;
            font-weight: 500 !important;
            cursor: pointer !important;
            width: 100% !important;
            border: 2px solid rgba(0, 0, 0, 0.1) !important;
            border-radius: 12px !important;
            padding: 12px 45px 12px 16px !important;
            font-size: 14px !important;
            color: var(--text-primary) !important;
            transition: all 0.3s ease !important;
        }

        /* Custom dropdown arrow - CSS triangle */
        .question-item .select-arrow,
        .select-arrow {
            position: absolute !important;
            right: 18px !important;
            top: 50% !important;
            transform: translateY(-50%) !important;
            width: 0 !important;
            height: 0 !important;
            border-left: 6px solid transparent !important;
            border-right: 6px solid transparent !important;
            border-top: 8px solid var(--primary) !important;
            pointer-events: none !important;
            z-index: 2 !important;
            transition: transform 0.3s ease !important;
        }

        /* Rotate arrow when select is focused */
        .select-wrapper select:focus + .select-arrow {
            transform: translateY(-50%) rotate(180deg) !important;
        }

        /* Select dropdown options styling */
        .question-item .question-preview select option {
            padding: 12px !important;
            background: var(--surface) !important;
            color: var(--text-primary) !important;
        }

        .question-item .question-preview select option:hover,
        .question-item .question-preview select option:checked {
            background: linear-gradient(90deg, rgba(21, 182, 127, 0.15) 0%, rgba(21, 182, 127, 0.05) 100%) !important;
            color: var(--primary) !important;
            font-weight: 600 !important;
        }

        .question-preview textarea {
            min-height: 100px;
            resize: vertical;
            cursor: text;
        }

        .question-preview input[type="text"],
        .question-preview input[type="email"],
        .question-preview textarea {
            cursor: text;
        }

        .question-item .question-preview select:hover,
        .question-item .select-wrapper select:hover,
        .select-wrapper select:hover,
        .question-item .question-preview input:hover,
        .question-item .question-preview textarea:hover {
            border-color: var(--primary) !important;
            background: rgba(21, 182, 127, 0.02) !important;
        }

        .question-item .question-preview select:focus,
        .question-item .select-wrapper select:focus,
        .select-wrapper select:focus,
        .question-item .question-preview input:focus,
        .question-item .question-preview textarea:focus {
            outline: none !important;
            border-color: var(--primary) !important;
            border-width: 2px !important;
            box-shadow: 0 0 0 4px rgba(21, 182, 127, 0.15), 0 4px 12px rgba(21, 182, 127, 0.1) !important;
            background: rgba(21, 182, 127, 0.03) !important;
        }


        /* Radio and Checkbox Options */
        .question-preview .radio-option,
        .question-preview .checkbox-option {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            margin-bottom: 8px;
            border-radius: var(--radius-lg);
            transition: background 0.2s ease;
        }

        .question-preview .radio-option:hover,
        .question-preview .checkbox-option:hover {
            background: var(--background);
        }

        .question-preview input[type="radio"],
        .question-preview input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: var(--primary);
        }

        .question-preview .radio-option label,
        .question-preview .checkbox-option label {
            cursor: pointer;
            user-select: none;
            font-size: 14px;
            color: var(--text-primary);
        }

        /* Form Elements */
        .form-select, .form-textarea, .property-input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid var(--border);
            border-radius: var(--radius-lg);
            font-size: 14px;
            font-family: inherit;
            transition: all 0.2s ease;
            background: var(--surface);
            color: var(--text-primary);
        }

        .form-select:focus, .form-textarea:focus, .property-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(21, 182, 127, 0.1);
        }

        .form-textarea {
            min-height: 120px;
            resize: vertical;
            line-height: 1.6;
        }

        .radio-option {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 10px;
            padding: 8px;
            border-radius: var(--radius-lg);
            transition: background 0.2s ease;
        }

        .radio-option:hover {
            background: var(--primary-light);
        }

        /* Add Button */
        .add-button {
            width: 100%;
            padding: 16px;
            background: var(--surface);
            border: 2px dashed var(--border);
            border-radius: var(--radius-xl);
            color: var(--text-secondary);
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .add-button:hover {
            border-color: var(--primary);
            color: var(--primary);
            background: var(--primary-light);
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        /* Right Panel */
        .right-panel {
            width: 380px;
            background: var(--surface);
            border-left: 1px solid var(--border);
            overflow-y: auto;
            padding: 24px;
            box-shadow: var(--shadow-sm);
            animation: slideInRight 0.4s ease;
        }

        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        .right-panel::-webkit-scrollbar {
            width: 6px;
        }

        .right-panel::-webkit-scrollbar-thumb {
            background: var(--border);
            border-radius: 3px;
        }

        .property-section {
            margin-bottom: 24px;
            animation: fadeIn 0.3s ease;
        }

        .property-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: var(--text-secondary);
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            color: var(--text-primary);
            cursor: pointer;
            padding: 10px;
            border-radius: var(--radius-lg);
            transition: background 0.2s ease;
        }

        .checkbox-label:hover {
            background: var(--primary-light);
        }

        .option-list { margin-top: 12px; }

        .option-item {
            display: flex;
            gap: 10px;
            margin-bottom: 12px;
            align-items: center;
            animation: slideInUp 0.3s ease;
        }

        @keyframes slideInUp {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .option-input {
            flex: 1;
            padding: 10px 14px;
            border: 2px solid var(--border);
            border-radius: var(--radius-lg);
            font-size: 14px;
            transition: all 0.2s ease;
        }

        .option-input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(21, 182, 127, 0.1);
        }

        .btn-small {
            padding: 8px 14px;
            font-size: 16px;
            border-radius: var(--radius-lg);
            background: var(--surface);
            border: 1px solid var(--border);
            color: var(--error);
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-small:hover {
            background: var(--error);
            color: white;
            border-color: var(--error);
            transform: rotate(90deg) scale(1.1);
        }

        @media (max-width: 1200px) { .right-panel { display: none; } }
        @media (max-width: 768px) { .left-panel { display: none; } }

        /* Notification System */
        .notification-container {
            position: fixed;
            top: 80px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 10000;
            pointer-events: none;
        }

        .notification {
            background: white;
            border-radius: 12px;
            padding: 16px 24px;
            margin-bottom: 12px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.12);
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 400px;
            max-width: 600px;
            pointer-events: auto;
            animation: slideDown 0.3s ease, fadeOut 0.3s ease 2.7s;
            border-left: 4px solid var(--primary);
        }

        .notification.success {
            border-left-color: var(--primary);
            background: linear-gradient(90deg, rgba(21, 182, 127, 0.05) 0%, white 100%);
        }

        .notification.error {
            border-left-color: var(--error);
            background: linear-gradient(90deg, rgba(239, 68, 68, 0.05) 0%, white 100%);
        }

        .notification.warning {
            border-left-color: #F59E0B;
            background: linear-gradient(90deg, rgba(245, 158, 11, 0.05) 0%, white 100%);
        }

        .notification-icon {
            font-size: 24px;
            flex-shrink: 0;
        }

        .notification-content {
            flex: 1;
        }

        .notification-title {
            font-weight: 600;
            font-size: 15px;
            color: var(--text-primary);
            margin-bottom: 2px;
        }

        .notification-message {
            font-size: 14px;
            color: var(--text-secondary);
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeOut {
            to {
                opacity: 0;
                transform: translateY(-10px);
            }
        }
    </style>
</head>
<body>
    <!-- Notification Container -->
    <div class="notification-container" id="notificationContainer"></div>

    <!-- Custom Confirmation Modal -->
    <div class="modal-overlay" id="confirmModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0, 0, 0, 0.5); backdrop-filter: blur(4px); z-index: 9999; align-items: center; justify-content: center;">
        <div class="modal-content" style="background: white; border-radius: 28px; box-shadow: 0 20px 40px rgba(0,0,0,.12); max-width: 480px; width: 90%; padding: 32px; animation: modalSlideIn 0.3s ease-out;">
            <div class="modal-icon" style="width: 56px; height: 56px; margin: 0 auto 20px; background: linear-gradient(135deg, #F0FDF4, #E0F2FE); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 28px;">⚠️</div>
            <h3 class="modal-title" id="modalTitle" style="font-size: 20px; font-weight: 600; color: #1F2937; text-align: center; margin-bottom: 12px;">Confirm Action</h3>
            <p class="modal-message" id="modalMessage" style="color: #6B7280; text-align: center; line-height: 1.6; margin-bottom: 28px; font-size: 15px;">Are you sure?</p>
            <div class="modal-actions" style="display: flex; gap: 12px;">
                <button class="modal-btn modal-btn-secondary" onclick="closeConfirmModal()" style="flex: 1; padding: 12px 24px; border: 1px solid #E5E7EB; background: #F9FAFB; color: #6B7280; border-radius: 14px; font-weight: 600; font-size: 15px; cursor: pointer; transition: all 0.2s ease;">Cancel</button>
                <button class="modal-btn modal-btn-primary" id="modalConfirmBtn" style="flex: 1; padding: 12px 24px; border: none; background: linear-gradient(135deg, #15B67F, #16A34A); color: white; border-radius: 14px; font-weight: 600; font-size: 15px; cursor: pointer; transition: all 0.2s ease; box-shadow: 0 4px 12px rgba(21, 182, 127, 0.3);">Confirm</button>
            </div>
        </div>
    </div>

    <div class="dashboard-container">
        <!-- Top Bar -->
        <div class="top-bar">
            <div style="display: flex; align-items: center; gap: 16px;">
                <a href="/pages/forms.php" class="btn btn-secondary" style="text-decoration: none;">← Back to Forms</a>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span style="font-size: 20px;">📝</span>
                    <input type="text" id="formNameInput" class="form-name-input" value="<?php echo $existingForm ? htmlspecialchars($existingForm['name']) : 'Whistleblowing Report Form'; ?>" placeholder="Enter form name..." style="font-size: 18px; font-weight: 600; border: 2px solid transparent; padding: 8px 12px; border-radius: 8px; background: transparent; transition: all 0.2s;">
                    <?php if ($formId && !$existingForm): ?>
                        <span style="color: red; font-size: 12px;">⚠️ Form not loaded</span>
                    <?php endif; ?>
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span style="font-size: 14px; color: #6B7280;">Language:</span>
                    <select id="formLanguageSelect" style="font-size: 14px; font-weight: 500; border: 2px solid #E5E7EB; padding: 8px 12px; border-radius: 8px; background: white; cursor: pointer; transition: all 0.2s;">
                        <?php
                        $formLanguage = $existingForm ? $existingForm['language_code'] : $preselectedLanguage;
                        ?>
                        <option value="en" <?php echo ($formLanguage === 'en') ? 'selected' : ''; ?>>English</option>
                        <option value="ar" <?php echo ($formLanguage === 'ar') ? 'selected' : ''; ?>>العربية (Arabic)</option>
                    </select>
                </div>
            </div>
            <div class="top-actions">
                <button class="btn btn-secondary">Preview</button>
                <?php if ($existingForm && $existingForm['status'] === 'active'): ?>
                    <button class="btn btn-primary">Save</button>
                <?php else: ?>
                    <button class="btn btn-secondary">Save Draft</button>
                <?php endif; ?>
                <?php if (!$existingForm || $existingForm['status'] !== 'active'): ?>
                    <button class="btn btn-success">Set as Active</button>
                <?php else: ?>
                    <button class="btn btn-success" disabled style="opacity: 0.6; cursor: not-allowed;">✓ Currently Active</button>
                <?php endif; ?>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content-builder">
            <!-- Toggle Sidebar Button -->
            <button class="toggle-sidebar" id="toggleSidebar" title="Toggle Sidebar">◀</button>

            <!-- Left Panel - Question Types -->
            <div class="left-panel" id="leftPanel">
                <div class="panel-title">Question Types</div>

                <div class="question-type" draggable="true">
                    <span class="question-type-icon">📝</span>
                    <span class="question-type-label">Text Input</span>
                </div>

                <div class="question-type" draggable="true">
                    <span class="question-type-icon">📄</span>
                    <span class="question-type-label">Text Area</span>
                </div>

                <div class="question-type" draggable="true">
                    <span class="question-type-icon">▼</span>
                    <span class="question-type-label">Dropdown</span>
                </div>

                <div class="question-type" draggable="true">
                    <span class="question-type-icon">○</span>
                    <span class="question-type-label">Radio Buttons</span>
                </div>

                <div class="question-type" draggable="true">
                    <span class="question-type-icon">☑</span>
                    <span class="question-type-label">Checkboxes</span>
                </div>

                <div class="question-type" draggable="true">
                    <span class="question-type-icon">📧</span>
                    <span class="question-type-label">Email</span>
                </div>

                <div class="question-type" draggable="true">
                    <span class="question-type-icon">📅</span>
                    <span class="question-type-label">Date Picker</span>
                </div>

                <div class="question-type" draggable="true">
                    <span class="question-type-icon">📎</span>
                    <span class="question-type-label">File Upload</span>
                </div>

                <div class="question-type" draggable="true">
                    <span class="question-type-icon">──</span>
                    <span class="question-type-label">Divider</span>
                </div>

                <div class="question-type" draggable="true">
                    <span class="question-type-icon">📋</span>
                    <span class="question-type-label">Heading</span>
                </div>
            </div>

            <!-- Center Panel - Form Preview -->
            <div class="center-panel">
                <div class="form-preview">
                    <!-- Section 1 -->
                    <div class="section">
                        <div class="section-header">
                            <div class="section-title">Section 1: Basic Information</div>
                            <div class="section-actions">
                                <button class="icon-btn" title="Edit Section">✏️</button>
                                <button class="icon-btn" title="Move Up">⬆️</button>
                                <button class="icon-btn" title="Move Down">⬇️</button>
                                <button class="icon-btn" title="Delete Section">🗑️</button>
                            </div>
                        </div>

                        <!-- Question 1 -->
                        <div class="question-item selected">
                            <div class="question-header">
                                <div class="question-label">
                                    Please select the category that best defines the issue
                                    <span class="required-badge">*</span>
                                </div>
                                <div class="question-actions">
                                    <button class="icon-btn" title="Move Up">⬆️</button>
                                    <button class="icon-btn" title="Move Down">⬇️</button>
                                    <button class="icon-btn" title="Duplicate">📋</button>
                                    <button class="icon-btn" title="Delete">🗑️</button>
                                </div>
                            </div>
                            <div class="question-preview">
                                <select class="form-select">
                                    <option>Select an option from the list</option>
                                    <option>Fraud or Corruption</option>
                                    <option>Harassment or Discrimination</option>
                                    <option>Safety Violation</option>
                                    <option>Environmental Violation</option>
                                </select>
                            </div>
                        </div>

                        <!-- Question 2 -->
                        <div class="question-item">
                            <div class="question-header">
                                <div class="question-label">
                                    How did you become aware of this violation?
                                    <span class="required-badge">*</span>
                                </div>
                                <div class="question-actions">
                                    <button class="icon-btn">⬆️</button>
                                    <button class="icon-btn">⬇️</button>
                                    <button class="icon-btn">📋</button>
                                    <button class="icon-btn">🗑️</button>
                                </div>
                            </div>
                            <div class="question-preview">
                                <select class="form-select">
                                    <option>Select an option from the list</option>
                                    <option>I witnessed it directly</option>
                                    <option>I was told by someone</option>
                                    <option>I found documentation</option>
                                    <option>Other</option>
                                </select>
                            </div>
                        </div>

                        <!-- Question 3 -->
                        <div class="question-item">
                            <div class="question-header">
                                <div class="question-label">
                                    Please describe the incident in detail
                                    <span class="required-badge">*</span>
                                </div>
                                <div class="question-actions">
                                    <button class="icon-btn">⬆️</button>
                                    <button class="icon-btn">⬇️</button>
                                    <button class="icon-btn">📋</button>
                                    <button class="icon-btn">🗑️</button>
                                </div>
                            </div>
                            <div class="question-preview">
                                <textarea class="form-textarea" placeholder="Provide detailed information..."></textarea>
                            </div>
                        </div>

                        <button class="add-button">+ Add Question</button>
                    </div>

                    <!-- Section 2 -->
                    <div class="section">
                        <div class="section-header">
                            <div class="section-title">Section 2: Additional Details</div>
                            <div class="section-actions">
                                <button class="icon-btn">✏️</button>
                                <button class="icon-btn">⬆️</button>
                                <button class="icon-btn">⬇️</button>
                                <button class="icon-btn">🗑️</button>
                            </div>
                        </div>

                        <!-- Question 4 -->
                        <div class="question-item">
                            <div class="question-header">
                                <div class="question-label">
                                    Has anyone else witnessed this incident?
                                    <span class="required-badge">*</span>
                                </div>
                                <div class="question-actions">
                                    <button class="icon-btn">⬆️</button>
                                    <button class="icon-btn">⬇️</button>
                                    <button class="icon-btn">📋</button>
                                    <button class="icon-btn">🗑️</button>
                                </div>
                            </div>
                            <div class="question-preview">
                                <div class="radio-option">
                                    <input type="radio" name="witnesses">
                                    <label>Yes</label>
                                </div>
                                <div class="radio-option">
                                    <input type="radio" name="witnesses">
                                    <label>No</label>
                                </div>
                                <div class="radio-option">
                                    <input type="radio" name="witnesses">
                                    <label>I don't know</label>
                                </div>
                            </div>
                        </div>

                        <button class="add-button">+ Add Question</button>
                    </div>

                    <button class="add-button">+ Add Section</button>
                </div>
            </div>

            <!-- Right Panel - Question Properties -->
            <div class="right-panel">
                <div class="panel-title">Question Properties</div>

                <div class="property-section">
                    <label class="property-label">Question Label</label>
                    <input type="text" class="property-input" value="Please select the category that best defines the issue">
                </div>

                <div class="property-section">
                    <label class="property-label">Question Type</label>
                    <select class="property-input">
                        <option>Text Input</option>
                        <option>Text Area</option>
                        <option selected>Dropdown</option>
                        <option>Radio Buttons</option>
                        <option>Checkboxes</option>
                        <option>Date Picker</option>
                        <option>File Upload</option>
                    </select>
                </div>

                <div class="property-section">
                    <label class="property-label">Placeholder Text</label>
                    <input type="text" class="property-input" value="Select an option from the list">
                </div>

                <div class="property-section">
                    <label class="property-label">Help Text</label>
                    <input type="text" class="property-input" placeholder="Additional instructions...">
                </div>

                <div class="property-section">
                    <label class="checkbox-label">
                        <input type="checkbox" checked>
                        Required Field
                    </label>
                </div>

                <div class="property-section">
                    <label class="property-label">Options</label>
                    <div class="option-list">
                        <div class="option-item">
                            <input type="text" class="option-input" value="Fraud or Corruption">
                            <button class="btn btn-secondary btn-small">×</button>
                        </div>
                        <div class="option-item">
                            <input type="text" class="option-input" value="Harassment or Discrimination">
                            <button class="btn btn-secondary btn-small">×</button>
                        </div>
                        <div class="option-item">
                            <input type="text" class="option-input" value="Safety Violation">
                            <button class="btn btn-secondary btn-small">×</button>
                        </div>
                        <div class="option-item">
                            <input type="text" class="option-input" value="Environmental Violation">
                            <button class="btn btn-secondary btn-small">×</button>
                        </div>
                    </div>
                    <button class="add-button" style="margin-top: 10px;">+ Add Option</button>
                </div>

                <div class="property-section" id="conditionalLogicSection" style="border-top: 2px solid var(--border); padding-top: 16px; margin-top: 16px;">
                    <label class="property-label" style="display: flex; align-items: center; gap: 8px;">
                        <span>⚡</span>
                        <span>Conditional Logic</span>
                    </label>
                    <p style="font-size: 12px; color: var(--text-secondary); margin-bottom: 12px;">Show this question only if a previous answer matches</p>

                    <label class="checkbox-label" style="margin-bottom: 12px;">
                        <input type="checkbox" id="enableConditionalLogic">
                        Enable conditional display
                    </label>

                    <div id="conditionalLogicConfig" style="display: none; padding: 12px; background: var(--background); border-radius: 8px; margin-top: 12px;">
                        <div style="margin-bottom: 12px;">
                            <label class="property-label" style="font-size: 13px;">Show this question if:</label>
                            <select id="conditionalSourceQuestion" class="property-input" style="margin-top: 6px;">
                                <option value="">Select a question...</option>
                            </select>
                        </div>

                        <div style="margin-bottom: 12px;">
                            <label class="property-label" style="font-size: 13px;">Answer equals:</label>
                            <select id="conditionalAnswerValue" class="property-input" style="margin-top: 6px;">
                                <option value="">Select an answer...</option>
                            </select>
                        </div>
                    </div>
                </div>

                <button class="btn btn-primary" style="width: 100%; margin-top: 20px;">Save Question</button>
            </div>
        </div>
    </div>

    <script>
        // Notification System
        function showNotification(type, title, message) {
            const container = document.getElementById('notificationContainer');
            const notification = document.createElement('div');
            notification.className = `notification ${type}`;

            const icons = {
                success: '✓',
                error: '✕',
                warning: '⚠'
            };

            notification.innerHTML = `
                <div class="notification-icon">${icons[type] || '•'}</div>
                <div class="notification-content">
                    <div class="notification-title">${title}</div>
                    <div class="notification-message">${message}</div>
                </div>
            `;

            container.appendChild(notification);

            // Auto remove after 3 seconds
            setTimeout(() => {
                notification.remove();
            }, 3000);
        }

        // Check if editing existing form
        const editingFormId = <?php echo $formId ? $formId : 'null'; ?>;
        const existingFormData = <?php echo $existingForm ? json_encode($existingForm, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : 'null'; ?>;

        let formData = {
            name: 'Whistleblowing Report Form',
            sections: []
        };

        // Add Option functionality
        document.addEventListener('DOMContentLoaded', function() {
            initializeFormBuilder();

            // Load existing form data if editing
            if (existingFormData) {
                loadExistingForm(existingFormData);
            } else {
                // Clear the default HTML preview for new forms - start with blank canvas
                const formPreview = document.querySelector('.form-preview');
                if (formPreview) {
                    formPreview.innerHTML = '<button class="add-button">+ Add Section</button>';
                    attachButtonHandlers();
                }
            }
        });

        function initializeFormBuilder() {
            // Sidebar toggle functionality
            const toggleBtn = document.getElementById('toggleSidebar');
            const leftPanel = document.getElementById('leftPanel');

            toggleBtn.addEventListener('click', function() {
                leftPanel.classList.toggle('collapsed');
                toggleBtn.classList.toggle('collapsed');

                if (leftPanel.classList.contains('collapsed')) {
                    toggleBtn.textContent = '▶';
                    toggleBtn.title = 'Expand Sidebar';
                } else {
                    toggleBtn.textContent = '◀';
                    toggleBtn.title = 'Collapse Sidebar';
                }
            });

            // Handle "Add Option" button click
            attachButtonHandlers();

            // Handle option removal
            document.addEventListener('click', function(e) {
                if (e.target.classList.contains('btn-small') && e.target.textContent === '×') {
                    const optionItem = e.target.closest('.option-item');
                    if (optionItem) {
                        // Check if there are more than 2 options
                        const optionList = optionItem.closest('.option-list');
                        const optionCount = optionList.querySelectorAll('.option-item').length;

                        if (optionCount <= 2) {
                            showNotification('warning', 'Validation Error', 'You must have at least 2 options');
                            return;
                        }

                        // Remove option without confirmation
                        optionItem.remove();
                        updatePreview();
                    }
                }

                // Handle delete question
                if (e.target.classList.contains('icon-btn') && e.target.title === 'Delete') {
                    const questionItem = e.target.closest('.question-item');
                    if (questionItem) {
                        showConfirmModal(
                            'Delete Question',
                            'Are you sure you want to delete this question? This action cannot be undone.',
                            function() {
                                questionItem.remove();
                            }
                        );
                    }
                }

                // Handle delete section
                if (e.target.classList.contains('icon-btn') && e.target.title === 'Delete Section') {
                    const section = e.target.closest('.section');
                    if (section) {
                        showConfirmModal(
                            'Delete Section',
                            'Are you sure you want to delete this section and all its questions? This action cannot be undone.',
                            function() {
                                section.remove();
                            }
                        );
                    }
                }

                // Handle edit section
                if (e.target.classList.contains('icon-btn') && e.target.title === 'Edit Section') {
                    e.stopPropagation();
                    const section = e.target.closest('.section');
                    if (section) {
                        const sectionTitle = section.querySelector('.section-title');
                        const currentTitle = sectionTitle.textContent.trim();

                        // Create an inline input field for editing
                        const input = document.createElement('input');
                        input.type = 'text';
                        input.value = currentTitle;
                        input.className = 'section-title-edit';
                        input.style.cssText = `
                            width: 100%;
                            padding: 8px;
                            font-size: 16px;
                            font-weight: 600;
                            border: 2px solid #4CAF50;
                            border-radius: 4px;
                            outline: none;
                            background: white;
                        `;

                        // Save the original title element
                        const originalElement = sectionTitle.cloneNode(true);

                        // Replace the title with the input
                        sectionTitle.replaceWith(input);
                        input.focus();
                        input.select();

                        // Function to save the changes
                        const saveEdit = () => {
                            const newTitle = input.value.trim();
                            if (newTitle !== '') {
                                const newTitleElement = document.createElement('div');
                                newTitleElement.className = 'section-title';
                                newTitleElement.textContent = newTitle;
                                input.replaceWith(newTitleElement);
                            } else {
                                // Restore original if empty
                                input.replaceWith(originalElement);
                            }
                        };

                        // Save on Enter key
                        input.addEventListener('keydown', (e) => {
                            if (e.key === 'Enter') {
                                e.preventDefault();
                                saveEdit();
                            } else if (e.key === 'Escape') {
                                // Cancel on Escape
                                input.replaceWith(originalElement);
                            }
                        });

                        // Save on blur (clicking outside)
                        input.addEventListener('blur', saveEdit);
                    }
                }

                // Handle move up question
                const moveUpBtn = e.target.classList.contains('icon-btn') ? e.target : e.target.closest('.icon-btn');
                if (moveUpBtn && moveUpBtn.title === 'Move Up' && !e.target.closest('.section-actions')) {
                    e.stopPropagation();
                    const questionItem = moveUpBtn.closest('.question-item');
                    if (questionItem) {
                        const previousQuestion = questionItem.previousElementSibling;
                        if (previousQuestion && previousQuestion.classList.contains('question-item')) {
                            questionItem.parentNode.insertBefore(questionItem, previousQuestion);
                        }
                    }
                }

                // Handle move down question
                const moveDownBtn = e.target.classList.contains('icon-btn') ? e.target : e.target.closest('.icon-btn');
                if (moveDownBtn && moveDownBtn.title === 'Move Down' && !e.target.closest('.section-actions')) {
                    e.stopPropagation();
                    const questionItem = moveDownBtn.closest('.question-item');
                    if (questionItem) {
                        const nextQuestion = questionItem.nextElementSibling;
                        if (nextQuestion && nextQuestion.classList.contains('question-item')) {
                            questionItem.parentNode.insertBefore(nextQuestion, questionItem);
                        }
                    }
                }

                // Handle duplicate question
                const duplicateBtn = e.target.classList.contains('icon-btn') ? e.target : e.target.closest('.icon-btn');
                if (duplicateBtn && duplicateBtn.title === 'Duplicate') {
                    e.stopPropagation();
                    const questionItem = duplicateBtn.closest('.question-item');
                    if (questionItem) {
                        const clonedQuestion = questionItem.cloneNode(true);

                        // Update the label to indicate it's a copy
                        const labelElement = clonedQuestion.querySelector('.question-label');
                        if (labelElement) {
                            const currentText = labelElement.textContent.replace('*', '').trim();
                            if (!currentText.includes('(Copy)')) {
                                labelElement.childNodes[0].textContent = currentText + ' (Copy) ';
                            }
                        }

                        // Insert after current question
                        questionItem.parentNode.insertBefore(clonedQuestion, questionItem.nextSibling);

                        // Add click handler to the cloned question
                        clonedQuestion.addEventListener('click', function(e) {
                            if (e.target.closest('.question-actions')) {
                                return;
                            }
                            document.querySelectorAll('.question-item').forEach(q => q.classList.remove('selected'));
                            this.classList.add('selected');
                            loadQuestionProperties(this);
                        });
                    }
                }

                // Handle move up section (but check it's a section action, not question action)
                const sectionMoveUpBtn = e.target.classList.contains('icon-btn') ? e.target : e.target.closest('.icon-btn');
                if (sectionMoveUpBtn && sectionMoveUpBtn.title === 'Move Up' && e.target.closest('.section-actions')) {
                    e.stopPropagation();
                    const section = sectionMoveUpBtn.closest('.section');
                    if (section) {
                        const previousSection = section.previousElementSibling;
                        if (previousSection && previousSection.classList.contains('section')) {
                            section.parentNode.insertBefore(section, previousSection);
                        }
                    }
                }

                // Handle move down section
                const sectionMoveDownBtn = e.target.classList.contains('icon-btn') ? e.target : e.target.closest('.icon-btn');
                if (sectionMoveDownBtn && sectionMoveDownBtn.title === 'Move Down' && e.target.closest('.section-actions')) {
                    e.stopPropagation();
                    const section = sectionMoveDownBtn.closest('.section');
                    if (section) {
                        const nextSection = section.nextElementSibling;
                        // Make sure we're not moving past the "Add Section" button
                        if (nextSection && nextSection.classList.contains('section')) {
                            section.parentNode.insertBefore(nextSection, section);
                        }
                    }
                }
            });

            // Handle option input changes and question label changes
            document.addEventListener('input', function(e) {
                if (e.target.classList.contains('option-input')) {
                    updatePreview();
                }
                // Update when question label or type changes in right panel
                if (e.target.classList.contains('property-input')) {
                    updatePreview();
                }
            });

            // Also handle changes on select dropdowns and checkboxes
            document.addEventListener('change', function(e) {
                if (e.target.classList.contains('property-input')) {
                    updatePreview();
                }
                // Handle required checkbox changes
                if (e.target.type === 'checkbox' && e.target.closest('.right-panel')) {
                    updatePreview();
                }
            });

            // Question selection
            document.querySelectorAll('.question-item').forEach(item => {
                item.addEventListener('click', function(e) {
                    // Prevent event bubbling
                    e.stopPropagation();
                    document.querySelectorAll('.question-item').forEach(q => q.classList.remove('selected'));
                    this.classList.add('selected');
                    loadQuestionProperties(this);
                });
            });

            // Section click handler - select first question in section
            document.querySelectorAll('.section').forEach(section => {
                section.addEventListener('click', function(e) {
                    // Only trigger if clicking on section itself, not on questions
                    if (e.target.closest('.question-item')) {
                        return; // Let the question click handler take over
                    }

                    // Find first question in this section
                    const firstQuestion = this.querySelector('.question-item');
                    if (firstQuestion) {
                        // Deselect all questions
                        document.querySelectorAll('.question-item').forEach(q => q.classList.remove('selected'));
                        // Select first question
                        firstQuestion.classList.add('selected');
                        loadQuestionProperties(firstQuestion);
                    }
                });
            });

            // Save Question button handler
            const saveQuestionBtn = document.querySelector('.right-panel .btn-primary');
            if (saveQuestionBtn) {
                saveQuestionBtn.addEventListener('click', function() {
                    const selectedQuestion = document.querySelector('.question-item.selected');
                    if (!selectedQuestion) {
                        showNotification('warning', 'No Question Selected', 'Please select a question to save');
                        return;
                    }

                    // Call updatePreview to ensure all changes are saved
                    updatePreview();

                    // Show confirmation
                    const questionLabel = selectedQuestion.querySelector('.question-label').textContent.replace('*', '').trim();

                    // Visual feedback
                    this.textContent = '✓ Saved';
                    this.style.background = 'var(--success)';

                    setTimeout(() => {
                        this.textContent = 'Save Question';
                        this.style.background = '';
                    }, 1500);

                    // Optionally move to next question or deselect
                    const allQuestions = document.querySelectorAll('.question-item');
                    const currentIndex = Array.from(allQuestions).indexOf(selectedQuestion);

                    if (currentIndex < allQuestions.length - 1) {
                        // Move to next question
                        setTimeout(() => {
                            allQuestions[currentIndex + 1].click();
                        }, 500);
                    }
                });
            }
        }

        function attachButtonHandlers() {
            // Remove old handlers and reattach
            const allButtons = document.querySelectorAll('.add-button');

            allButtons.forEach(button => {
                const newButton = button.cloneNode(true);
                button.parentNode.replaceChild(newButton, button);
            });

            // Attach new handlers
            document.querySelectorAll('.add-button').forEach(button => {
                const buttonText = button.textContent.trim();

                if (buttonText.includes('Add Option')) {
                    button.addEventListener('click', function(e) {
                        e.stopPropagation();
                        addNewOption();
                    });
                } else if (buttonText.includes('Add Question')) {
                    button.addEventListener('click', function(e) {
                        e.stopPropagation();
                        const section = this.closest('.section');
                        addQuestionToSection(section, 'Text Input');
                    });
                } else if (buttonText.includes('Add Section')) {
                    button.addEventListener('click', function(e) {
                        e.stopPropagation();
                        addNewSection();
                    });
                }
            });
        }

        function addNewOption() {
            const optionList = document.querySelector('.option-list');
            const optionCount = optionList.querySelectorAll('.option-item').length;

            const newOption = document.createElement('div');
            newOption.className = 'option-item';
            newOption.innerHTML = `
                <input type="text" class="option-input" value="Option ${optionCount + 1}" placeholder="Enter option text">
                <button class="btn btn-secondary btn-small">×</button>
            `;

            optionList.appendChild(newOption);

            // Focus on the new input
            const newInput = newOption.querySelector('.option-input');
            newInput.focus();
            newInput.select();

            updatePreview();
        }

        // Conditional Logic Handler
        function initConditionalLogic() {
            const enableCheckbox = document.getElementById('enableConditionalLogic');
            const configDiv = document.getElementById('conditionalLogicConfig');
            const sourceQuestionSelect = document.getElementById('conditionalSourceQuestion');
            const answerValueSelect = document.getElementById('conditionalAnswerValue');

            // Toggle config visibility
            enableCheckbox.addEventListener('change', function() {
                configDiv.style.display = this.checked ? 'block' : 'none';
                if (!this.checked) {
                    // Clear conditional logic when disabled
                    const selectedQuestion = document.querySelector('.question-item.selected');
                    if (selectedQuestion) {
                        selectedQuestion.dataset.conditionalLogic = '';
                    }
                }
            });

            // Populate previous questions
            sourceQuestionSelect.addEventListener('focus', function() {
                updatePreviousQuestionsList();
            });

            // When source question changes, load its options
            sourceQuestionSelect.addEventListener('change', function() {
                const selectedQuestionId = this.value;
                if (selectedQuestionId) {
                    loadQuestionOptions(selectedQuestionId);
                } else {
                    answerValueSelect.innerHTML = '<option value="">Select an answer...</option>';
                }
            });

            // Save conditional logic when answer is selected
            answerValueSelect.addEventListener('change', function() {
                saveConditionalLogic();
            });
        }

        function updatePreviousQuestionsList() {
            const sourceQuestionSelect = document.getElementById('conditionalSourceQuestion');
            const selectedQuestion = document.querySelector('.question-item.selected');
            if (!selectedQuestion) return;

            // Get all questions before this one
            const allQuestions = Array.from(document.querySelectorAll('.question-item'));
            const currentIndex = allQuestions.indexOf(selectedQuestion);
            const previousQuestions = allQuestions.slice(0, currentIndex);

            // Clear and populate
            sourceQuestionSelect.innerHTML = '<option value="">Select a question...</option>';

            previousQuestions.forEach((q, idx) => {
                const label = q.querySelector('.question-label')?.textContent.replace('*', '').trim();
                const preview = q.querySelector('.question-preview');

                // Only show questions with options (radio, checkbox, dropdown)
                const hasOptions = preview.querySelector('select, input[type="radio"], input[type="checkbox"]');

                if (hasOptions && label) {
                    const option = document.createElement('option');
                    option.value = `q_${idx}`;
                    option.textContent = label;
                    option.dataset.questionElement = idx;
                    sourceQuestionSelect.appendChild(option);
                }
            });
        }

        function loadQuestionOptions(questionId) {
            const answerValueSelect = document.getElementById('conditionalAnswerValue');
            const allQuestions = Array.from(document.querySelectorAll('.question-item'));
            const questionIndex = parseInt(questionId.replace('q_', ''));
            const questionElement = allQuestions[questionIndex];

            if (!questionElement) return;

            const preview = questionElement.querySelector('.question-preview');
            answerValueSelect.innerHTML = '<option value="">Select an answer...</option>';

            // Get options from the question
            if (preview.querySelector('select')) {
                // Dropdown
                const options = preview.querySelectorAll('option:not(:first-child)');
                options.forEach(opt => {
                    const option = document.createElement('option');
                    option.value = opt.textContent;
                    option.textContent = opt.textContent;
                    answerValueSelect.appendChild(option);
                });
            } else if (preview.querySelector('input[type="radio"]')) {
                // Radio buttons
                const labels = preview.querySelectorAll('.radio-option label');
                labels.forEach(label => {
                    const option = document.createElement('option');
                    option.value = label.textContent;
                    option.textContent = label.textContent;
                    answerValueSelect.appendChild(option);
                });
            } else if (preview.querySelector('input[type="checkbox"]')) {
                // Checkboxes
                const labels = preview.querySelectorAll('.radio-option label');
                labels.forEach(label => {
                    const option = document.createElement('option');
                    option.value = label.textContent;
                    option.textContent = label.textContent;
                    answerValueSelect.appendChild(option);
                });
            }
        }

        function saveConditionalLogic() {
            const selectedQuestion = document.querySelector('.question-item.selected');
            if (!selectedQuestion) return;

            const enableCheckbox = document.getElementById('enableConditionalLogic');
            const sourceQuestionSelect = document.getElementById('conditionalSourceQuestion');
            const answerValueSelect = document.getElementById('conditionalAnswerValue');

            if (enableCheckbox.checked && sourceQuestionSelect.value && answerValueSelect.value) {
                const conditionalLogic = {
                    sourceQuestion: sourceQuestionSelect.value,
                    sourceQuestionLabel: sourceQuestionSelect.options[sourceQuestionSelect.selectedIndex].textContent,
                    answerValue: answerValueSelect.value
                };
                selectedQuestion.dataset.conditionalLogic = JSON.stringify(conditionalLogic);

//                 // Add visual indicator
//                 if (!selectedQuestion.querySelector('.conditional-indicator')) {
//                     const indicator = document.createElement('span');
//                     indicator.className = 'conditional-indicator';
//                     indicator.textContent = '⚡';
//                     indicator.title = 'Has conditional logic';
//                     indicator.style.cssText = 'margin-left: 8px; color: var(--primary); font-size: 16px;';
//                     selectedQuestion.querySelector('.question-label').appendChild(indicator);
//                 }
            } else {
                selectedQuestion.dataset.conditionalLogic = '';
                // Remove all indicators (in case there are duplicates)
                const indicators = selectedQuestion.querySelectorAll('.conditional-indicator');
                indicators.forEach(indicator => indicator.remove());
            }
        }

        function loadConditionalLogicToPanel(questionElement) {
            const enableCheckbox = document.getElementById('enableConditionalLogic');
            const sourceQuestionSelect = document.getElementById('conditionalSourceQuestion');
            const answerValueSelect = document.getElementById('conditionalAnswerValue');
            const configDiv = document.getElementById('conditionalLogicConfig');

            const conditionalData = questionElement.dataset.conditionalLogic;

            if (conditionalData) {
                try {
                    const logic = JSON.parse(conditionalData);
                    enableCheckbox.checked = true;
                    configDiv.style.display = 'block';

                    // Populate previous questions first
                    updatePreviousQuestionsList();

                    // Select the source question
                    sourceQuestionSelect.value = logic.sourceQuestion;

                    // Load and select the answer
                    loadQuestionOptions(logic.sourceQuestion);
                    answerValueSelect.value = logic.answerValue;
                } catch (e) {
                    console.error('Error loading conditional logic:', e);
                }
            } else {
                enableCheckbox.checked = false;
                configDiv.style.display = 'none';
                sourceQuestionSelect.value = '';
                answerValueSelect.innerHTML = '<option value="">Select an answer...</option>';
            }
        }

        // Initialize conditional logic when DOM is ready
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(initConditionalLogic, 100);
        });

        function updatePreview() {
            const selectedQuestion = document.querySelector('.question-item.selected');
            if (!selectedQuestion) return;

            // Get values from right panel
            const questionLabelInput = document.querySelector('.right-panel .property-input[type="text"]');
            const questionTypeSelect = document.querySelector('.right-panel select.property-input');

            if (!questionLabelInput || !questionTypeSelect) return;

            const questionLabel = questionLabelInput.value.trim();
            const questionType = questionTypeSelect.value;

            // Get required checkbox status
            const requiredCheckbox = document.querySelector('.right-panel input[type="checkbox"]');
            const isRequired = requiredCheckbox ? requiredCheckbox.checked : false;

            // Update the question label in the preview
            const questionLabelElement = selectedQuestion.querySelector('.question-label');
            if (questionLabelElement && questionLabel) {
                // Remove existing required badge if any
                const existingBadge = questionLabelElement.querySelector('.required-badge');
                if (existingBadge) {
                    existingBadge.remove();
                }

                // Set the text content
                questionLabelElement.textContent = questionLabel;

                // Add required badge if checkbox is checked
                if (isRequired) {
                    const requiredBadge = document.createElement('span');
                    requiredBadge.className = 'required-badge';
                    requiredBadge.textContent = '*';
                    questionLabelElement.appendChild(document.createTextNode(' '));
                    questionLabelElement.appendChild(requiredBadge);
                }
            }

            // Get options for dropdown/radio/checkbox
            const options = [];
            document.querySelectorAll('.option-input').forEach(input => {
                if (input.value.trim()) {
                    options.push(input.value.trim());
                }
            });

            const preview = selectedQuestion.querySelector('.question-preview');

            if (questionType === 'Text Input') {
                preview.innerHTML = '<input type="text" class="form-input" placeholder="Enter your answer">';
            } else if (questionType === 'Text Area') {
                preview.innerHTML = '<textarea class="form-input" placeholder="Enter your answer"></textarea>';
            } else if (questionType === 'Email') {
                preview.innerHTML = '<input type="email" class="form-input" placeholder="Enter your email">';
            } else if (questionType === 'Date Picker') {
                preview.innerHTML = '<input type="date" class="form-input">';
            } else if (questionType === 'File Upload') {
                preview.innerHTML = '<input type="file" class="form-input">';
            } else if (questionType === 'Dropdown') {
                let optionsHTML = '<option>Select an option from the list</option>';
                options.forEach(opt => {
                    optionsHTML += `<option>${opt}</option>`;
                });
                preview.innerHTML = `<select class="form-select">${optionsHTML}</select>`;
            } else if (questionType === 'Radio Buttons') {
                let radioHTML = '';
                options.forEach((opt, idx) => {
                    radioHTML += `
                        <div class="radio-option">
                            <input type="radio" name="preview_${Date.now()}" id="radio_${idx}">
                            <label for="radio_${idx}">${opt}</label>
                        </div>
                    `;
                });
                preview.innerHTML = radioHTML;
            } else if (questionType === 'Checkboxes') {
                let checkboxHTML = '';
                options.forEach((opt, idx) => {
                    checkboxHTML += `
                        <div class="radio-option">
                            <input type="checkbox" id="check_${idx}">
                            <label for="check_${idx}">${opt}</label>
                        </div>
                    `;
                });
                preview.innerHTML = checkboxHTML;
            }
        }

        function loadQuestionProperties(questionElement) {
            // Loading properties for question

            // Get question details from the selected question
            const questionLabelElement = questionElement.querySelector('.question-label');
            const questionPreview = questionElement.querySelector('.question-preview');
            const requiredBadge = questionElement.querySelector('.required-badge');

            if (!questionLabelElement || !questionPreview) return;

            // Get question label (remove the * if it exists)
            const questionLabel = questionLabelElement.textContent.replace('*', '').trim();
            const isRequired = requiredBadge !== null;

            // Determine question type from preview
            let questionType = 'Text Input';
            let options = [];

            if (questionPreview.querySelector('select')) {
                questionType = 'Dropdown';
                questionPreview.querySelectorAll('option:not(:first-child)').forEach(opt => {
                    options.push(opt.textContent);
                });
            } else if (questionPreview.querySelector('textarea')) {
                questionType = 'Text Area';
            } else if (questionPreview.querySelector('input[type="radio"]')) {
                questionType = 'Radio Buttons';
                questionPreview.querySelectorAll('.radio-option label').forEach(label => {
                    options.push(label.textContent);
                });
            } else if (questionPreview.querySelector('input[type="checkbox"]')) {
                questionType = 'Checkboxes';
                questionPreview.querySelectorAll('.radio-option label').forEach(label => {
                    options.push(label.textContent);
                });
            } else if (questionPreview.querySelector('input[type="email"]')) {
                questionType = 'Email';
            } else if (questionPreview.querySelector('input[type="date"]')) {
                questionType = 'Date Picker';
            } else if (questionPreview.querySelector('input[type="file"]')) {
                questionType = 'File Upload';
            }

            // Update right panel with question properties
            const rightPanel = document.querySelector('.right-panel');

            // Update question label input
            const labelInput = rightPanel.querySelector('.property-input[type="text"]');
            if (labelInput) {
                labelInput.value = questionLabel;
            }

            // Update question type select
            const typeSelect = rightPanel.querySelector('select.property-input');
            if (typeSelect) {
                typeSelect.value = questionType;
            }

            // Update required checkbox
            const requiredCheckbox = rightPanel.querySelector('input[type="checkbox"]');
            if (requiredCheckbox) {
                requiredCheckbox.checked = isRequired;
            }

            // Update options list
            const optionList = rightPanel.querySelector('.option-list');
            if (optionList) {
                // Clear existing options
                optionList.innerHTML = '';

                // Add options from question
                if (options.length > 0) {
                    options.forEach(opt => {
                        const optionItem = document.createElement('div');
                        optionItem.className = 'option-item';
                        optionItem.innerHTML = `
                            <input type="text" class="option-input" value="${opt}">
                            <button class="btn btn-secondary btn-small">×</button>
                        `;
                        optionList.appendChild(optionItem);
                    });
                } else {
                    // Add default empty option
                    const optionItem = document.createElement('div');
                    optionItem.className = 'option-item';
                    optionItem.innerHTML = `
                        <input type="text" class="option-input" value="Option 1">
                        <button class="btn btn-secondary btn-small">×</button>
                    `;
                    optionList.appendChild(optionItem);
                }
            }

            // Show/hide options section based on question type
            const propertySection = optionList?.closest('.property-section');
            if (propertySection) {
                if (questionType === 'Dropdown' || questionType === 'Radio Buttons' || questionType === 'Checkboxes') {
                    propertySection.style.display = 'block';
                } else {
                    propertySection.style.display = 'none';
                }
            }

            // Load conditional logic
            loadConditionalLogicToPanel(questionElement);
        }

        // Drag and drop functionality for question types
        document.querySelectorAll('.question-type').forEach(type => {
            type.addEventListener('dragstart', function(e) {
                e.dataTransfer.effectAllowed = 'copy';
                e.dataTransfer.setData('text/plain', this.querySelector('.question-type-label').textContent);

                // Add dragging class for visual feedback
                this.classList.add('dragging');

                // Create custom drag image (ghost element)
                const dragGhost = document.createElement('div');
                dragGhost.style.position = 'absolute';
                dragGhost.style.top = '-1000px';
                dragGhost.style.left = '-1000px';
                dragGhost.style.padding = '12px 20px';
                dragGhost.style.background = 'linear-gradient(135deg, var(--primary), var(--accent))';
                dragGhost.style.color = 'white';
                dragGhost.style.borderRadius = '12px';
                dragGhost.style.fontSize = '14px';
                dragGhost.style.fontWeight = '600';
                dragGhost.style.boxShadow = '0 8px 24px rgba(21, 182, 127, 0.4)';
                dragGhost.style.display = 'flex';
                dragGhost.style.alignItems = 'center';
                dragGhost.style.gap = '8px';
                dragGhost.style.minWidth = '150px';
                dragGhost.style.whiteSpace = 'nowrap';

                const icon = this.querySelector('.question-type-icon').textContent;
                const label = this.querySelector('.question-type-label').textContent;
                dragGhost.innerHTML = `<span style="font-size: 18px;">${icon}</span><span>${label}</span>`;

                document.body.appendChild(dragGhost);
                e.dataTransfer.setDragImage(dragGhost, 75, 20);

                // Remove ghost element after drag starts
                setTimeout(() => {
                    document.body.removeChild(dragGhost);
                }, 0);
            });

            type.addEventListener('dragend', function(e) {
                // Remove dragging class when drag ends
                this.classList.remove('dragging');
            });
        });

        // Make sections droppable
        document.querySelectorAll('.section').forEach(section => {
            section.addEventListener('dragover', function(e) {
                e.preventDefault();
                e.dataTransfer.dropEffect = 'copy';
            });

            section.addEventListener('drop', function(e) {
                e.preventDefault();
                const questionType = e.dataTransfer.getData('text/plain');

                // Get the position where user dropped
                const afterElement = getDragAfterElement(this, e.clientY);

                addQuestionToSection(this, questionType, afterElement);
            });
        });

        function addQuestionToSection(section, questionType, afterElement = null) {
            const addButton = section.querySelector('.add-button');
            const newQuestion = document.createElement('div');
            newQuestion.className = 'question-item';

            let previewHTML = '';
            switch(questionType) {
                case 'Text Input':
                    previewHTML = '<input type="text" class="property-input" placeholder="Enter text here...">';
                    break;
                case 'Text Area':
                    previewHTML = '<textarea class="form-textarea" placeholder="Enter text here..."></textarea>';
                    break;
                case 'Dropdown':
                    previewHTML = '<div class="select-wrapper"><select class="form-select"><option>Select an option</option></select><span class="select-arrow"></span></div>';
                    break;
                case 'Email':
                    previewHTML = '<input type="email" class="property-input" placeholder="email@example.com">';
                    break;
                case 'Date Picker':
                    previewHTML = '<input type="date" class="property-input">';
                    break;
                case 'File Upload':
                    previewHTML = '<input type="file" class="property-input">';
                    break;
                default:
                    previewHTML = '<input type="text" class="property-input">';
            }

            newQuestion.innerHTML = `
                <div class="question-header">
                    <div class="question-label">
                        New ${questionType} Question
                        <span class="required-badge">*</span>
                    </div>
                    <div class="question-actions">
                        <button class="icon-btn" title="Move Up">⬆️</button>
                        <button class="icon-btn" title="Move Down">⬇️</button>
                        <button class="icon-btn" title="Duplicate">📋</button>
                        <button class="icon-btn" title="Delete">🗑️</button>
                    </div>
                </div>
                <div class="question-preview">
                    ${previewHTML}
                </div>
            `;

            // Insert at the correct position
            if (afterElement == null) {
                // Drop at the end (before the add button)
                section.insertBefore(newQuestion, addButton);
            } else {
                // Drop before the afterElement
                section.insertBefore(newQuestion, afterElement);
            }

            // Select the new question
            document.querySelectorAll('.question-item').forEach(q => q.classList.remove('selected'));
            newQuestion.classList.add('selected');

            // Add click handler
            newQuestion.addEventListener('click', function() {
                document.querySelectorAll('.question-item').forEach(q => q.classList.remove('selected'));
                this.classList.add('selected');
                loadQuestionProperties(this);
            });
        }

        function addNewSection() {
            const formPreview = document.querySelector('.form-preview');
            const sectionCount = formPreview.querySelectorAll('.section').length;

            const newSection = document.createElement('div');
            newSection.className = 'section';
            newSection.innerHTML = `
                <div class="section-header">
                    <div class="section-title">Section ${sectionCount + 1}: New Section</div>
                    <div class="section-actions">
                        <button class="icon-btn" title="Edit Section">✏️</button>
                        <button class="icon-btn" title="Move Up">⬆️</button>
                        <button class="icon-btn" title="Move Down">⬇️</button>
                        <button class="icon-btn" title="Delete Section">🗑️</button>
                    </div>
                </div>
                <button class="add-button">+ Add Question</button>
            `;

            // Find the last "+ Add Section" button
            const allButtons = formPreview.querySelectorAll('.add-button');
            const addSectionButton = Array.from(allButtons).find(btn => btn.textContent.includes('Add Section'));

            if (addSectionButton) {
                formPreview.insertBefore(newSection, addSectionButton);
            } else {
                // If no Add Section button found, just append
                formPreview.appendChild(newSection);
            }

            // Make the new section droppable
            makeDroppable(newSection);

            // Reattach button handlers
            attachButtonHandlers();

            // Scroll to new section
            newSection.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        function makeDroppable(section) {
            section.addEventListener('dragover', function(e) {
                e.preventDefault();
                e.dataTransfer.dropEffect = 'copy';

                // Get the element we're hovering over
                const afterElement = getDragAfterElement(section, e.clientY);
                const draggable = document.querySelector('.dragging');

                // Show visual indicator of where item will be dropped
                if (afterElement == null) {
                    section.appendChild(draggable);
                }
            });

            section.addEventListener('drop', function(e) {
                e.preventDefault();
                const questionType = e.dataTransfer.getData('text/plain');

                // Get the position where user dropped
                const afterElement = getDragAfterElement(section, e.clientY);

                addQuestionToSection(this, questionType, afterElement);
            });
        }

        function getDragAfterElement(section, y) {
            const draggableElements = [...section.querySelectorAll('.question-item:not(.dragging)')];

            return draggableElements.reduce((closest, child) => {
                const box = child.getBoundingClientRect();
                const offset = y - box.top - box.height / 2;

                if (offset < 0 && offset > closest.offset) {
                    return { offset: offset, element: child };
                } else {
                    return closest;
                }
            }, { offset: Number.NEGATIVE_INFINITY }).element;
        }

        function collectFormData() {
            const sections = [];
            document.querySelectorAll('.section').forEach((section, sectionIndex) => {
                const sectionTitle = section.querySelector('.section-title').textContent;
                const questions = [];

                section.querySelectorAll('.question-item').forEach((question, questionIndex) => {
                    const label = question.querySelector('.question-label').textContent.replace('*', '').trim();
                    const isRequired = question.querySelector('.required-badge') !== null;

                    // Get question type from preview
                    const preview = question.querySelector('.question-preview');
                    let questionType = 'text';
                    let options = [];

                    if (preview.querySelector('select')) {
                        questionType = 'dropdown';
                        preview.querySelectorAll('option:not(:first-child)').forEach(opt => {
                            options.push(opt.textContent);
                        });
                    } else if (preview.querySelector('textarea')) {
                        questionType = 'textarea';
                    } else if (preview.querySelector('input[type="radio"]')) {
                        questionType = 'radio';
                        preview.querySelectorAll('.radio-option label').forEach(label => {
                            options.push(label.textContent);
                        });
                    } else if (preview.querySelector('input[type="checkbox"]')) {
                        questionType = 'checkbox';
                        preview.querySelectorAll('.radio-option label').forEach(label => {
                            options.push(label.textContent);
                        });
                    } else if (preview.querySelector('input[type="email"]')) {
                        questionType = 'email';
                    } else if (preview.querySelector('input[type="date"]')) {
                        questionType = 'date';
                    } else if (preview.querySelector('input[type="file"]')) {
                        questionType = 'file';
                    }

                    // Get conditional logic if exists
                    let conditionalLogic = null;
                    if (question.dataset.conditionalLogic) {
                        try {
                            conditionalLogic = JSON.parse(question.dataset.conditionalLogic);
                        } catch (e) {
                            console.error('Error parsing conditional logic:', e);
                        }
                    }

                    questions.push({
                        order: questionIndex + 1,
                        label: label,
                        type: questionType,
                        required: isRequired,
                        options: options,
                        conditionalLogic: conditionalLogic
                    });
                });

                sections.push({
                    order: sectionIndex + 1,
                    title: sectionTitle,
                    questions: questions
                });
            });

            // Get form name from input
            const formName = document.getElementById('formNameInput').value.trim() || 'Untitled Form';

            return {
                name: formName,
                sections: sections
            };
        }

        // Top bar button handlers - select only buttons in top-actions div
        const topButtons = document.querySelectorAll('.top-actions .btn');
        console.log('Found top buttons:', topButtons.length);

        // Store preview window reference
        let previewWindow = null;

        // Preview button
        if (topButtons[0]) {
            topButtons[0].addEventListener('click', function(e) {
                e.preventDefault();
                const data = collectFormData();

                // Open preview window
                previewWindow = window.open('', 'Form Preview', 'width=800,height=600');

                // Build preview HTML using design system
                const previewHTML = buildPreviewHTML(data);

                previewWindow.document.write(previewHTML);
                previewWindow.document.close();
            });
        }

        // Function to build preview HTML matching user portal design
        function buildPreviewHTML(data) {
            let html = '<!DOCTYPE html><html lang="en"><head>';
            html += '<meta charset="UTF-8">';
            html += '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
            html += '<title>Form Preview - ' + escapeHtml(data.name) + '</title>';
            html += '<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">';

            // Add CSS using design system - properly escaped
            html += '<style>';
            html += ':root {';
            html += '  --primary: #15B67F;';
            html += '  --primary-hover: #16A34A;';
            html += '  --primary-light: #F0FDF4;';
            html += '  --surface: #FFFFFF;';
            html += '  --background: #F8FAFC;';
            html += '  --border: #E2E8F0;';
            html += '  --text-primary: #1E293B;';
            html += '  --text-secondary: #64748B;';
            html += '  --error: #EF4444;';
            html += '  --radius-lg: 14px;';
            html += '  --radius-xl: 20px;';
            html += '  --radius-2xl: 28px;';
            html += '}';
            html += '* { box-sizing: border-box; margin: 0; padding: 0; }';
            html += 'body {';
              html += '  font-family: Arial, "Helvetica Neue", Helvetica, sans-serif;';
            html += '  max-width: 900px;';
            html += '  margin: 0 auto;';
            html += '  padding: 40px 20px;';
            html += '  background: var(--background);';
            html += '  color: var(--text-primary);';
            html += '  line-height: 1.6;';
            html += '}';
            html += '.form-container {';
            html += '  background: var(--surface);';
            html += '  padding: 48px;';
            html += '  border-radius: var(--radius-2xl);';
            html += '  box-shadow: 0 10px 24px rgba(0, 0, 0, 0.08);';
            html += '}';
            html += 'h1 { color: var(--primary); margin-bottom: 32px; font-size: 32px; font-weight: 700; }';
            html += '.question { margin-bottom: 28px; }';
            html += '.question-label { font-weight: 500; margin-bottom: 10px; color: var(--text-primary); font-size: 15px; }';
            html += '.required { color: var(--error); margin-left: 4px; }';
            html += 'input[type="text"], input[type="email"], input[type="date"], select, textarea {';
            html += '  width: 100%; padding: 14px 16px; border: 2px solid var(--border);';
            html += '  border-radius: var(--radius-lg); font-size: 14px; font-family: inherit;';
            html += '  transition: all 0.2s ease; background: var(--surface);';
            html += '}';
            html += 'input:focus, select:focus, textarea:focus {';
            html += '  outline: none; border-color: var(--primary);';
            html += '  box-shadow: 0 0 0 4px rgba(21, 182, 127, 0.15);';
            html += '}';
            html += 'textarea { min-height: 120px; resize: vertical; }';
            html += 'select { appearance: none; cursor: pointer; }';
            html += '.radio-option, .checkbox-option {';
            html += '  margin-bottom: 12px; display: flex; align-items: center; gap: 10px; padding: 10px 0;';
            html += '}';
            html += 'input[type="radio"], input[type="checkbox"] {';
            html += '  width: 20px; height: 20px; cursor: pointer; accent-color: var(--primary);';
            html += '}';
            html += '.close-btn {';
            html += '  background: linear-gradient(135deg, var(--primary), var(--primary-hover));';
            html += '  color: white; padding: 14px 32px; border: none;';
            html += '  border-radius: var(--radius-lg); cursor: pointer; margin-top: 32px;';
            html += '  font-weight: 600; font-size: 15px;';
            html += '  box-shadow: 0 10px 24px rgba(21, 182, 127, 0.2);';
            html += '  transition: all 0.2s ease;';
            html += '}';
            html += '.close-btn:hover {';
            html += '  transform: translateY(-2px);';
            html += '  box-shadow: 0 15px 30px rgba(21, 182, 127, 0.3);';
            html += '}';
            html += '</style>';

            html += '</head><body>';
            html += '<div class="form-container">';
            html += '<h1>' + escapeHtml(data.name) + '</h1>';

            // Add questions WITHOUT section titles (as requested)
            if (data.sections && data.sections.length > 0) {
                data.sections.forEach(function(section) {
                    if (section.questions && section.questions.length > 0) {
                        section.questions.forEach(function(question) {
                            html += '<div class="question">';
                            html += '<div class="question-label">' + escapeHtml(question.label);
                            if (question.required) {
                                html += '<span class="required">*</span>';
                            }
                            html += '</div>';

                            // Render appropriate input based on question type
                            switch(question.type) {
                                case 'dropdown':
                                    html += '<select>';
                                    html += '<option value="">Select an option</option>';
                                    if (question.options) {
                                        question.options.forEach(function(opt) {
                                            html += '<option value="' + escapeHtml(opt) + '">' + escapeHtml(opt) + '</option>';
                                        });
                                    }
                                    html += '</select>';
                                    break;
                                case 'textarea':
                                    html += '<textarea placeholder="Enter your answer..."></textarea>';
                                    break;
                                case 'radio':
                                    if (question.options) {
                                        question.options.forEach(function(opt) {
                                            html += '<div class="radio-option">';
                                            html += '<input type="radio" name="' + question.key + '" value="' + escapeHtml(opt) + '">';
                                            html += '<label>' + escapeHtml(opt) + '</label>';
                                            html += '</div>';
                                        });
                                    }
                                    break;
                                case 'checkbox':
                                    if (question.options) {
                                        question.options.forEach(function(opt) {
                                            html += '<div class="checkbox-option">';
                                            html += '<input type="checkbox" value="' + escapeHtml(opt) + '">';
                                            html += '<label>' + escapeHtml(opt) + '</label>';
                                            html += '</div>';
                                        });
                                    }
                                    break;
                                case 'email':
                                    html += '<input type="email" placeholder="email@example.com">';
                                    break;
                                case 'date':
                                    html += '<input type="date">';
                                    break;
                                case 'file':
                                    html += '<input type="file">';
                                    break;
                                default:
                                    html += '<input type="text" placeholder="Enter your answer...">';
                            }

                            html += '</div>';
                        });
                    }
                });
            }

            html += '<button class="close-btn" onclick="window.close()">Close Preview</button>';
            html += '</div>';
            html += '</body></html>';

            return html;
        }

        // Helper function to escape HTML
        function escapeHtml(text) {
            if (!text) return '';
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Save Draft button
        if (topButtons[1]) {
            topButtons[1].addEventListener('click', function(e) {
            e.preventDefault();
            const data = collectFormData();
            // Saving draft

            // Validate form name
            if (!data.name || data.name === '') {
                showNotification('warning', 'Validation Error', 'Please enter a form name');
                document.getElementById('formNameInput').focus();
                return;
            }

            // Show loading
            this.textContent = 'Saving...';
            this.disabled = true;

            // Prepare data for API
            // Keep current status if editing, otherwise set as draft
            const currentStatus = existingFormData ? existingFormData.status : 'draft';
            const languageCode = document.getElementById('formLanguageSelect').value || 'en';
            const apiData = {
                name: data.name,
                description: currentStatus === 'active' ? 'Active form' : 'Draft form',
                language_code: languageCode,
                status: currentStatus,
                sections: data.sections.map(section => ({
                    name: section.title,
                    description: '',
                    order_index: section.order,
                    questions: section.questions.map((q, qIdx) => ({
                        question_key: 's' + section.order + '_q' + (qIdx + 1) + '_' + q.label.toLowerCase().replace(/[^a-z0-9]+/g, '_').substring(0, 50),
                        question_type: q.type === 'textarea' ? 'textarea' : q.type === 'dropdown' ? 'select' : q.type,
                        label: q.label,
                        placeholder: q.type === 'dropdown' ? 'Select an option' : 'Enter your answer',
                        is_required: !!q.required,  // Ensure boolean
                        order_index: q.order,
                        conditional_logic: q.conditionalLogic ? JSON.stringify(q.conditionalLogic) : null,
                        options: q.options.map((opt, idx) => ({
                            option_value: opt.toLowerCase().replace(/[^a-z0-9]+/g, '_'),
                            option_label: opt,
                            order_index: idx + 1
                        }))
                    }))
                }))
            };

            // Make API call to save draft (create or update)
            const apiUrl = editingFormId
                ? `/api/forms/${editingFormId}`
                : '/api/forms';
            const apiMethod = editingFormId ? 'PUT' : 'POST';

            // API Request: apiMethod, apiUrl

            fetch(apiUrl, {
                method: apiMethod,
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': 'Bearer <?php echo $token; ?>'
                },
                body: JSON.stringify(apiData)
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    const message = currentStatus === 'active' ? 'Active form updated successfully' : 'Your form has been saved as draft (ID: ' + result.data.form.id + ')';
                    const title = currentStatus === 'active' ? 'Form Updated' : 'Draft Saved';
                    showNotification('success', title, message);
                    // Redirect to edit page with form ID so subsequent saves update instead of create
                    if (!editingFormId) {
                        setTimeout(() => {
                            window.location.href = `/pages/form-builder.php?id=${result.data.form.id}`;
                        }, 1000);
                    } else {
                        this.textContent = currentStatus === 'active' ? 'Save' : 'Save Draft';
                        this.disabled = false;
                    }
                } else {
                    showNotification('error', 'Save Failed', result.error?.message || 'Unknown error occurred');
                    this.textContent = currentStatus === 'active' ? 'Save' : 'Save Draft';
                    this.disabled = false;
                }
            })
            .catch(error => {
                showNotification('error', 'Save Failed', error.message);
                console.error('Save error:', error);
                this.textContent = currentStatus === 'active' ? 'Save' : 'Save Draft';
                this.disabled = false;
            });
            });
        }

        // Set as Active button
        if (topButtons[2]) {
            topButtons[2].addEventListener('click', function(e) {
            e.preventDefault();
            const data = collectFormData();

            // Validate form name
            if (!data.name || data.name === '') {
                showNotification('warning', 'Validation Error', 'Please enter a form name');
                document.getElementById('formNameInput').focus();
                return;
            }

            // Validate form
            if (data.sections.length === 0) {
                showNotification('warning', 'Validation Error', 'Please add at least one section to the form');
                return;
            }

            let hasQuestions = false;
            data.sections.forEach(section => {
                if (section.questions.length > 0) {
                    hasQuestions = true;
                }
            });

            if (!hasQuestions) {
                showNotification('warning', 'Validation Error', 'Please add at least one question to the form');
                return;
            }

            // Use custom modal for confirmation
            const activateButton = this;
            showConfirmModal(
                'Set Form as Active',
                'Are you sure you want to set this form as active? It will be visible to users for submitting reports. Any currently active form will be deactivated.',
                function() {
                    // Activating form
                    // Show loading
                    activateButton.textContent = 'Activating...';
                    activateButton.disabled = true;

                // If editing existing form, just publish it directly
                if (editingFormId) {
                    fetch(`/api/forms/${editingFormId}/publish`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Authorization': 'Bearer <?php echo $token; ?>'
                        }
                    })
                    .then(response => response.json())
                    .then(result => {
                        if (result.success) {
                            showNotification('success', 'Form Activated', 'This form is now active. Users can submit reports using this form.');
                            setTimeout(() => {
                                window.location.href = '/pages/forms.php';
                            }, 1500);
                        } else {
                            showNotification('error', 'Activation Failed', result.error?.message || 'Unknown error occurred');
                        }
                        activateButton.textContent = 'Set as Active';
                        activateButton.disabled = false;
                    })
                    .catch(error => {
                        showNotification('error', 'Activation Failed', error.message);
                        console.error('Activation error:', error);
                        activateButton.textContent = 'Set as Active';
                        activateButton.disabled = false;
                    });
                } else {
                    const languageCode = document.getElementById('formLanguageSelect').value || 'en';
                    const apiData = {
                        name: data.name,
                        description: 'Form created via Form Builder',
                        language_code: languageCode,
                        status: 'draft',
                        sections: data.sections.map(section => ({
                            name: section.title,
                            description: '',
                            order_index: section.order,
                            questions: section.questions.map((q, qIdx) => ({
                                question_key: 's' + section.order + '_q' + (qIdx + 1) + '_' + q.label.toLowerCase().replace(/[^a-z0-9]+/g, '_').substring(0, 50),
                                question_type: q.type === 'textarea' ? 'textarea' : q.type === 'dropdown' ? 'select' : q.type,
                                label: q.label,
                                placeholder: q.type === 'dropdown' ? 'Select an option' : 'Enter your answer',
                                is_required: !!q.required,
                                order_index: q.order,
                                conditional_logic: q.conditionalLogic ? JSON.stringify(q.conditionalLogic) : null,
                                options: q.options.map((opt, idx) => ({
                                    option_value: opt.toLowerCase().replace(/[^a-z0-9]+/g, '_'),
                                    option_label: opt,
                                    order_index: idx + 1
                                }))
                            }))
                        }))
                    };

                    fetch('/api/forms', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Authorization': 'Bearer <?php echo $token; ?>'
                        },
                        body: JSON.stringify(apiData)
                    })
                    .then(response => response.json())
                    .then(result => {
                        if (result.success) {
                            const formId = result.data.form.id;
                            return fetch(`/api/forms/${formId}/publish`, {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Authorization': 'Bearer <?php echo $token; ?>'
                                }
                            });
                        } else {
                            throw new Error(result.error?.message || 'Failed to save form');
                        }
                    })
                    .then(response => response.json())
                    .then(result => {
                        if (result.success) {
                            showNotification('success', 'Form Activated', 'This form is now active. Users can submit reports using this form.');
                            setTimeout(() => {
                                window.location.href = '/pages/forms.php';
                            }, 1500);
                        } else {
                            showNotification('error', 'Activation Failed', result.error?.message || 'Unknown error occurred');
                        }
                        activateButton.textContent = 'Set as Active';
                        activateButton.disabled = false;
                    })
                    .catch(error => {
                        showNotification('error', 'Activation Failed', error.message);
                        console.error('Activation error:', error);
                        activateButton.textContent = 'Set as Active';
                        activateButton.disabled = false;
                    });
                }
                }
            );
            });
        }

        // Initialize droppable sections
        document.querySelectorAll('.section').forEach(section => {
            makeDroppable(section);
        });

        // Load existing form data into the builder
        function loadExistingForm(formData) {
            // Loading existing form

            // Form name is already set in HTML via PHP, no need to set it again

            // Clear existing sections in preview (keep the "Add Section" button)
            const formPreview = document.querySelector('.form-preview');
            const existingSections = formPreview.querySelectorAll('.section');
            existingSections.forEach(section => section.remove());

            // Rebuild sections and questions from formData
            if (formData.sections && formData.sections.length > 0) {
                formData.sections.forEach((sectionData, sectionIndex) => {
                    // Create section
                    const newSection = document.createElement('div');
                    newSection.className = 'section';
                    newSection.innerHTML = `
                        <div class="section-header">
                            <div class="section-title">${sectionData.title || sectionData.name}</div>
                            <div class="section-actions">
                                <button class="icon-btn" title="Edit Section">✏️</button>
                                <button class="icon-btn" title="Move Up">⬆️</button>
                                <button class="icon-btn" title="Move Down">⬇️</button>
                                <button class="icon-btn" title="Delete Section">🗑️</button>
                            </div>
                        </div>
                        <button class="add-button">+ Add Question</button>
                    `;

                    // Insert section before "Add Section" button
                    const addSectionButton = formPreview.querySelector('.add-button');
                    if (addSectionButton && addSectionButton.textContent.includes('Add Section')) {
                        formPreview.insertBefore(newSection, addSectionButton);
                    } else {
                        formPreview.appendChild(newSection);
                    }

                    // Add questions to this section
                    if (sectionData.questions && sectionData.questions.length > 0) {
                        sectionData.questions.forEach(questionData => {
                            // Normalize field names (API uses question_type, is_required; frontend uses type, required)
                            const qType = questionData.type || questionData.question_type;
                            const qLabel = questionData.label;
                            const qRequired = questionData.required ?? questionData.is_required;
                            const qOptions = questionData.options || [];
                            const qOrder = questionData.order ?? questionData.order_index ?? 1;

                            // Generate preview HTML based on question type
                            let previewHTML = '';
                            switch(qType) {
                                case 'dropdown':
                                case 'select':  // API returns 'select'
                                    previewHTML = '<div class="select-wrapper"><select><option>Select an option</option>';
                                    qOptions.forEach(opt => {
                                        const optionLabel = opt.option_label || opt;  // Handle both {option_label: "..."} and "string"
                                        previewHTML += `<option>${optionLabel}</option>`;
                                    });
                                    previewHTML += '</select><span class="select-arrow"></span></div>';
                                    break;
                                case 'textarea':
                                    previewHTML = '<textarea placeholder="Enter your answer..."></textarea>';
                                    break;
                                case 'radio':
                                    qOptions.forEach(opt => {
                                        const optionLabel = opt.option_label || opt;
                                        previewHTML += `<div class="radio-option"><input type="radio" name="q${qOrder}"> <label>${optionLabel}</label></div>`;
                                    });
                                    break;
                                case 'checkbox':
                                    qOptions.forEach(opt => {
                                        const optionLabel = opt.option_label || opt;
                                        previewHTML += `<div class="radio-option"><input type="checkbox"> <label>${optionLabel}</label></div>`;
                                    });
                                    break;
                                case 'email':
                                    previewHTML = '<input type="email" placeholder="email@example.com">';
                                    break;
                                case 'date':
                                    previewHTML = '<input type="date">';
                                    break;
                                case 'file':
                                case 'files':  // API might return 'files'
                                    previewHTML = '<input type="file">';
                                    break;
                                case 'text':
                                default:
                                    previewHTML = '<input type="text" placeholder="Enter your answer...">';
                            }

                            // Create question element
                            const newQuestion = document.createElement('div');
                            newQuestion.className = 'question-item';
                            newQuestion.innerHTML = `
                                <div class="question-header">
                                    <div class="question-label">
                                        ${qLabel}
                                        ${qRequired ? '<span class="required-badge">*</span>' : ''}
                                    </div>
                                    <div class="question-actions">
                                        <button class="icon-btn" title="Move Up">⬆️</button>
                                        <button class="icon-btn" title="Move Down">⬇️</button>
                                        <button class="icon-btn" title="Duplicate">📋</button>
                                        <button class="icon-btn" title="Delete">🗑️</button>
                                    </div>
                                </div>
                                <div class="question-preview">
                                    ${previewHTML}
                                </div>
                            `;

                            // Store conditional logic if exists
                            if (questionData.conditional_logic) {
                                try {
                                    const conditionalLogic = typeof questionData.conditional_logic === 'string'
                                        ? JSON.parse(questionData.conditional_logic)
                                        : questionData.conditional_logic;
                                    newQuestion.dataset.conditionalLogic = JSON.stringify(conditionalLogic);
                                } catch (e) {
                                    console.error('Error loading conditional logic:', e);
                                }
                            }

                            // Insert question before "Add Question" button
                            const addButton = newSection.querySelector('.add-button');
                            newSection.insertBefore(newQuestion, addButton);

                            // Add conditional logic indicator AFTER inserting into DOM
                            if (questionData.conditional_logic) {
                                const questionLabel = newQuestion.querySelector('.question-label');
                                // Remove any existing indicators first to prevent duplicates
                                const existingIndicators = questionLabel.querySelectorAll('.conditional-indicator');
                                existingIndicators.forEach(ind => ind.remove());

//                                 // Add visual indicator
//                                 const indicator = document.createElement('span');
//                                 indicator.className = 'conditional-indicator';
//                                 indicator.textContent = '⚡';
//                                 indicator.title = 'Has conditional logic';
//                                 indicator.style.cssText = 'margin-left: 8px; color: var(--primary); font-size: 16px;';
//                                 questionLabel.appendChild(indicator);
                            }

                            // Add click handler
                            newQuestion.addEventListener('click', function(e) {
                                // Don't select if clicking on action buttons
                                if (e.target.closest('.question-actions')) {
                                    return;
                                }
                                document.querySelectorAll('.question-item').forEach(q => q.classList.remove('selected'));
                                this.classList.add('selected');
                                loadQuestionProperties(this);
                            });
                        });
                    }

                    // Make section droppable
                    makeDroppable(newSection);
                });
            }

            // Reattach all button handlers
            attachButtonHandlers();

            // Form loaded successfully
        }

        // Handle "Back to Forms" link - close preview window if open
        document.addEventListener('DOMContentLoaded', function() {
            const backToFormsLink = document.querySelector('a[href="/pages/forms.php"]');
            if (backToFormsLink) {
                backToFormsLink.addEventListener('click', function(e) {
                    // Close preview window if open (to avoid popup issues)
                    if (previewWindow && !previewWindow.closed) {
                        previewWindow.close();
                    }
                    // Navigation proceeds normally without confirmation
                });
            }
        });

        // Also close preview window when page is being unloaded
        window.addEventListener('beforeunload', function() {
            if (previewWindow && !previewWindow.closed) {
                previewWindow.close();
            }
        });

        // Custom Confirmation Modal Functions
        let modalConfirmCallback = null;

        function showConfirmModal(title, message, onConfirm) {
            console.log('showConfirmModal called', title, typeof onConfirm);
            document.getElementById('modalTitle').textContent = title;
            document.getElementById('modalMessage').textContent = message;
            const modal = document.getElementById('confirmModal');
            modal.style.display = 'flex';
            modalConfirmCallback = onConfirm;

            // Set up confirm button
            document.getElementById('modalConfirmBtn').onclick = function() {
                console.log('Modal confirm clicked, callback type:', typeof modalConfirmCallback);
                if (modalConfirmCallback) {
                    console.log('Calling modalConfirmCallback...');
                    const callback = modalConfirmCallback;
                    closeConfirmModal();
                    callback();
                } else {
                    closeConfirmModal();
                }
            };
        }

        function closeConfirmModal() {
            document.getElementById('confirmModal').style.display = 'none';
            modalConfirmCallback = null;
        }

        // Setup modal event listeners
        document.addEventListener('DOMContentLoaded', function() {
            // Close modal on overlay click
            document.getElementById('confirmModal').addEventListener('click', function(e) {
                if (e.target === this) {
                    closeConfirmModal();
                }
            });

            // Close modal on Escape key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeConfirmModal();
                }
            });

        // Remove all existing conditional indicators on page load
        document.addEventListener("DOMContentLoaded", function() {
            const allIndicators = document.querySelectorAll(".conditional-indicator");
            allIndicators.forEach(indicator => indicator.remove());
            console.log("Removed", allIndicators.length, "conditional indicators");
        });
        });
    </script>
</body>
</html>
