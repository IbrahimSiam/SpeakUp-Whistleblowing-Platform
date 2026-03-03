<?php

use App\Controllers\AnalyticsController;
use App\Middleware\AuthMiddleware;
use App\Middleware\CorsMiddleware;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app) {
    // Add CORS middleware
    $app->add(CorsMiddleware::class);

    // OPTIONS for CORS preflight
    $app->options('/{routes:.+}', function ($request, $response) {
        return $response;
    });

    // Public routes
    $app->get('/health', [AnalyticsController::class, 'health']);

    // Protected routes
    $app->group('/api/analytics', function (RouteCollectorProxy $group) {

        // Dashboard statistics
        $group->get('/dashboard', [AnalyticsController::class, 'getDashboard']);

        // Reports by category
        $group->get('/reports/by-category', [AnalyticsController::class, 'getReportsByCategory']);

        // Reports by status
        $group->get('/reports/by-status', [AnalyticsController::class, 'getReportsByStatus']);

        // Reports by priority
        $group->get('/reports/by-priority', [AnalyticsController::class, 'getReportsByPriority']);

        // Reports trend
        $group->get('/reports/trend', [AnalyticsController::class, 'getReportsTrend']);

        // Resolution time
        $group->get('/resolution-time', [AnalyticsController::class, 'getResolutionTime']);

        // Reports by assigned user
        $group->get('/reports/by-user', [AnalyticsController::class, 'getReportsByAssignedUser']);

        // Top categories
        $group->get('/top-categories', [AnalyticsController::class, 'getTopCategories']);

        // Reports by time of day
        $group->get('/reports/by-time', [AnalyticsController::class, 'getReportsByTimeOfDay']);

        // Reports by day of week
        $group->get('/reports/by-day', [AnalyticsController::class, 'getReportsByDayOfWeek']);

        // Response time statistics
        $group->get('/response-time', [AnalyticsController::class, 'getResponseTimeStats']);

        // Monthly comparison
        $group->get('/monthly-comparison', [AnalyticsController::class, 'getMonthlyComparison']);

        // Performance metrics
        $group->get('/performance', [AnalyticsController::class, 'getPerformanceMetrics']);

        // Comprehensive analytics
        $group->get('/comprehensive', [AnalyticsController::class, 'getComprehensiveAnalytics']);

    })->add(AuthMiddleware::class);
};
