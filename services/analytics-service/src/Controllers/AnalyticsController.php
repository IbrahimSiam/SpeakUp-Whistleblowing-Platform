<?php

namespace App\Controllers;

use App\Models\Analytics;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class AnalyticsController
{
    private Analytics $analyticsModel;

    public function __construct()
    {
        $this->analyticsModel = new Analytics();
    }

    /**
     * Get dashboard statistics
     */
    public function getDashboard(Request $request, Response $response): Response
    {
        try {
            $stats = $this->analyticsModel->getDashboardStats();

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $stats
            ]));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Dashboard stats error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve dashboard statistics']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Get reports by category
     */
    public function getReportsByCategory(Request $request, Response $response): Response
    {
        try {
            $data = $this->analyticsModel->getReportsByCategory();

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $data
            ]));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Reports by category error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve reports by category']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Get reports by status
     */
    public function getReportsByStatus(Request $request, Response $response): Response
    {
        try {
            $data = $this->analyticsModel->getReportsByStatus();

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $data
            ]));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Reports by status error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve reports by status']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Get reports by priority
     */
    public function getReportsByPriority(Request $request, Response $response): Response
    {
        try {
            $data = $this->analyticsModel->getReportsByPriority();

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $data
            ]));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Reports by priority error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve reports by priority']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Get reports trend
     */
    public function getReportsTrend(Request $request, Response $response): Response
    {
        try {
            $queryParams = $request->getQueryParams();
            $period = $queryParams['period'] ?? 'month';
            $limit = isset($queryParams['limit']) ? (int) $queryParams['limit'] : 12;

            $data = $this->analyticsModel->getReportsTrend($period, $limit);

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $data
            ]));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Reports trend error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve reports trend']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Get average resolution time
     */
    public function getResolutionTime(Request $request, Response $response): Response
    {
        try {
            $data = $this->analyticsModel->getAverageResolutionTime();

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $data
            ]));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Resolution time error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve resolution time statistics']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Get reports by assigned user
     */
    public function getReportsByAssignedUser(Request $request, Response $response): Response
    {
        try {
            $data = $this->analyticsModel->getReportsByAssignedUser();

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $data
            ]));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Reports by user error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve reports by user']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Get top categories
     */
    public function getTopCategories(Request $request, Response $response): Response
    {
        try {
            $queryParams = $request->getQueryParams();
            $limit = isset($queryParams['limit']) ? (int) $queryParams['limit'] : 5;

            $data = $this->analyticsModel->getTopCategories($limit);

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $data
            ]));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Top categories error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve top categories']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Get reports by time of day
     */
    public function getReportsByTimeOfDay(Request $request, Response $response): Response
    {
        try {
            $data = $this->analyticsModel->getReportsByTimeOfDay();

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $data
            ]));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Reports by time error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve reports by time']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Get reports by day of week
     */
    public function getReportsByDayOfWeek(Request $request, Response $response): Response
    {
        try {
            $data = $this->analyticsModel->getReportsByDayOfWeek();

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $data
            ]));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Reports by day error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve reports by day']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Get response time statistics
     */
    public function getResponseTimeStats(Request $request, Response $response): Response
    {
        try {
            $data = $this->analyticsModel->getResponseTimeStats();

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $data
            ]));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Response time stats error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve response time statistics']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Get monthly comparison
     */
    public function getMonthlyComparison(Request $request, Response $response): Response
    {
        try {
            $data = $this->analyticsModel->getMonthlyComparison();

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $data
            ]));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Monthly comparison error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve monthly comparison']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Get performance metrics
     */
    public function getPerformanceMetrics(Request $request, Response $response): Response
    {
        try {
            $data = $this->analyticsModel->getPerformanceMetrics();

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $data
            ]));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Performance metrics error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve performance metrics']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Get comprehensive analytics
     */
    public function getComprehensiveAnalytics(Request $request, Response $response): Response
    {
        try {
            $data = [
                'dashboard' => $this->analyticsModel->getDashboardStats(),
                'by_category' => $this->analyticsModel->getReportsByCategory(),
                'by_status' => $this->analyticsModel->getReportsByStatus(),
                'by_priority' => $this->analyticsModel->getReportsByPriority(),
                'trend' => $this->analyticsModel->getReportsTrend('month', 6),
                'resolution_time' => $this->analyticsModel->getAverageResolutionTime(),
                'top_categories' => $this->analyticsModel->getTopCategories(5),
                'performance' => $this->analyticsModel->getPerformanceMetrics()
            ];

            $response->getBody()->write(json_encode([
                'success' => true,
                'data' => $data
            ]));
            return $response->withHeader('Content-Type', 'application/json');

        } catch (\Exception $e) {
            error_log('Comprehensive analytics error: ' . $e->getMessage());
            $response->getBody()->write(json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve comprehensive analytics']
            ]));
            return $response->withStatus(500)->withHeader('Content-Type', 'application/json');
        }
    }

    /**
     * Health check
     */
    public function health(Request $request, Response $response): Response
    {
        $response->getBody()->write(json_encode([
            'success' => true,
            'service' => 'analytics-service',
            'status' => 'healthy',
            'timestamp' => date('Y-m-d H:i:s')
        ]));
        return $response->withHeader('Content-Type', 'application/json');
    }
}
