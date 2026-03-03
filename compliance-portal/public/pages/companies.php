<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth-check.php';
require_once __DIR__ . '/../../includes/api.php';

// Require manage_companies permission to access this page
requirePermission('manage_companies');

// Helper function to format dates in UAE timezone
function formatDateUAE($dateString, $format = 'F j, Y \a\t g:i A') {
    $date = new DateTime($dateString);
    $date->setTimezone(new DateTimeZone('Asia/Dubai'));
    return $date->format($format);
}

$token = $_SESSION['access_token'];
$user = $_SESSION['user'];

// Fetch all companies (including inactive)
$companiesResult = getAllCompanies($token);
$companies = $companiesResult['data'] ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Company Management - <?php echo PLATFORM_NAME; ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        .modal-content {
            background-color: #fff;
            margin: 5% auto;
            padding: 30px;
            border-radius: 8px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .modal-header h2 {
            margin: 0;
            color: #333;
        }
        .close {
            cursor: pointer;
            font-size: 28px;
            font-weight: bold;
            color: #999;
        }
        .close:hover {
            color: #333;
        }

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
            border-left: 4px solid;
            pointer-events: auto;
            animation: slideDown 0.3s ease-out;
        }

        .notification.success {
            border-left-color: #15B67F;
            background: linear-gradient(90deg, rgba(21, 182, 127, 0.05) 0%, white 100%);
        }

        .notification.error {
            border-left-color: #EF4444;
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

        .notification.success .notification-icon { color: #15B67F; }
        .notification.error .notification-icon { color: #EF4444; }
        .notification.warning .notification-icon { color: #F59E0B; }

        .notification-content {
            flex: 1;
        }

        .notification-title {
            font-weight: 600;
            font-size: 15px;
            color: #1F2937;
            margin-bottom: 2px;
        }

        .notification-message {
            font-size: 14px;
            color: #6B7280;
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
    </style>
</head>
<body>
    <!-- Notification Container -->
    <div class="notification-container" id="notificationContainer"></div>

    <div class="dashboard-container">
        <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

        <div class="main-content">
            <div class="top-nav">
                <h1>Company Management</h1>
                <?php include __DIR__ . '/../../includes/user-profile-dropdown.php'; ?>
            </div>

            <div class="content-area">
                <div class="card">
                    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <h2 class="card-title">Manage Companies</h2>
                            <p class="card-description">Add, edit, or deactivate companies available for reporters</p>
                        </div>
                        <button class="btn btn-primary" onclick="showAddModal()">+ Add Company</button>
                    </div>

                    <div class="card-body">
                        <?php if (empty($companies)): ?>
                            <p style="color: #999; text-align: center; padding: 40px;">No companies found</p>
                        <?php else: ?>
                            <table>
                                <thead>
                                    <tr>
                                        <th>Code</th>
                                        <th>Name</th>
                                        <th>Status</th>
                                        <th>Display Order</th>
                                        <th>Created</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($companies as $company): ?>
                                    <tr>
                                        <td><code><?php echo htmlspecialchars($company['code']); ?></code></td>
                                        <td><?php echo htmlspecialchars($company['name']); ?></td>
                                        <td>
                                            <?php if ($company['is_active']): ?>
                                                <span class="status-badge" style="background: #d4edda; color: #155724;">Active</span>
                                            <?php else: ?>
                                                <span class="status-badge" style="background: #f8d7da; color: #721c24;">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $company['display_order']; ?></td>
                                        <td><?php echo formatDateUAE($company['created_at'], 'M d, Y'); ?> (UAE)</td>
                                        <td>
                                            <button class="btn btn-secondary" style="padding: 6px 12px; font-size: 12px; margin-right: 5px;"
                                                    onclick='editCompany(<?php echo json_encode($company); ?>)'>
                                                Edit
                                            </button>
                                            <?php if ($company['is_active']): ?>
                                                <button class="btn" style="padding: 6px 12px; font-size: 12px; background: #dc3545; color: white;"
                                                        onclick="deactivateCompany(<?php echo $company['id']; ?>, '<?php echo htmlspecialchars($company['name']); ?>')">
                                                    Deactivate
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add/Edit Modal -->
    <div id="companyModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Add Company</h2>
                <span class="close" onclick="closeModal()">&times;</span>
            </div>
            <form id="companyForm" onsubmit="saveCompany(event)">
                <input type="hidden" id="companyId" value="">

                <div class="form-group">
                    <label class="form-label">Code <span class="required">*</span></label>
                    <input type="text" id="companyCode" class="form-input" required
                           placeholder="e.g., ACME" maxlength="50">
                    <div class="form-help">Short unique identifier (uppercase recommended)</div>
                </div>

                <div class="form-group">
                    <label class="form-label">Name <span class="required">*</span></label>
                    <input type="text" id="companyName" class="form-input" required
                           placeholder="e.g., ACME-Acme Corporation" maxlength="255">
                </div>

                <div class="form-group">
                    <label class="form-label">Display Order</label>
                    <input type="number" id="companyOrder" class="form-input" value="0" min="0">
                    <div class="form-help">Lower numbers appear first in the dropdown</div>
                </div>

                <div class="form-group">
                    <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                        <input type="checkbox" id="companyActive" checked>
                        <span>Active (visible to reporters)</span>
                    </label>
                </div>

                <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Company</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Confirmation Modal -->
    <div class="modal" id="confirmModal" style="background-color: rgba(0,0,0,0.5); backdrop-filter: blur(4px);">
        <div class="modal-content" style="margin: 10% auto; max-width: 450px; border-radius: 16px; padding: 32px;">
            <div style="text-align: center; margin-bottom: 20px;">
                <div style="width: 56px; height: 56px; margin: 0 auto 16px; background: linear-gradient(135deg, #FEE2E2, #FECACA); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 28px;">&#9888;</div>
                <h3 id="confirmTitle" style="font-size: 20px; font-weight: 600; color: #1F2937; margin-bottom: 12px;">Confirm Deactivation</h3>
                <p id="confirmMessage" style="color: #6B7280; line-height: 1.6; font-size: 15px;">Are you sure?</p>
            </div>
            <div style="display: flex; gap: 12px;">
                <button type="button" class="btn btn-secondary" onclick="closeConfirmModal()" style="flex: 1; padding: 12px 24px; border-radius: 12px;">Cancel</button>
                <button type="button" class="btn" id="confirmBtn" onclick="confirmDeactivation()" style="flex: 1; padding: 12px 24px; background: #DC2626; color: white; border-radius: 12px;">Deactivate</button>
            </div>
        </div>
    </div>

    <script>
    const apiBaseUrl = '/api/companies.php';
    let pendingDeactivation = null;

    // Notification System
    function showNotification(type, title, message) {
        const container = document.getElementById('notificationContainer');
        const notification = document.createElement('div');
        notification.className = `notification ${type}`;

        const icons = {
            success: '&#10003;',
            error: '&#10007;',
            warning: '&#9888;'
        };

        notification.innerHTML = `
            <div class="notification-icon">${icons[type] || '&#8226;'}</div>
            <div class="notification-content">
                <div class="notification-title">${title}</div>
                <div class="notification-message">${message}</div>
            </div>
        `;

        container.appendChild(notification);

        // Auto remove after 3 seconds
        setTimeout(() => {
            notification.style.animation = 'slideDown 0.3s ease-out reverse';
            setTimeout(() => notification.remove(), 300);
        }, 3000);
    }

    function showAddModal() {
        document.getElementById('modalTitle').textContent = 'Add Company';
        document.getElementById('companyForm').reset();
        document.getElementById('companyId').value = '';
        document.getElementById('companyActive').checked = true;
        document.getElementById('companyModal').style.display = 'block';
    }

    function editCompany(company) {
        document.getElementById('modalTitle').textContent = 'Edit Company';
        document.getElementById('companyId').value = company.id;
        document.getElementById('companyCode').value = company.code;
        document.getElementById('companyName').value = company.name;
        document.getElementById('companyOrder').value = company.display_order;
        document.getElementById('companyActive').checked = company.is_active;
        document.getElementById('companyModal').style.display = 'block';
    }

    function closeModal() {
        document.getElementById('companyModal').style.display = 'none';
    }

    async function saveCompany(event) {
        event.preventDefault();

        const companyId = document.getElementById('companyId').value;
        const data = {
            code: document.getElementById('companyCode').value.toUpperCase(),
            name: document.getElementById('companyName').value,
            display_order: parseInt(document.getElementById('companyOrder').value) || 0,
            is_active: document.getElementById('companyActive').checked
        };

        try {
            const url = companyId
                ? `${apiBaseUrl}/${companyId}`
                : apiBaseUrl;

            const method = companyId ? 'PUT' : 'POST';

            const response = await fetch(url, {
                method: method,
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();

            if (result.success) {
                closeModal();
                showNotification('success', companyId ? 'Company Updated' : 'Company Created', companyId ? 'The company has been updated successfully.' : 'The new company has been created successfully.');
                setTimeout(() => location.reload(), 1500);
            } else {
                showNotification('error', 'Save Failed', result.error?.message || 'Failed to save company');
            }
        } catch (error) {
            console.error('Error:', error);
            showNotification('error', 'Save Failed', 'Failed to save company. Please try again.');
        }
    }

    function deactivateCompany(id, name) {
        // Store pending deactivation info
        pendingDeactivation = { id, name };

        // Update modal content
        document.getElementById('confirmTitle').textContent = 'Deactivate Company';
        document.getElementById('confirmMessage').innerHTML = `Are you sure you want to deactivate "<strong>${name}</strong>"?<br><br><span style="font-size: 13px;">Deactivated companies will no longer appear in the reporter dropdown, but existing reports will retain this company association.</span>`;

        // Show confirmation modal
        document.getElementById('confirmModal').style.display = 'block';
    }

    function closeConfirmModal() {
        document.getElementById('confirmModal').style.display = 'none';
        pendingDeactivation = null;
    }

    async function confirmDeactivation() {
        if (!pendingDeactivation) return;

        const { id, name } = pendingDeactivation;
        const confirmBtn = document.getElementById('confirmBtn');
        confirmBtn.textContent = 'Deactivating...';
        confirmBtn.disabled = true;

        try {
            const response = await fetch(`${apiBaseUrl}/${id}`, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json'
                }
            });

            const result = await response.json();

            closeConfirmModal();

            if (result.success) {
                showNotification('success', 'Company Deactivated', `"${name}" has been deactivated successfully.`);
                setTimeout(() => location.reload(), 1500);
            } else {
                showNotification('error', 'Deactivation Failed', result.error?.message || 'Failed to deactivate company');
            }
        } catch (error) {
            console.error('Error:', error);
            closeConfirmModal();
            showNotification('error', 'Deactivation Failed', 'Failed to deactivate company. Please try again.');
        } finally {
            confirmBtn.textContent = 'Deactivate';
            confirmBtn.disabled = false;
        }
    }

    // Close modals when clicking outside
    window.onclick = function(event) {
        const companyModal = document.getElementById('companyModal');
        const confirmModal = document.getElementById('confirmModal');
        if (event.target === companyModal) {
            closeModal();
        }
        if (event.target === confirmModal) {
            closeConfirmModal();
        }
    }
    </script>
</body>
</html>
