<?php

namespace App\Models;

use App\Database\Database;
use PDO;

class Analytics
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Get dashboard statistics
     */
    public function getDashboardStats(): array
    {
        $sql = "SELECT
                    COUNT(*) as total_reports,
                    COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_reports,
                    COUNT(CASE WHEN status = 'in_progress' THEN 1 END) as in_progress_reports,
                    COUNT(CASE WHEN status = 'resolved' THEN 1 END) as resolved_reports,
                    COUNT(CASE WHEN status = 'closed' THEN 1 END) as closed_reports,
                    COUNT(CASE WHEN priority = 'high' THEN 1 END) as high_priority,
                    COUNT(CASE WHEN priority = 'critical' THEN 1 END) as critical_priority,
                    COUNT(CASE WHEN created_at >= CURRENT_DATE - INTERVAL '30 days' THEN 1 END) as reports_last_30_days,
                    COUNT(CASE WHEN created_at >= CURRENT_DATE - INTERVAL '7 days' THEN 1 END) as reports_last_7_days
                FROM reports";

        $stmt = $this->db->query($sql);
        return $stmt->fetch();
    }

    /**
     * Get reports by category
     */
    public function getReportsByCategory(): array
    {
        $sql = "SELECT
                    c.name as category_name,
                    COUNT(r.id) as count,
                    ROUND(COUNT(r.id) * 100.0 / NULLIF((SELECT COUNT(*) FROM reports), 0), 2) as percentage
                FROM categories c
                LEFT JOIN reports r ON r.category_id = c.id
                GROUP BY c.id, c.name
                ORDER BY count DESC";

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Get reports by status
     */
    public function getReportsByStatus(): array
    {
        $sql = "SELECT
                    status,
                    COUNT(*) as count,
                    ROUND(COUNT(*) * 100.0 / NULLIF((SELECT COUNT(*) FROM reports), 0), 2) as percentage
                FROM reports
                GROUP BY status
                ORDER BY count DESC";

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Get reports by priority
     */
    public function getReportsByPriority(): array
    {
        $sql = "SELECT
                    priority,
                    COUNT(*) as count,
                    ROUND(COUNT(*) * 100.0 / NULLIF((SELECT COUNT(*) FROM reports), 0), 2) as percentage
                FROM reports
                GROUP BY priority
                ORDER BY
                    CASE priority
                        WHEN 'critical' THEN 1
                        WHEN 'high' THEN 2
                        WHEN 'medium' THEN 3
                        WHEN 'low' THEN 4
                    END";

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Get reports trend over time
     */
    public function getReportsTrend(string $period = 'month', int $limit = 12): array
    {
        $dateFormat = match($period) {
            'day' => 'YYYY-MM-DD',
            'week' => 'YYYY-"W"IW',
            'month' => 'YYYY-MM',
            'year' => 'YYYY',
            default => 'YYYY-MM'
        };

        $interval = match($period) {
            'day' => '30 days',
            'week' => '12 weeks',
            'month' => '12 months',
            'year' => '5 years',
            default => '12 months'
        };

        $sql = "SELECT
                    TO_CHAR(created_at, '{$dateFormat}') as period,
                    COUNT(*) as count,
                    COUNT(CASE WHEN status = 'resolved' THEN 1 END) as resolved_count,
                    COUNT(CASE WHEN status = 'closed' THEN 1 END) as closed_count
                FROM reports
                WHERE deleted_at IS NULL
                AND created_at >= CURRENT_DATE - INTERVAL '{$interval}'
                GROUP BY period
                ORDER BY period DESC
                LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return array_reverse($stmt->fetchAll());
    }

    /**
     * Get average resolution time
     */
    public function getAverageResolutionTime(): array
    {
        $sql = "SELECT
                    ROUND(AVG(EXTRACT(EPOCH FROM (updated_at - created_at)) / 3600), 2) as avg_hours,
                    ROUND(AVG(EXTRACT(EPOCH FROM (updated_at - created_at)) / 86400), 2) as avg_days,
                    MIN(EXTRACT(EPOCH FROM (updated_at - created_at)) / 3600) as min_hours,
                    MAX(EXTRACT(EPOCH FROM (updated_at - created_at)) / 3600) as max_hours
                FROM reports
                WHERE status IN ('resolved', 'closed')
                AND deleted_at IS NULL";

        $stmt = $this->db->query($sql);
        return $stmt->fetch();
    }

    /**
     * Get reports by assigned user
     */
    public function getReportsByAssignedUser(): array
    {
        $sql = "SELECT
                    assigned_to,
                    COUNT(*) as total_reports,
                    COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending,
                    COUNT(CASE WHEN status = 'in_progress' THEN 1 END) as in_progress,
                    COUNT(CASE WHEN status = 'resolved' THEN 1 END) as resolved
                FROM reports
                WHERE deleted_at IS NULL
                AND assigned_to IS NOT NULL
                GROUP BY assigned_to
                ORDER BY total_reports DESC";

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Get top categories
     */
    public function getTopCategories(int $limit = 5): array
    {
        $sql = "SELECT
                    c.name as category_name,
                    COUNT(r.id) as count
                FROM categories c
                INNER JOIN reports r ON r.category_id = c.id AND r.deleted_at IS NULL
                GROUP BY c.id, c.name
                ORDER BY count DESC
                LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Get reports created by time of day
     */
    public function getReportsByTimeOfDay(): array
    {
        $sql = "SELECT
                    EXTRACT(HOUR FROM created_at) as hour,
                    COUNT(*) as count
                FROM reports
                WHERE deleted_at IS NULL
                GROUP BY hour
                ORDER BY hour";

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Get reports by day of week
     */
    public function getReportsByDayOfWeek(): array
    {
        $sql = "SELECT
                    TO_CHAR(created_at, 'Day') as day_name,
                    EXTRACT(DOW FROM created_at) as day_number,
                    COUNT(*) as count
                FROM reports
                WHERE deleted_at IS NULL
                GROUP BY day_name, day_number
                ORDER BY day_number";

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Get response time statistics
     */
    public function getResponseTimeStats(): array
    {
        $sql = "SELECT
                    COUNT(*) as total_reports,
                    COUNT(CASE WHEN assigned_to IS NOT NULL THEN 1 END) as assigned_reports,
                    ROUND(AVG(CASE WHEN assigned_at IS NOT NULL THEN
                        EXTRACT(EPOCH FROM (assigned_at - created_at)) / 3600
                    END), 2) as avg_assignment_hours,
                    COUNT(CASE WHEN assigned_at IS NOT NULL AND
                        (assigned_at - created_at) <= INTERVAL '24 hours' THEN 1 END) as assigned_within_24h
                FROM reports
                WHERE deleted_at IS NULL";

        $stmt = $this->db->query($sql);
        return $stmt->fetch();
    }

    /**
     * Get monthly comparison
     */
    public function getMonthlyComparison(): array
    {
        $sql = "SELECT
                    TO_CHAR(created_at, 'YYYY-MM') as month,
                    COUNT(*) as total,
                    COUNT(CASE WHEN status = 'resolved' THEN 1 END) as resolved,
                    ROUND(COUNT(CASE WHEN status = 'resolved' THEN 1 END) * 100.0 / NULLIF(COUNT(*), 0), 2) as resolution_rate
                FROM reports
                WHERE deleted_at IS NULL
                AND created_at >= CURRENT_DATE - INTERVAL '6 months'
                GROUP BY month
                ORDER BY month DESC
                LIMIT 6";

        $stmt = $this->db->query($sql);
        return array_reverse($stmt->fetchAll());
    }

    /**
     * Get category trends
     */
    public function getCategoryTrends(int $categoryId, int $months = 6): array
    {
        $sql = "SELECT
                    TO_CHAR(created_at, 'YYYY-MM') as month,
                    COUNT(*) as count
                FROM reports
                WHERE category_id = :category_id
                AND deleted_at IS NULL
                AND created_at >= CURRENT_DATE - INTERVAL ':months months'
                GROUP BY month
                ORDER BY month DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'category_id' => $categoryId,
            'months' => $months
        ]);

        return array_reverse($stmt->fetchAll());
    }

    /**
     * Get performance metrics
     */
    public function getPerformanceMetrics(): array
    {
        $sql = "SELECT
                    COUNT(*) as total_reports,
                    COUNT(CASE WHEN status IN ('resolved', 'closed') THEN 1 END) as completed_reports,
                    ROUND(COUNT(CASE WHEN status IN ('resolved', 'closed') THEN 1 END) * 100.0 / NULLIF(COUNT(*), 0), 2) as completion_rate,
                    COUNT(CASE WHEN priority IN ('high', 'critical') THEN 1 END) as high_priority_reports,
                    COUNT(CASE WHEN created_at >= CURRENT_DATE - INTERVAL '30 days' THEN 1 END) as recent_reports,
                    AVG(CASE WHEN status IN ('resolved', 'closed') THEN
                        EXTRACT(EPOCH FROM (updated_at - created_at)) / 86400
                    END) as avg_resolution_days
                FROM reports
                WHERE deleted_at IS NULL";

        $stmt = $this->db->query($sql);
        return $stmt->fetch();
    }
}
