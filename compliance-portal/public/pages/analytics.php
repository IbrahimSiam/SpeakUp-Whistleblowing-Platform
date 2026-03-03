<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth-check.php';
require_once __DIR__ . '/../../includes/api.php';

$token = $_SESSION['access_token'];
$user = $_SESSION['user'];

// Get all reports to calculate statistics
$allReportsResult = getAllReports($token, ['limit' => 1000]);

// Check if token expired and handle the response
if (!$allReportsResult || !isset($allReportsResult['success']) || !$allReportsResult['success']) {
    // Try to get reports without complex error handling
    $reports = [];
    // If API fails, try to fetch directly from database as fallback
    try {
        $pdo = new PDO(
            "pgsql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME,
            DB_USER,
            DB_PASS
        );
        $stmt = $pdo->query("SELECT * FROM reports ORDER BY created_at DESC LIMIT 1000");
        $reports = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $reports = [];
    }
} else {
    $reports = $allReportsResult['data']['reports'] ?? [];
}

// Calculate basic statistics
$totalReports = count($reports);
$statusCounts = [
    'pending' => 0,
    'in_progress' => 0,
    'resolved' => 0,
    'closed' => 0
];

$priorityCounts = [
    'low' => 0,
    'medium' => 0,
    'high' => 0,
    'critical' => 0
];

$monthlyReports = [];

foreach ($reports as $report) {
    // Count by status
    $status = $report['status'] ?? 'pending';
    if (isset($statusCounts[$status])) {
        $statusCounts[$status]++;
    }

    // Count by priority
    $priority = $report['priority'] ?? 'medium';
    if (isset($priorityCounts[$priority])) {
        $priorityCounts[$priority]++;
    }

    // Count by month
    $month = date('Y-m', strtotime($report['created_at']));
    if (!isset($monthlyReports[$month])) {
        $monthlyReports[$month] = 0;
    }
    $monthlyReports[$month]++;
}

// Get last 6 months for chart
$last6Months = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $last6Months[$month] = $monthlyReports[$month] ?? 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics - <?php echo PLATFORM_NAME; ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .analytics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: var(--space-lg);
            margin-top: var(--space-lg);
        }

        .chart-card {
            background: var(--card);
            border-radius: var(--radius);
            padding: var(--space-lg);
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            border: 1px solid var(--border);
        }

        .chart-card h2 {
            font-size: 1.25rem;
            margin-bottom: var(--space-md);
            color: var(--foreground);
        }

        .stats-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: var(--space-md);
            margin-bottom: var(--space-lg);
        }

        .stat-box {
            background: var(--card);
            border-radius: var(--radius);
            padding: var(--space-md);
            text-align: center;
            border: 1px solid var(--border);
        }

        .stat-box .number {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary);
        }

        .stat-box .label {
            font-size: 0.9rem;
            color: var(--muted-foreground);
            margin-top: var(--space-xs);
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

        <div class="main-content">
            <div class="top-nav">
                <h1>Analytics Dashboard</h1>
                <?php include __DIR__ . '/../../includes/user-profile-dropdown.php'; ?>
            </div>

            <div class="content-area">
                <!-- Summary Stats -->
                <div class="stats-row">
                    <div class="stat-box">
                        <div class="number"><?php echo $totalReports; ?></div>
                        <div class="label">Total Reports</div>
                    </div>
                    <div class="stat-box">
                        <div class="number"><?php echo $statusCounts['pending']; ?></div>
                        <div class="label">Pending Reports</div>
                    </div>
                    <div class="stat-box">
                        <div class="number"><?php echo $statusCounts['in_progress']; ?></div>
                        <div class="label">In Progress</div>
                    </div>
                    <div class="stat-box">
                        <div class="number"><?php echo $statusCounts['resolved']; ?></div>
                        <div class="label">Resolved Reports</div>
                    </div>
                </div>

                <!-- Charts Grid -->
                <div class="analytics-grid">
                    <!-- Reports by Status -->
                    <div class="chart-card">
                        <h2>Reports by Status</h2>
                        <canvas id="statusChart"></canvas>
                    </div>

                    <!-- Reports by Priority -->
                    <div class="chart-card">
                        <h2>Reports by Priority</h2>
                        <canvas id="priorityChart"></canvas>
                    </div>

                    <!-- Monthly Reports Trend -->
                    <div class="chart-card" style="grid-column: span 2;">
                        <h2>Monthly Reports Received</h2>
                        <canvas id="monthlyChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Chart.js configuration with your color scheme
        const chartColors = {
            primary: '#15B67F',
            secondary: '#922B21',
            warning: '#F39C12',
            info: '#3498DB',
            success: '#27AE60',
            danger: '#E74C3C'
        };

        // Status Chart (Doughnut)
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: ['Pending', 'In Progress', 'Resolved', 'Closed'],
                datasets: [{
                    data: [
                        <?php echo $statusCounts['pending']; ?>,
                        <?php echo $statusCounts['in_progress']; ?>,
                        <?php echo $statusCounts['resolved']; ?>,
                        <?php echo $statusCounts['closed']; ?>
                    ],
                    backgroundColor: [
                        chartColors.warning,
                        chartColors.info,
                        chartColors.success,
                        chartColors.secondary
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });

        // Priority Chart (Bar)
        const priorityCtx = document.getElementById('priorityChart').getContext('2d');
        new Chart(priorityCtx, {
            type: 'bar',
            data: {
                labels: ['Low', 'Medium', 'High', 'Critical'],
                datasets: [{
                    label: 'Number of Reports',
                    data: [
                        <?php echo $priorityCounts['low']; ?>,
                        <?php echo $priorityCounts['medium']; ?>,
                        <?php echo $priorityCounts['high']; ?>,
                        <?php echo $priorityCounts['critical']; ?>
                    ],
                    backgroundColor: [
                        chartColors.success,
                        chartColors.primary,
                        chartColors.warning,
                        chartColors.danger
                    ]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });

        // Monthly Trend Chart (Line)
        const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
        new Chart(monthlyCtx, {
            type: 'line',
            data: {
                labels: [<?php echo "'" . implode("','", array_keys($last6Months)) . "'"; ?>],
                datasets: [{
                    label: 'Reports Received',
                    data: [<?php echo implode(',', array_values($last6Months)); ?>],
                    borderColor: chartColors.primary,
                    backgroundColor: chartColors.primary + '20',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>