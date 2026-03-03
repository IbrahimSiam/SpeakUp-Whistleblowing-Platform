<?php

namespace App\Models;

use App\Database\Database;
use PDO;
use App\Models\Tag;

class Report
{
    /**
     * Create a new report
     */
    public static function create(array $data): ?int
    {
        $db = Database::getConnection();

        $sql = "INSERT INTO reports
                (report_number, form_id, form_version, category_id, status, priority,
                 language, assigned_to, company_id, company_other_text, reporter_type_id, created_at, updated_at)
                VALUES
                (:report_number, :form_id, :form_version, :category_id, :status, :priority,
                 :language, :assigned_to, :company_id, :company_other_text, :reporter_type_id, NOW(), NOW())
                RETURNING id";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':report_number' => $data['report_number'],
            ':form_id' => $data['form_id'],
            ':form_version' => $data['form_version'] ?? 1,
            ':category_id' => $data['category_id'] ?? null,
            ':status' => $data['status'] ?? 'submitted',
            ':priority' => $data['priority'] ?? 'medium',
            ':language' => $data['language'] ?? 'en',
            ':assigned_to' => $data['assigned_to'] ?? null,
            ':company_id' => $data['company_id'] ?? null,
            ':company_other_text' => $data['company_other_text'] ?? null,
            ':reporter_type_id' => $data['reporter_type_id'] ?? null,
        ]);

        $result = $stmt->fetch();
        return $result ? (int)$result['id'] : null;
    }

    /**
     * Find report by ID
     */
    public static function findById(int $id): ?array
    {
        $db = Database::getConnection();

        // Note: Companies and reporter_types are in settings_db (different database)
        // We fetch them separately via API
        $sql = "SELECT r.*, c.name as category_name
                FROM reports r
                LEFT JOIN categories c ON r.category_id = c.id
                WHERE r.id = :id";

        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $id]);

        $result = $stmt->fetch();

        // Include tags and reporter type if report exists
        if ($result) {
            $result['tags'] = Tag::getByReportId($id);

            // Fetch reporter type from settings service if reporter_type_id exists
            if (!empty($result['reporter_type_id'])) {
                $result['reporter_type'] = self::getReporterTypeName($result['reporter_type_id']);
            }
        }

        return $result ?: null;
    }

    /**
     * Get reporter type name from settings service
     */
    private static function getReporterTypeName(int $reporterTypeId): ?string
    {
        $settingsServiceUrl = getenv('SETTINGS_SERVICE_URL') ?: 'http://settings-service:3008';
        $url = $settingsServiceUrl . '/api/internal/reporter-types/' . $reporterTypeId;

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 2); // 2 second timeout

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 200 && $response) {
            $data = json_decode($response, true);
            return $data['data']['name'] ?? null;
        }

        return null;
    }

    /**
     * Find report by report number
     */
    public static function findByReportNumber(string $reportNumber): ?array
    {
        $db = Database::getConnection();

        $sql = "SELECT r.*, c.name as category_name
                FROM reports r
                LEFT JOIN categories c ON r.category_id = c.id
                WHERE r.report_number = :report_number";

        $stmt = $db->prepare($sql);
        $stmt->execute([':report_number' => $reportNumber]);

        $result = $stmt->fetch();

        // Include tags and reporter type if report exists
        if ($result) {
            $result['tags'] = Tag::getByReportId($result['id']);

            // Fetch reporter type from settings service if reporter_type_id exists
            if (!empty($result['reporter_type_id'])) {
                $result['reporter_type'] = self::getReporterTypeName($result['reporter_type_id']);
            }
        }

        return $result ?: null;
    }

    /**
     * Get all reports with filters
     */
    public static function getAll(array $filters = []): array
    {
        $db = Database::getConnection();

        $sql = "SELECT r.*, c.name as category_name
                FROM reports r
                LEFT JOIN categories c ON r.category_id = c.id
                WHERE 1=1";
        $params = [];

        if (!empty($filters['status'])) {
            $sql .= " AND r.status = :status";
            $params[':status'] = $filters['status'];
        }

        if (!empty($filters['category_id'])) {
            $sql .= " AND r.category_id = :category_id";
            $params[':category_id'] = (int)$filters['category_id'];
        }

        if (!empty($filters['priority'])) {
            $sql .= " AND r.priority = :priority";
            $params[':priority'] = $filters['priority'];
        }

        if (!empty($filters['assigned_to'])) {
            $sql .= " AND r.assigned_to = :assigned_to";
            $params[':assigned_to'] = (int)$filters['assigned_to'];
        }

        if (!empty($filters['search'])) {
            $sql .= " AND r.report_number LIKE :search";
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        if (!empty($filters['company_id'])) {
            $sql .= " AND r.company_id = :company_id";
            $params[':company_id'] = (int)$filters['company_id'];
        }

        if (!empty($filters['reporter_type_id'])) {
            $sql .= " AND r.reporter_type_id = :reporter_type_id";
            $params[':reporter_type_id'] = (int)$filters['reporter_type_id'];
        }

        if (!empty($filters['date_from'])) {
            $sql .= " AND r.created_at >= :date_from";
            $params[':date_from'] = $filters['date_from'];
        }

        if (!empty($filters['date_to'])) {
            $sql .= " AND r.created_at <= :date_to";
            $params[':date_to'] = $filters['date_to'];
        }

        // Sorting
        $sortBy = $filters['sort_by'] ?? 'created_at';
        $sortOrder = $filters['sort_order'] ?? 'DESC';
        $allowedSortFields = ['created_at', 'updated_at', 'status', 'priority', 'report_number'];
        $sortBy = in_array($sortBy, $allowedSortFields) ? $sortBy : 'created_at';
        $sortOrder = strtoupper($sortOrder) === 'ASC' ? 'ASC' : 'DESC';

        $sql .= " ORDER BY r.$sortBy $sortOrder";

        // Pagination
        if (!empty($filters['limit'])) {
            $sql .= " LIMIT :limit";
            $params[':limit'] = (int)$filters['limit'];
        }

        if (!empty($filters['offset'])) {
            $sql .= " OFFSET :offset";
            $params[':offset'] = (int)$filters['offset'];
        }

        $stmt = $db->prepare($sql);

        foreach ($params as $key => $value) {
            if (in_array($key, [':limit', ':offset', ':category_id', ':assigned_to', ':company_id', ':reporter_type_id'])) {
                $stmt->bindValue($key, $value, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($key, $value);
            }
        }

        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Update report
     */
    public static function update(int $id, array $data): bool
    {
        $db = Database::getConnection();

        $fields = [];
        $params = [':id' => $id];

        if (isset($data['status'])) {
            $fields[] = "status = :status";
            $params[':status'] = $data['status'];
        }

        if (isset($data['priority'])) {
            $fields[] = "priority = :priority";
            $params[':priority'] = $data['priority'];
        }

        if (isset($data['category_id'])) {
            $fields[] = "category_id = :category_id";
            $params[':category_id'] = $data['category_id'];
        }

        if (isset($data['assigned_to'])) {
            $fields[] = "assigned_to = :assigned_to";
            $params[':assigned_to'] = $data['assigned_to'];
        }

        if (empty($fields)) {
            return false;
        }

        $fields[] = "updated_at = NOW()";

        $sql = "UPDATE reports SET " . implode(', ', $fields) . " WHERE id = :id";

        $stmt = $db->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Update report status
     */
    public static function updateStatus(int $id, string $status): bool
    {
        return self::update($id, ['status' => $status]);
    }

    /**
     * Assign report to user
     */
    public static function assign(int $id, int $userId): bool
    {
        return self::update($id, ['assigned_to' => $userId]);
    }

    /**
     * Delete report (soft delete)
     */
    public static function delete(int $id): bool
    {
        $db = Database::getConnection();

        $sql = "UPDATE reports SET status = 'deleted', updated_at = NOW() WHERE id = :id";

        $stmt = $db->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Count reports
     */
    public static function count(array $filters = []): int
    {
        $db = Database::getConnection();

        $sql = "SELECT COUNT(*) as total FROM reports WHERE 1=1";
        $params = [];

        if (!empty($filters['status'])) {
            $sql .= " AND status = :status";
            $params[':status'] = $filters['status'];
        }

        if (!empty($filters['category_id'])) {
            $sql .= " AND category_id = :category_id";
            $params[':category_id'] = (int)$filters['category_id'];
        }

        if (!empty($filters['assigned_to'])) {
            $sql .= " AND assigned_to = :assigned_to";
            $params[':assigned_to'] = (int)$filters['assigned_to'];
        }

        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        $result = $stmt->fetch();
        return (int)$result['total'];
    }

    /**
     * Get reports by status
     */
    public static function getByStatus(string $status, int $limit = 10): array
    {
        return self::getAll(['status' => $status, 'limit' => $limit]);
    }

    /**
     * Get reports assigned to user
     */
    public static function getAssignedTo(int $userId, int $limit = 50): array
    {
        return self::getAll(['assigned_to' => $userId, 'limit' => $limit]);
    }

    /**
     * Check if report number exists
     */
    public static function reportNumberExists(string $reportNumber): bool
    {
        $db = Database::getConnection();

        $sql = "SELECT COUNT(*) as count FROM reports WHERE report_number = :report_number";

        $stmt = $db->prepare($sql);
        $stmt->execute([':report_number' => $reportNumber]);

        $result = $stmt->fetch();
        return (int)$result['count'] > 0;
    }

    /**
     * Get statistics
     */
    public static function getStatistics(): array
    {
        $db = Database::getConnection();

        $sql = "SELECT
                    COUNT(*) as total,
                    COUNT(CASE WHEN status = 'submitted' THEN 1 END) as submitted,
                    COUNT(CASE WHEN status = 'under_review' THEN 1 END) as under_review,
                    COUNT(CASE WHEN status = 'investigating' THEN 1 END) as investigating,
                    COUNT(CASE WHEN status = 'resolved' THEN 1 END) as resolved,
                    COUNT(CASE WHEN status = 'closed' THEN 1 END) as closed,
                    COUNT(CASE WHEN created_at >= NOW() - INTERVAL '30 days' THEN 1 END) as last_30_days
                FROM reports
                WHERE status != 'deleted'";

        $stmt = $db->query($sql);
        return $stmt->fetch();
    }
}
