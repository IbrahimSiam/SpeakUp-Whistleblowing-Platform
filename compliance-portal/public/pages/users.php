<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth-check.php';
require_once __DIR__ . '/../../includes/api.php';

// Helper function to format dates in UAE timezone
function formatDateUAE($dateString, $format = 'F j, Y \a\t g:i A') {
    $date = new DateTime($dateString);
    $date->setTimezone(new DateTimeZone('Asia/Dubai'));
    return $date->format($format);
}

$token = $_SESSION['access_token'];
$user = $_SESSION['user'];

// Define user management service URL
define('USER_MANAGEMENT_SERVICE_URL', 'http://user-management-service:3007');

// Fetch users from API
$usersResponse = apiRequest(USER_MANAGEMENT_SERVICE_URL . '/users', 'GET', null, $token);
$users = ($usersResponse && isset($usersResponse['success']) && $usersResponse['success']) ? $usersResponse['data']['users'] : [];

// Fetch roles for dropdown
$rolesResponse = apiRequest(USER_MANAGEMENT_SERVICE_URL . '/roles', 'GET', null, $token);
$roles = ($rolesResponse && isset($rolesResponse['success']) && $rolesResponse['success']) ? $rolesResponse['data']['roles'] : [];
?>
<!DOCTYPE html>
<html lang="en" class="admin-portal">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - <?php echo PLATFORM_NAME; ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        /* SpeakUp User Management - Following SHARED_DESIGN_SYSTEM.md */
        /* Using direct colors to avoid conflicts with main CSS variables */

        /* Fix sidebar active state - using exact color from main CSS */
        .sidebar .nav-item.active {
            background: hsl(147, 65%, 35%) !important;  /* #852325 - Same as other pages */
            color: white !important;
            box-shadow: 0 4px 12px hsla(147, 65%, 35%, 0.3) !important;
        }

        .sidebar .nav-item.active .nav-icon,
        .sidebar .nav-item.active .nav-text {
            color: white !important;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, "Helvetica Neue", Helvetica, sans-serif;
            color: #1F2937;
            background: #F9FAFB;
        }

        /* Page Header */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 24px;
            background: white;
            padding: 24px;
            border-radius: 14px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .page-header-left .page-title {
            font-size: 24px;
            font-weight: 600;
            color: #1F2937;
            margin-bottom: 4px;
        }

        .page-header-left .page-subtitle {
            color: #6B7280;
            font-size: 14px;
        }

        .page-header-right {
            display: flex;
            gap: 12px;
            align-items: center;
        }

        /* Search */
        .search-wrapper {
            position: relative;
            width: 280px;
        }

        .search-input {
            width: 100%;
            padding: 10px 40px 10px 16px;
            border: 1px solid #E5E7EB;
            border-radius: 14px;
            font-size: 14px;
            background: white;
            transition: all 0.2s;
        }

        .search-input:focus {
            outline: none;
            border-color: #852325;
            box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.1);
        }

        .search-icon {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #6B7280;
            pointer-events: none;
        }

        /* Buttons */
        .btn-primary {
            background: #852325;  /* Same green as sidebar */
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 14px;
            font-weight: 500;
            font-size: 14px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
            box-shadow: 0 4px 6px rgba(22, 163, 74, 0.2);
        }

        .btn-primary:hover {
            background: #852325;  /* Darker green on hover */
            transform: translateY(-1px);
            box-shadow: 0 6px 12px rgba(22, 163, 74, 0.3);
        }

        .btn-secondary {
            background: white;
            color: #1F2937;
            border: 1px solid #E5E7EB;
            padding: 10px 20px;
            border-radius: 14px;
            font-weight: 500;
            font-size: 14px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
        }

        .btn-secondary:hover {
            background: #F9FAFB;
            border-color: #852325;
            color: #852325;
        }

        .btn-outline {
            background: transparent;
            color: #852325;
            border: 1px solid #852325;
            padding: 10px 20px;
            border-radius: 14px;
            font-weight: 500;
            font-size: 14px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
        }

        .btn-outline.danger {
            color: #EF4444;
            border-color: #EF4444;
        }

        .btn-outline.danger:hover {
            background: #EF4444;
            color: white;
        }

        .btn-danger {
            background: #EF4444;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 14px;
            font-weight: 500;
            font-size: 14px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
        }

        .btn-danger:hover {
            background: #DC2626;
            transform: translateY(-1px);
        }

        /* Card */
        .card {
            background: white;
            border-radius: 14px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        /* Table */
        .table-wrapper {
            overflow-x: auto;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table thead {
            background: #A12B2A;  /* PANTONE 7628C Red */
        }

        .data-table th {
            padding: 16px;
            text-align: left;
            font-weight: 600;
            color: white;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .data-table td {
            padding: 16px;
            border-bottom: 1px solid #E5E7EB;
            vertical-align: middle;
        }

        .data-table tbody tr:hover {
            background: #F9FAFB;
        }

        .data-table tbody tr:last-child td {
            border-bottom: none;
        }

        /* User Cell */
        .user-cell {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #A12B2A;  /* PANTONE 7628C Red */
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 14px;
        }

        .user-info {
            flex: 1;
        }

        .user-name {
            font-weight: 600;
            color: #1F2937;
            margin-bottom: 2px;
        }

        .user-email {
            font-size: 13px;
            color: #6B7280;
        }

        /* Badges */
        .badge {
            display: inline-flex;
            align-items: center;
            padding: 4px 12px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 500;
        }

        .badge-success {
            background: #FEF2F2;  /* Light green background */
            color: #852325;  /* Consistent green text */
        }

        .badge-error {
            background: #FEF2F2;
            color: #EF4444;
        }

        .role-badge {
            display: inline-flex;
            align-items: center;
            padding: 6px 12px;
            background: #F3F4F6;
            color: #1F2937;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 500;
        }

        /* Action Dropdown */
        .action-dropdown {
            position: relative;
        }

        .action-trigger {
            background: transparent;
            border: 1px solid #E5E7EB;
            border-radius: 8px;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
            color: #6B7280;
        }

        .action-trigger:hover {
            background: #FEF2F2;
            border-color: #852325;
            color: #852325;
        }

        .action-menu {
            position: absolute;
            right: 0;
            top: 100%;
            margin-top: 4px;
            background: white;
            border: 1px solid #E5E7EB;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            min-width: 180px;
            z-index: 1000;
            display: none;
            overflow: hidden;
        }

        .action-menu.show {
            display: block;
        }

        .action-item {
            padding: 10px 16px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: background 0.2s;
            border: none;
            background: none;
            width: 100%;
            text-align: left;
            font-size: 14px;
            color: #1F2937;
        }

        .action-item:hover {
            background: #FEF2F2;
            color: #852325;
        }

        .action-item.danger {
            color: #EF4444;
        }

        .action-item.danger:hover {
            background: #FEF2F2;
        }

        .action-divider {
            height: 1px;
            background: #E5E7EB;
            margin: 4px 0;
        }

        /* Checkboxes */
        .checkbox {
            display: inline-flex;
            align-items: center;
            cursor: pointer;
            gap: 8px;
        }

        .checkbox input[type="checkbox"] {
            display: none;
        }

        .checkbox-mark {
            width: 18px;
            height: 18px;
            border: 2px solid #E5E7EB;
            border-radius: 4px;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .checkbox input[type="checkbox"]:checked ~ .checkbox-mark {
            background: #852325;  /* Same green as sidebar active */
            border-color: #852325;
        }

        .checkbox input[type="checkbox"]:checked ~ .checkbox-mark::after {
            content: '✓';
            color: white;
            font-size: 12px;
        }

        /* Bulk Actions */
        .bulk-actions {
            background: #A12B2A;  /* PANTONE 7628C Red */
            color: white;
            padding: 12px 20px;
            border-radius: 14px;
            display: none;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .bulk-actions.show {
            display: flex;
        }

        .bulk-count {
            font-weight: 500;
        }

        .bulk-actions-right {
            display: flex;
            gap: 10px;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }

        .empty-icon {
            color: #E5E7EB;
            margin-bottom: 16px;
        }

        .empty-title {
            font-size: 18px;
            font-weight: 600;
            color: #1F2937;
            margin-bottom: 8px;
        }

        .empty-description {
            color: #6B7280;
            margin-bottom: 24px;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
        }

        .modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-overlay {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(4px);
        }

        .modal-content {
            position: relative;
            background: white;
            border-radius: 14px;
            width: 500px;
            max-width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.2);
            animation: modalSlide 0.3s ease;
        }

        @keyframes modalSlide {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .modal-sm {
            width: 400px;
        }

        .modal-header {
            padding: 24px;
            border-bottom: 1px solid #E5E7EB;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h2 {
            font-size: 20px;
            font-weight: 600;
            color: #1F2937;
        }

        .modal-close {
            background: transparent;
            border: none;
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: #6B7280;
            transition: all 0.2s;
        }

        .modal-close:hover {
            background: #FEF2F2;
            color: #852325;
        }

        .modal-body {
            padding: 24px;
        }

        .modal-footer {
            padding: 16px 24px;
            border-top: 1px solid #E5E7EB;
            display: flex;
            justify-content: flex-end;
            gap: 12px;
        }

        /* Forms */
        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #1F2937;
            font-weight: 500;
            font-size: 14px;
        }

        .input {
            width: 100%;
            padding: 10px 14px;
            border: 1px solid #E5E7EB;
            border-radius: 14px;
            font-size: 14px;
            transition: all 0.2s;
            background: white;
        }

        .input:focus {
            outline: none;
            border-color: #852325;
            box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.1);
        }

        .form-helper {
            display: block;
            margin-top: 4px;
            font-size: 12px;
            color: #6B7280;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        /* Confirm Dialog */
        .confirm-dialog {
            text-align: center;
            padding: 20px;
        }

        .confirm-icon {
            width: 64px;
            height: 64px;
            margin: 0 auto 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .confirm-icon.danger {
            background: #FEF2F2;
            color: #EF4444;
        }

        .confirm-title {
            font-size: 18px;
            font-weight: 600;
            color: #1F2937;
            margin-bottom: 8px;
        }

        .confirm-message {
            color: #6B7280;
            margin-bottom: 8px;
        }

        .confirm-warning {
            color: #EF4444;
            font-size: 13px;
            font-weight: 500;
        }

        /* Alert */
        .alert-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 3000;
        }

        .alert {
            background: white;
            border-radius: 14px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            padding: 16px 20px;
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 300px;
            animation: alertSlide 0.3s ease;
        }

        @keyframes alertSlide {
            from {
                opacity: 0;
                transform: translateX(100px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .alert-success {
            border-left: 4px solid #852325;  /* Consistent green */
        }

        .alert-error {
            border-left: 4px solid #EF4444;
        }

        .alert-icon {
            flex-shrink: 0;
        }

        .alert-success .alert-icon {
            color: #852325;  /* Same green */
        }

        .alert-error .alert-icon {
            color: #EF4444;
        }

        .alert-message {
            flex: 1;
            font-size: 14px;
            color: #1F2937;
        }

        .alert-close {
            background: transparent;
            border: none;
            color: #6B7280;
            cursor: pointer;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .alert-fade-out {
            animation: alertFade 0.3s ease;
        }

        @keyframes alertFade {
            to {
                opacity: 0;
                transform: translateX(100px);
            }
        }

        .text-muted {
            color: #6B7280;
            font-size: 14px;
        }

        .checkbox-column {
            width: 40px;
        }

        .actions-column {
            width: 60px;
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

        <div class="main-content">
            <div class="top-nav">
                <h1>User Management</h1>
                <?php include __DIR__ . '/../../includes/user-profile-dropdown.php'; ?>
            </div>

            <div class="content-area">
                <!-- Alert Messages -->
                <div id="alertMessage" class="alert-container"></div>

                <!-- Page Header -->
                <div class="page-header">
                    <div class="page-header-left">
                        <h2 class="page-title">System Users</h2>
                        <p class="page-subtitle">Manage user accounts and permissions</p>
                    </div>
                    <div class="page-header-right">
                        <div class="search-wrapper">
                            <input type="text" id="searchInput" class="search-input" placeholder="Search users...">
                            <svg class="search-icon" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="11" cy="11" r="8"></circle>
                                <path d="m21 21-4.35-4.35"></path>
                            </svg>
                        </div>
                        <button class="btn-primary" onclick="openAddUserModal()">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 5v14M5 12h14"></path>
                            </svg>
                            Add User
                        </button>
                    </div>
                </div>

                <!-- Bulk Actions Bar -->
                <div id="bulkActions" class="bulk-actions">
                    <div class="bulk-actions-left">
                        <span class="bulk-count"><span id="selectedCount">0</span> selected</span>
                    </div>
                    <div class="bulk-actions-right">
                        <button class="btn-secondary" onclick="bulkActivate()">Activate</button>
                        <button class="btn-secondary" onclick="bulkDeactivate()">Deactivate</button>
                        <button class="btn-outline danger" onclick="bulkDelete()">Delete</button>
                    </div>
                </div>

                <!-- Users Table Card -->
                <div class="card">
                    <?php if (empty($users)): ?>
                    <div class="empty-state">
                        <svg class="empty-icon" xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                        </svg>
                        <h3 class="empty-title">No users found</h3>
                        <p class="empty-description">Get started by creating your first user account.</p>
                        <button class="btn-primary" onclick="openAddUserModal()">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M12 5v14M5 12h14"></path>
                            </svg>
                            Add First User
                        </button>
                    </div>
                    <?php else: ?>
                    <div class="table-wrapper">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th class="checkbox-column">
                                        <label class="checkbox">
                                            <input type="checkbox" id="selectAll" onchange="toggleSelectAll()">
                                            <span class="checkbox-mark"></span>
                                        </label>
                                    </th>
                                    <th>User</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Last Login</th>
                                    <th class="actions-column">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $u): ?>
                                <tr>
                                    <td class="checkbox-column">
                                        <label class="checkbox">
                                            <input type="checkbox" class="user-checkbox" value="<?php echo $u['id']; ?>" onchange="updateBulkActions()">
                                            <span class="checkbox-mark"></span>
                                        </label>
                                    </td>
                                    <td>
                                        <div class="user-cell">
                                            <div class="user-avatar">
                                                <?php
                                                $name = trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? ''));
                                                echo strtoupper(substr($u['first_name'] ?? 'U', 0, 1) . substr($u['last_name'] ?? '', 0, 1));
                                                ?>
                                            </div>
                                            <div class="user-info">
                                                <div class="user-name">
                                                    <?php echo htmlspecialchars($name ?: 'No Name'); ?>
                                                </div>
                                                <div class="user-email">
                                                    <?php echo htmlspecialchars($u['email']); ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="role-badge">
                                            <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $u['role_name'] ?? 'No Role'))); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $u['is_active'] ? 'badge-success' : 'badge-error'; ?>">
                                            <?php echo $u['is_active'] ? 'Active' : 'Inactive'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="text-muted">
                                            <?php
                                            if ($u['last_login']) {
                                                $lastLogin = new DateTime($u['last_login']);
                                                $lastLogin->setTimezone(new DateTimeZone('Asia/Dubai'));
                                                $now = new DateTime('now', new DateTimeZone('Asia/Dubai'));
                                                $diff = $now->diff($lastLogin);

                                                if ($diff->days == 0) {
                                                    if ($diff->h == 0) {
                                                        echo $diff->i . ' mins ago';
                                                    } else {
                                                        echo $diff->h . ' hours ago';
                                                    }
                                                } elseif ($diff->days == 1) {
                                                    echo 'Yesterday';
                                                } elseif ($diff->days < 30) {
                                                    echo $diff->days . ' days ago';
                                                } else {
                                                    echo formatDateUAE($u['last_login'], 'M d, Y') . ' (UAE)';
                                                }
                                            } else {
                                                echo 'Never';
                                            }
                                            ?>
                                        </span>
                                    </td>
                                    <td class="actions-column">
                                        <div class="action-dropdown">
                                            <button class="action-trigger" onclick="toggleActionMenu(<?php echo $u['id']; ?>)">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <circle cx="12" cy="12" r="1"></circle>
                                                    <circle cx="12" cy="5" r="1"></circle>
                                                    <circle cx="12" cy="19" r="1"></circle>
                                                </svg>
                                            </button>
                                            <div class="action-menu" id="actionMenu<?php echo $u['id']; ?>">
                                                <button class="action-item" onclick="editUser(<?php echo $u['id']; ?>)">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"></path>
                                                    </svg>
                                                    Edit User
                                                </button>
                                                <button class="action-item" onclick="resetPassword(<?php echo $u['id']; ?>)">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <rect width="18" height="11" x="3" y="11" rx="2" ry="2"></rect>
                                                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                                                    </svg>
                                                    Reset Password
                                                </button>
                                                <?php if ($u['is_active']): ?>
                                                <button class="action-item" onclick="toggleUserStatus(<?php echo $u['id']; ?>, false)">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                                                        <line x1="12" x2="12" y1="9" y2="13"></line>
                                                        <line x1="12" x2="12.01" y1="17" y2="17"></line>
                                                    </svg>
                                                    Deactivate
                                                </button>
                                                <?php else: ?>
                                                <button class="action-item" onclick="toggleUserStatus(<?php echo $u['id']; ?>, true)">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <path d="M20 6 9 17l-5-5"></path>
                                                    </svg>
                                                    Activate
                                                </button>
                                                <?php endif; ?>
                                                <div class="action-divider"></div>
                                                <button class="action-item danger" onclick="deleteUser(<?php echo $u['id']; ?>, '<?php echo htmlspecialchars($u['email']); ?>')">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                        <path d="M3 6h18"></path>
                                                        <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"></path>
                                                        <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"></path>
                                                    </svg>
                                                    Delete User
                                                </button>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Add/Edit User Modal -->
    <div id="userModal" class="modal">
        <div class="modal-overlay" onclick="closeModal()"></div>
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Add New User</h2>
                <button class="modal-close" onclick="closeModal()">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="18" x2="6" y1="6" y2="18"></line>
                        <line x1="6" x2="18" y1="6" y2="18"></line>
                    </svg>
                </button>
            </div>
            <form id="userForm">
                <div class="modal-body">
                    <input type="hidden" id="userId" value="">

                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <input type="email" id="email" name="email" class="input" required placeholder="user@example.com">
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" class="input" placeholder="Enter password (min 8 characters)">
                        <span class="form-helper">Leave blank when editing to keep current password. Minimum 8 characters required.</span>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="first_name">First Name</label>
                            <input type="text" id="first_name" name="first_name" class="input" placeholder="John">
                        </div>

                        <div class="form-group">
                            <label for="last_name">Last Name</label>
                            <input type="text" id="last_name" name="last_name" class="input" placeholder="Doe">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="role_id">Role</label>
                        <select id="role_id" name="role_id" class="input" required>
                            <option value="">Select a role</option>
                            <?php foreach ($roles as $role): ?>
                                <option value="<?php echo $role['id']; ?>">
                                    <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $role['name']))); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <label class="checkbox">
                        <input type="checkbox" id="is_active" name="is_active" checked>
                        <span class="checkbox-mark"></span>
                        <span>Active account</span>
                    </label>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn-primary">Save User</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Reset Password Modal -->
    <div id="resetPasswordModal" class="modal">
        <div class="modal-overlay" onclick="closeResetModal()"></div>
        <div class="modal-content modal-sm">
            <div class="modal-header">
                <h2>Reset Password</h2>
                <button class="modal-close" onclick="closeResetModal()">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="18" x2="6" y1="6" y2="18"></line>
                        <line x1="6" x2="18" y1="6" y2="18"></line>
                    </svg>
                </button>
            </div>
            <form id="resetPasswordForm">
                <div class="modal-body">
                    <input type="hidden" id="resetUserId" value="">

                    <div class="form-group">
                        <label for="new_password">New Password</label>
                        <input type="password" id="new_password" name="new_password" class="input" required placeholder="Enter new password">
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="input" required placeholder="Confirm new password">
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn-secondary" onclick="closeResetModal()">Cancel</button>
                    <button type="submit" class="btn-primary">Reset Password</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-overlay" onclick="closeDeleteModal()"></div>
        <div class="modal-content modal-sm">
            <div class="modal-body">
                <div class="confirm-dialog">
                    <div class="confirm-icon danger">
                        <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 6h18"></path>
                            <path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"></path>
                            <path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"></path>
                        </svg>
                    </div>
                    <h3 class="confirm-title">Delete User Account?</h3>
                    <p class="confirm-message" id="deleteUserEmail"></p>
                    <p class="confirm-warning">This action cannot be undone.</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-secondary" onclick="closeDeleteModal()">Cancel</button>
                <button type="button" class="btn-danger" id="confirmDeleteBtn">Delete User</button>
            </div>
        </div>
    </div>

    <script>
        const API_TOKEN = '<?php echo $token; ?>';
        const USER_MANAGEMENT_API = '/api/users';
        let deleteUserId = null;

        // Search functionality
        document.getElementById('searchInput').addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase();
            const rows = document.querySelectorAll('tbody tr');

            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });

        // Show alert message
        function showAlert(message, type = 'success') {
            const alertContainer = document.getElementById('alertMessage');
            const alertId = 'alert_' + Date.now();

            const alertDiv = document.createElement('div');
            alertDiv.id = alertId;
            alertDiv.className = `alert alert-${type}`;
            alertDiv.innerHTML = `
                <svg class="alert-icon" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    ${type === 'success' ?
                        '<path d="M20 6 9 17l-5-5"></path>' :
                        '<circle cx="12" cy="12" r="10"></circle><line x1="12" x2="12" y1="8" y2="12"></line><line x1="12" x2="12.01" y1="16" y2="16"></line>'}
                </svg>
                <span class="alert-message">${message}</span>
                <button class="alert-close" onclick="closeAlert('${alertId}')">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <line x1="18" x2="6" y1="6" y2="18"></line>
                        <line x1="6" x2="18" y1="6" y2="18"></line>
                    </svg>
                </button>
            `;

            alertContainer.appendChild(alertDiv);

            setTimeout(() => {
                closeAlert(alertId);
            }, 5000);
        }

        function closeAlert(alertId) {
            const alert = document.getElementById(alertId);
            if (alert) {
                alert.classList.add('alert-fade-out');
                setTimeout(() => alert.remove(), 300);
            }
        }

        // Toggle action menu
        function toggleActionMenu(userId) {
            // Close all other menus
            document.querySelectorAll('.action-menu').forEach(menu => {
                if (menu.id !== `actionMenu${userId}`) {
                    menu.classList.remove('show');
                }
            });

            const menu = document.getElementById(`actionMenu${userId}`);
            menu.classList.toggle('show');
        }

        // Close action menus when clicking outside
        document.addEventListener('click', function(e) {
            if (!e.target.closest('.action-dropdown')) {
                document.querySelectorAll('.action-menu').forEach(menu => {
                    menu.classList.remove('show');
                });
            }
        });

        // Bulk selection
        function toggleSelectAll() {
            const selectAll = document.getElementById('selectAll');
            const checkboxes = document.querySelectorAll('.user-checkbox');

            checkboxes.forEach(cb => {
                cb.checked = selectAll.checked;
            });

            updateBulkActions();
        }

        function updateBulkActions() {
            const checkedBoxes = document.querySelectorAll('.user-checkbox:checked');
            const bulkActions = document.getElementById('bulkActions');
            const selectedCount = document.getElementById('selectedCount');

            if (checkedBoxes.length > 0) {
                bulkActions.classList.add('show');
                selectedCount.textContent = checkedBoxes.length;
            } else {
                bulkActions.classList.remove('show');
            }
        }

        // Bulk actions
        async function bulkActivate() {
            const selected = Array.from(document.querySelectorAll('.user-checkbox:checked')).map(cb => cb.value);
            if (confirm(`Activate ${selected.length} users?`)) {
                for (const userId of selected) {
                    await toggleUserStatus(userId, true, false);
                }
                location.reload();
            }
        }

        async function bulkDeactivate() {
            const selected = Array.from(document.querySelectorAll('.user-checkbox:checked')).map(cb => cb.value);
            if (confirm(`Deactivate ${selected.length} users?`)) {
                for (const userId of selected) {
                    await toggleUserStatus(userId, false, false);
                }
                location.reload();
            }
        }

        async function bulkDelete() {
            const selected = Array.from(document.querySelectorAll('.user-checkbox:checked')).map(cb => cb.value);
            if (confirm(`Permanently delete ${selected.length} users? This cannot be undone!`)) {
                for (const userId of selected) {
                    await deleteUserApi(userId);
                }
                location.reload();
            }
        }

        // Open add user modal
        function openAddUserModal() {
            document.getElementById('modalTitle').textContent = 'Add New User';
            document.getElementById('userForm').reset();
            document.getElementById('userId').value = '';
            document.getElementById('password').required = true;
            document.getElementById('userModal').classList.add('show');
        }

        // Edit user
        async function editUser(userId) {
            try {
                const response = await fetch(`${USER_MANAGEMENT_API}/${userId}`, {
                    headers: {
                        'Authorization': `Bearer ${API_TOKEN}`
                    }
                });

                const data = await response.json();

                if (data.success) {
                    const user = data.data.user;
                    document.getElementById('modalTitle').textContent = 'Edit User';
                    document.getElementById('userId').value = user.id;
                    document.getElementById('email').value = user.email;
                    document.getElementById('first_name').value = user.first_name || '';
                    document.getElementById('last_name').value = user.last_name || '';
                    document.getElementById('role_id').value = user.role_id || '';
                    document.getElementById('is_active').checked = user.is_active;
                    document.getElementById('password').required = false;
                    document.getElementById('userModal').classList.add('show');
                } else {
                    showAlert('Failed to load user details', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showAlert('Error loading user details', 'error');
            }
        }

        // Delete user
        function deleteUser(userId, userEmail) {
            deleteUserId = userId;
            document.getElementById('deleteUserEmail').textContent = userEmail;
            document.getElementById('deleteModal').classList.add('show');
        }

        async function deleteUserApi(userId) {
            try {
                const response = await fetch(`${USER_MANAGEMENT_API}/${userId}`, {
                    method: 'DELETE',
                    headers: {
                        'Authorization': `Bearer ${API_TOKEN}`
                    }
                });

                const data = await response.json();
                return data.success;
            } catch (error) {
                console.error('Error:', error);
                return false;
            }
        }

        document.getElementById('confirmDeleteBtn').addEventListener('click', async function() {
            if (deleteUserId) {
                try {
                    const response = await fetch(`${USER_MANAGEMENT_API}/${deleteUserId}`, {
                        method: 'DELETE',
                        headers: {
                            'Authorization': `Bearer ${API_TOKEN}`
                        }
                    });

                    const data = await response.json();

                    if (data.success) {
                        showAlert('User deleted successfully');
                        closeDeleteModal();
                        setTimeout(() => location.reload(), 1500);
                    } else {
                        showAlert(data.error?.message || 'Failed to delete user', 'error');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    showAlert('Error deleting user', 'error');
                }
            }
        });

        // Close modals
        function closeModal() {
            document.getElementById('userModal').classList.remove('show');
        }

        function closeResetModal() {
            document.getElementById('resetPasswordModal').classList.remove('show');
        }

        function closeDeleteModal() {
            document.getElementById('deleteModal').classList.remove('show');
            deleteUserId = null;
        }

        // Handle user form submission
        document.getElementById('userForm').addEventListener('submit', async function(e) {
            e.preventDefault();

            const userId = document.getElementById('userId').value;
            const formData = {
                email: document.getElementById('email').value,
                first_name: document.getElementById('first_name').value,
                last_name: document.getElementById('last_name').value,
                role_id: parseInt(document.getElementById('role_id').value),
                is_active: document.getElementById('is_active').checked
            };

            // Only include password if it's provided
            const password = document.getElementById('password').value;
            if (password) {
                if (password.length < 8) {
                    showAlert('Password must be at least 8 characters long', 'error');
                    return;
                }
                formData.password = password;
            } else if (!userId) {
                // Password is required for new users
                showAlert('Password is required for new users', 'error');
                return;
            }

            try {
                const url = userId ? `${USER_MANAGEMENT_API}/${userId}` : USER_MANAGEMENT_API;
                const method = userId ? 'PUT' : 'POST';

                const response = await fetch(url, {
                    method: method,
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': `Bearer ${API_TOKEN}`
                    },
                    body: JSON.stringify(formData)
                });

                const data = await response.json();

                if (data.success) {
                    showAlert(userId ? 'User updated successfully' : 'User created successfully');
                    closeModal();
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showAlert(data.error?.message || 'Failed to save user', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showAlert('Error saving user', 'error');
            }
        });

        // Toggle user status
        async function toggleUserStatus(userId, activate, reload = true) {
            try {
                const endpoint = activate ? 'activate' : 'deactivate';
                const response = await fetch(`${USER_MANAGEMENT_API}/${userId}/${endpoint}`, {
                    method: 'PATCH',
                    headers: {
                        'Authorization': `Bearer ${API_TOKEN}`
                    }
                });

                const data = await response.json();

                if (data.success) {
                    if (reload) {
                        showAlert(`User ${activate ? 'activated' : 'deactivated'} successfully`);
                        setTimeout(() => location.reload(), 1500);
                    }
                } else {
                    showAlert(data.error?.message || 'Failed to update user status', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showAlert('Error updating user status', 'error');
            }
        }

        // Reset password
        function resetPassword(userId) {
            document.getElementById('resetUserId').value = userId;
            document.getElementById('resetPasswordForm').reset();
            document.getElementById('resetPasswordModal').classList.add('show');
        }

        // Handle reset password form submission
        document.getElementById('resetPasswordForm').addEventListener('submit', async function(e) {
            e.preventDefault();

            const userId = document.getElementById('resetUserId').value;
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;

            if (newPassword !== confirmPassword) {
                showAlert('Passwords do not match', 'error');
                return;
            }

            if (newPassword.length < 8) {
                showAlert('Password must be at least 8 characters long', 'error');
                return;
            }

            try {
                const response = await fetch(`${USER_MANAGEMENT_API}/${userId}/reset-password`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': `Bearer ${API_TOKEN}`
                    },
                    body: JSON.stringify({ new_password: newPassword })
                });

                const data = await response.json();

                if (data.success) {
                    showAlert('Password reset successfully');
                    closeResetModal();
                } else {
                    showAlert(data.error?.message || 'Failed to reset password', 'error');
                }
            } catch (error) {
                console.error('Error:', error);
                showAlert('Error resetting password', 'error');
            }
        });

        // Prevent form submission on Enter key in search
        document.getElementById('searchInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
            }
        });
    </script>
</body>
</html>