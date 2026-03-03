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

// Fetch all reporter types (including inactive)
$reporterTypesResult = getAllReporterTypes($token);
$reporterTypes = $reporterTypesResult['data'] ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporter Type Management - <?php echo PLATFORM_NAME; ?></title>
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
    </style>
</head>
<body>
    <div class="dashboard-container">
        <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

        <div class="main-content">
            <div class="top-nav">
                <h1>Reporter Type Management</h1>
                <?php include __DIR__ . '/../../includes/user-profile-dropdown.php'; ?>
            </div>

            <div class="content-area">
                <div class="card">
                    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <h2 class="card-title">Manage Reporter Types</h2>
                            <p class="card-description">Add, edit, or deactivate reporter types available for selection</p>
                        </div>
                        <button class="btn btn-primary" onclick="showAddModal()">+ Add Reporter Type</button>
                    </div>

                    <div class="card-body">
                        <?php if (empty($reporterTypes)): ?>
                            <p style="color: #999; text-align: center; padding: 40px;">No reporter types found</p>
                        <?php else: ?>
                            <table>
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Status</th>
                                        <th>Display Order</th>
                                        <th>Created</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($reporterTypes as $type): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($type['name']); ?></td>
                                        <td>
                                            <?php if ($type['is_active']): ?>
                                                <span class="status-badge" style="background: #d4edda; color: #155724;">Active</span>
                                            <?php else: ?>
                                                <span class="status-badge" style="background: #f8d7da; color: #721c24;">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $type['display_order']; ?></td>
                                        <td><?php echo formatDateUAE($type['created_at'], 'M d, Y'); ?> (UAE)</td>
                                        <td>
                                            <button class="btn btn-secondary" style="padding: 6px 12px; font-size: 12px; margin-right: 5px;"
                                                    onclick='editReporterType(<?php echo json_encode($type); ?>)'>
                                                Edit
                                            </button>
                                            <?php if ($type['is_active']): ?>
                                                <button class="btn" style="padding: 6px 12px; font-size: 12px; background: #dc3545; color: white;"
                                                        onclick="deactivateReporterType(<?php echo $type['id']; ?>, '<?php echo htmlspecialchars($type['name']); ?>')">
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
    <div id="reporterTypeModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Add Reporter Type</h2>
                <span class="close" onclick="closeModal()">&times;</span>
            </div>
            <form id="reporterTypeForm" onsubmit="saveReporterType(event)">
                <input type="hidden" id="reporterTypeId" value="">

                <div class="form-group">
                    <label class="form-label">Code <span class="required">*</span></label>
                    <input type="text" id="reporterTypeCode" class="form-input" required
                           placeholder="e.g., EMPLOYEE" maxlength="50">
                    <div class="form-help">Short unique identifier (uppercase recommended)</div>
                </div>

                <div class="form-group">
                    <label class="form-label">Name <span class="required">*</span></label>
                    <input type="text" id="reporterTypeName" class="form-input" required
                           placeholder="e.g., An Employee" maxlength="255">
                </div>

                <div class="form-group">
                    <label class="form-label">Display Order</label>
                    <input type="number" id="reporterTypeOrder" class="form-input" value="0" min="0">
                    <div class="form-help">Lower numbers appear first in the dropdown</div>
                </div>

                <div class="form-group">
                    <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                        <input type="checkbox" id="reporterTypeActive" checked>
                        <span>Active (visible to reporters)</span>
                    </label>
                </div>

                <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Reporter Type</button>
                </div>
            </form>
        </div>
    </div>

    <script>
    const token = '<?php echo $_SESSION['access_token']; ?>';
    const settingsServiceUrl = '<?php echo SETTINGS_SERVICE_URL; ?>';

    function showAddModal() {
        document.getElementById('modalTitle').textContent = 'Add Reporter Type';
        document.getElementById('reporterTypeForm').reset();
        document.getElementById('reporterTypeId').value = '';
        document.getElementById('reporterTypeActive').checked = true;
        document.getElementById('reporterTypeModal').style.display = 'block';
    }

    function editReporterType(type) {
        document.getElementById('modalTitle').textContent = 'Edit Reporter Type';
        document.getElementById('reporterTypeId').value = type.id;
        document.getElementById('reporterTypeCode').value = type.code;
        document.getElementById('reporterTypeName').value = type.name;
        document.getElementById('reporterTypeOrder').value = type.display_order;
        document.getElementById('reporterTypeActive').checked = type.is_active;
        document.getElementById('reporterTypeModal').style.display = 'block';
    }

    function closeModal() {
        document.getElementById('reporterTypeModal').style.display = 'none';
    }

    async function saveReporterType(event) {
        event.preventDefault();

        const reporterTypeId = document.getElementById('reporterTypeId').value;
        const data = {
            code: document.getElementById('reporterTypeCode').value.toUpperCase(),
            name: document.getElementById('reporterTypeName').value,
            display_order: parseInt(document.getElementById('reporterTypeOrder').value) || 0,
            is_active: document.getElementById('reporterTypeActive').checked
        };

        try {
            const url = reporterTypeId
                ? `${settingsServiceUrl}/api/reporter-types/${reporterTypeId}`
                : `${settingsServiceUrl}/api/reporter-types`;

            const method = reporterTypeId ? 'PUT' : 'POST';

            const response = await fetch(url, {
                method: method,
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${token}`
                },
                body: JSON.stringify(data)
            });

            const result = await response.json();

            if (result.success) {
                alert(reporterTypeId ? 'Reporter type updated successfully!' : 'Reporter type created successfully!');
                location.reload();
            } else {
                alert('Error: ' + (result.error.message || 'Failed to save reporter type'));
            }
        } catch (error) {
            console.error('Error:', error);
            alert('Failed to save reporter type. Please try again.');
        }
    }

    async function deactivateReporterType(id, name) {
        if (!confirm(`Are you sure you want to deactivate "${name}"?\n\nDeactivated reporter types will no longer appear in the reporter dropdown, but existing reports will retain this type association.`)) {
            return;
        }

        try {
            const response = await fetch(`${settingsServiceUrl}/api/reporter-types/${id}`, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'Authorization': `Bearer ${token}`
                }
            });

            const result = await response.json();

            if (result.success) {
                alert('Reporter type deactivated successfully!');
                location.reload();
            } else {
                alert('Error: ' + (result.error.message || 'Failed to deactivate reporter type'));
            }
        } catch (error) {
            console.error('Error:', error);
            alert('Failed to deactivate reporter type. Please try again.');
        }
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('reporterTypeModal');
        if (event.target === modal) {
            closeModal();
        }
    }
    </script>
</body>
</html>
