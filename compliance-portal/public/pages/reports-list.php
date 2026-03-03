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

// Fetch companies and reporter types for filters
$companiesResult = getAllCompanies($token);
$companies = $companiesResult['data'] ?? [];

$reporterTypesResult = getAllReporterTypes($token);
$reporterTypes = $reporterTypesResult['data'] ?? [];

$filters = [
    'status' => $_GET['status'] ?? '',
    'priority' => $_GET['priority'] ?? '',
    'category' => $_GET['category'] ?? '',
    'company_id' => $_GET['company'] ?? '',
    'reporter_type_id' => $_GET['reporter_type'] ?? '',
    'language' => $_GET['language'] ?? '',
    'search' => $_GET['search'] ?? '',
    'limit' => 50,
    'offset' => 0
];

$result = getAllReports($token, array_filter($filters));
$reports = $result['data']['reports'] ?? [];
$total = $result['data']['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - <?php echo PLATFORM_NAME; ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

        <div class="main-content">
            <div class="top-nav">
                <h1>All Reports (<?php echo $total; ?>)</h1>
                <?php include __DIR__ . '/../../includes/user-profile-dropdown.php'; ?>
            </div>

            <div class="content-area">
                <div style="background: white; border-radius: 8px; padding: 25px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-bottom: 20px;">
                    <form method="GET" action="" style="display: flex; gap: 15px; flex-wrap: wrap; align-items: end;">
                        <div class="form-group" style="margin: 0; flex: 1; min-width: 200px;">
                            <label class="form-label">Search</label>
                            <input type="text" name="search" class="form-input"
                                   placeholder="Search reports..."
                                   value="<?php echo htmlspecialchars($filters['search']); ?>">
                        </div>

                        <div class="form-group" style="margin: 0; min-width: 150px;">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-input">
                                <option value="">All Statuses</option>
                                <option value="pending" <?php echo $filters['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="in_progress" <?php echo $filters['status'] === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                <option value="resolved" <?php echo $filters['status'] === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                                <option value="closed" <?php echo $filters['status'] === 'closed' ? 'selected' : ''; ?>>Closed</option>
                            </select>
                        </div>

                        <div class="form-group" style="margin: 0; min-width: 150px;">
                            <label class="form-label">Priority</label>
                            <select name="priority" class="form-input">
                                <option value="">All Priorities</option>
                                <option value="low" <?php echo $filters['priority'] === 'low' ? 'selected' : ''; ?>>Low</option>
                                <option value="medium" <?php echo $filters['priority'] === 'medium' ? 'selected' : ''; ?>>Medium</option>
                                <option value="high" <?php echo $filters['priority'] === 'high' ? 'selected' : ''; ?>>High</option>
                                <option value="critical" <?php echo $filters['priority'] === 'critical' ? 'selected' : ''; ?>>Critical</option>
                            </select>
                        </div>

                        <div class="form-group" style="margin: 0; min-width: 150px;">
                            <label class="form-label">Company</label>
                            <select name="company" class="form-input">
                                <option value="">All Companies</option>
                                <?php foreach ($companies as $company): ?>
                                    <option value="<?php echo $company['id']; ?>"
                                            <?php echo $filters['company_id'] == $company['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($company['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group" style="margin: 0; min-width: 150px;">
                            <label class="form-label">Reporter Type</label>
                            <select name="reporter_type" class="form-input">
                                <option value="">All Types</option>
                                <?php foreach ($reporterTypes as $type): ?>
                                    <option value="<?php echo $type['id']; ?>"
                                            <?php echo $filters['reporter_type_id'] == $type['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($type['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group" style="margin: 0; min-width: 150px;">
                            <label class="form-label">Language</label>
                            <select name="language" class="form-input">
                                <option value="">All Languages</option>
                                <option value="en" <?php echo $filters['language'] === 'en' ? 'selected' : ''; ?>>English</option>
                                <option value="ar" <?php echo $filters['language'] === 'ar' ? 'selected' : ''; ?>>العربية (Arabic)</option>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-primary" style="margin: 0;">Filter</button>
                        <a href="/pages/reports-list.php" class="btn btn-secondary" style="margin: 0;">Clear</a>
                    </form>
                </div>

                <div style="background: white; border-radius: 8px; padding: 25px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                    <?php if (empty($reports)): ?>
                        <p style="color: #999; text-align: center; padding: 40px;">No reports found</p>
                    <?php else: ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Report Number</th>
                                    <th>Status</th>
                                    <th>Priority</th>
                                    <th>Language</th>
                                    <th>Assigned To</th>
                                    <th>Submitted</th>
                                    <th>Last Updated</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reports as $report): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($report['report_number'] ?? 'REP-' . $report['id']); ?></strong></td>
                                    <td>
                                        <span class="status-badge status-<?php echo strtolower(str_replace('_', '-', $report['status'])); ?>">
                                            <?php echo ucwords(str_replace('_', ' ', $report['status'])); ?>
                                        </span>
                                    </td>
                                    <td><?php echo ucfirst($report['priority'] ?? 'medium'); ?></td>
                                    <td>
                                        <span style="padding: 4px 10px; background: <?php echo ($report['language'] ?? 'en') === 'ar' ? '#3B82F6' : '#10B981'; ?>; color: white; border-radius: 6px; font-size: 12px; font-weight: 500;">
                                            <?php echo ($report['language'] ?? 'en') === 'ar' ? '🇦🇪 العربية' : '🇬🇧 English'; ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($report['assigned_to_name'] ?? 'Unassigned'); ?></td>
                                    <td><?php echo formatDateUAE($report['created_at'], 'M d, Y'); ?> (UAE)</td>
                                    <td><?php echo formatDateUAE($report['updated_at'], 'M d, Y'); ?> (UAE)</td>
                                    <td>
                                        <a href="/pages/report-details.php?id=<?php echo $report['id']; ?>"
                                           class="btn btn-secondary" style="padding: 6px 12px; font-size: 12px;">
                                            View
                                        </a>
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
</body>
</html>
