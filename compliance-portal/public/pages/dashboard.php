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

// Get filter from URL
$selectedCompanyId = $_GET['company'] ?? '';

// Fetch companies for filter dropdown
$companiesResult = getAllCompanies($token);
$companies = $companiesResult['data'] ?? [];

// Build filter for API calls
$filters = ['limit' => 10, 'sort' => 'created_at', 'order' => 'desc'];
if (!empty($selectedCompanyId)) {
    $filters['company_id'] = $selectedCompanyId;
}

$stats = getDashboardStats($token);
$recentReports = getAllReports($token, $filters);

// If analytics service fails, calculate stats from reports data
if (!isset($stats['data']) || empty($stats['data'])) {
    $statsFilters = ['limit' => 1000];
    if (!empty($selectedCompanyId)) {
        $statsFilters['company_id'] = $selectedCompanyId;
    }

    $allReports = getAllReports($token, $statsFilters);
    $allReportsList = $allReports['data']['reports'] ?? [];

    $totalReports = count($allReportsList);
    $pendingReports = count(array_filter($allReportsList, fn($r) => $r['status'] === 'pending'));
    $inProgressReports = count(array_filter($allReportsList, fn($r) => $r['status'] === 'in_progress'));
    $resolvedReports = count(array_filter($allReportsList, fn($r) => in_array($r['status'], ['resolved', 'closed'])));
} else {
    // Note: Analytics service doesn't support company filtering yet
    // For now, fall back to calculating from filtered reports
    if (!empty($selectedCompanyId)) {
        $statsFilters = ['limit' => 1000, 'company_id' => $selectedCompanyId];
        $allReports = getAllReports($token, $statsFilters);
        $allReportsList = $allReports['data']['reports'] ?? [];

        $totalReports = count($allReportsList);
        $pendingReports = count(array_filter($allReportsList, fn($r) => $r['status'] === 'pending'));
        $inProgressReports = count(array_filter($allReportsList, fn($r) => $r['status'] === 'in_progress'));
        $resolvedReports = count(array_filter($allReportsList, fn($r) => in_array($r['status'], ['resolved', 'closed'])));
    } else {
        $totalReports = $stats['data']['total_reports'] ?? 0;
        $pendingReports = $stats['data']['pending_reports'] ?? 0;
        $inProgressReports = $stats['data']['in_progress_reports'] ?? 0;
        $resolvedReports = $stats['data']['resolved_reports'] ?? 0;
    }
}

$reports = $recentReports['data']['reports'] ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo PLATFORM_NAME; ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <div class="dashboard-container">
        <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

        <div class="main-content">
            <div class="top-nav">
                <h1>Dashboard</h1>
                <div style="display: flex; align-items: center; gap: var(--space-base);">
                    <?php include __DIR__ . '/../../includes/user-profile-dropdown.php'; ?>
                </div>
            </div>

            <div class="content-area">
                <!-- Filter Section -->
                <div style="background: white; border-radius: 8px; padding: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-bottom: 20px;">
                    <form method="GET" action="" style="display: flex; gap: 15px; align-items: end;">
                        <div class="form-group" style="margin: 0; min-width: 250px;">
                            <label class="form-label">Filter by Company</label>
                            <select name="company" class="form-input" onchange="this.form.submit()">
                                <option value="">All Companies</option>
                                <?php foreach ($companies as $company): ?>
                                    <option value="<?php echo $company['id']; ?>"
                                            <?php echo $selectedCompanyId == $company['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($company['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php if (!empty($selectedCompanyId)): ?>
                            <a href="/pages/dashboard.php" class="btn btn-secondary" style="margin: 0;">Clear Filter</a>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="stats-grid">
                    <div class="stat-card stat-card-green">
                        <span class="stat-icon">📊</span>
                        <div class="stat-label">Total Reports</div>
                        <div class="stat-value"><?php echo $totalReports; ?></div>
                    </div>
                    <div class="stat-card stat-card-orange">
                        <span class="stat-icon">⏳</span>
                        <div class="stat-label">Pending Review</div>
                        <div class="stat-value"><?php echo $pendingReports; ?></div>
                    </div>
                    <div class="stat-card stat-card-blue">
                        <span class="stat-icon">🔄</span>
                        <div class="stat-label">In Progress</div>
                        <div class="stat-value"><?php echo $inProgressReports; ?></div>
                    </div>
                    <div class="stat-card stat-card-purple">
                        <span class="stat-icon">✅</span>
                        <div class="stat-label">Resolved</div>
                        <div class="stat-value"><?php echo $resolvedReports; ?></div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Recent Reports
                            <?php if (!empty($selectedCompanyId)):
                                $selectedCompany = array_filter($companies, fn($c) => $c['id'] == $selectedCompanyId);
                                $selectedCompany = reset($selectedCompany);
                                if ($selectedCompany): ?>
                                    <span style="font-size: 14px; color: #666; font-weight: normal;">
                                        (<?php echo htmlspecialchars($selectedCompany['name']); ?>)
                                    </span>
                                <?php endif;
                            endif; ?>
                        </h2>
                        <p class="card-description">Latest submitted whistleblowing reports<?php echo !empty($selectedCompanyId) ? ' for selected company' : ' requiring review'; ?></p>
                    </div>

                    <?php if (empty($reports)): ?>
                        <div class="card-body">
                            <p style="color: hsl(var(--muted-foreground)); text-align: center; padding: var(--space-2xl);">
                                No reports found
                            </p>
                        </div>
                    <?php else: ?>
                        <div class="table-container" style="border: none; box-shadow: none;">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Report Number</th>
                                        <th>Date Submitted</th>
                                        <th>Status</th>
                                        <th>Priority</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($reports as $report): ?>
                                    <tr>
                                        <td style="font-family: monospace; font-weight: 700;">
                                            <?php echo htmlspecialchars($report['report_number'] ?? $report['id']); ?>
                                        </td>
                                        <td><?php echo formatDateUAE($report['created_at'], 'M d, Y'); ?> (UAE)</td>
                                        <td>
                                            <span class="status-badge status-<?php echo strtolower(str_replace('_', '-', $report['status'])); ?>">
                                                <?php echo ucwords(str_replace('_', ' ', $report['status'])); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span style="color: <?php echo $report['priority'] === 'high' ? 'hsl(var(--destructive))' : ($report['priority'] === 'medium' ? 'hsl(var(--warning))' : 'hsl(var(--muted-foreground))'); ?>; font-weight: 700;">
                                                <?php echo ucfirst($report['priority'] ?? 'medium'); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="/pages/report-details.php?id=<?php echo $report['id']; ?>" class="btn btn-sm btn-primary">
                                                View
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="card-footer" style="justify-content: center;">
                            <a href="/pages/reports-list.php" class="btn btn-outline">View All Reports →</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
