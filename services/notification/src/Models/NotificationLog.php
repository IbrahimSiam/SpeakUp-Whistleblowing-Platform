<?php

namespace App\Models;

use App\Database\Database;
use PDO;

class NotificationLog
{
    /**
     * Create a notification log entry
     */
    public static function create(
        string $type,
        string $recipient,
        string $subject,
        string $status,
        ?string $errorMessage = null,
        ?array $metadata = null
    ): ?array {
        $db = Database::getConnection();

        $sql = "INSERT INTO notification_log (type, recipient, subject, status, error_message, metadata, created_at)
                VALUES (:type, :recipient, :subject, :status, :error_message, :metadata, NOW())
                RETURNING id, type, recipient, subject, status, created_at";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':type' => $type,
            ':recipient' => $recipient,
            ':subject' => $subject,
            ':status' => $status,
            ':error_message' => $errorMessage,
            ':metadata' => json_encode($metadata ?: [])
        ]);

        return $stmt->fetch();
    }

    /**
     * Find log entry by ID
     */
    public static function findById(int $id): ?array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM notification_log WHERE id = :id LIMIT 1";

        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $id]);

        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Get logs by recipient
     */
    public static function getByRecipient(string $recipient, int $limit = 50): array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM notification_log
                WHERE recipient = :recipient
                ORDER BY created_at DESC
                LIMIT :limit";

        $stmt = $db->prepare($sql);
        $stmt->bindValue(':recipient', $recipient);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Get logs by type
     */
    public static function getByType(string $type, int $limit = 100): array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM notification_log
                WHERE type = :type
                ORDER BY created_at DESC
                LIMIT :limit";

        $stmt = $db->prepare($sql);
        $stmt->bindValue(':type', $type);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Get logs by status
     */
    public static function getByStatus(string $status, int $limit = 100): array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM notification_log
                WHERE status = :status
                ORDER BY created_at DESC
                LIMIT :limit";

        $stmt = $db->prepare($sql);
        $stmt->bindValue(':status', $status);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Get recent logs
     */
    public static function getRecent(int $limit = 50): array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM notification_log
                ORDER BY created_at DESC
                LIMIT :limit";

        $stmt = $db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Get logs with filters
     */
    public static function getWithFilters(
        ?string $type = null,
        ?string $status = null,
        ?string $recipient = null,
        ?string $startDate = null,
        ?string $endDate = null,
        int $limit = 100,
        int $offset = 0
    ): array {
        $db = Database::getConnection();

        $conditions = [];
        $params = [];

        if ($type !== null) {
            $conditions[] = "type = :type";
            $params[':type'] = $type;
        }

        if ($status !== null) {
            $conditions[] = "status = :status";
            $params[':status'] = $status;
        }

        if ($recipient !== null) {
            $conditions[] = "recipient = :recipient";
            $params[':recipient'] = $recipient;
        }

        if ($startDate !== null) {
            $conditions[] = "created_at >= :start_date";
            $params[':start_date'] = $startDate;
        }

        if ($endDate !== null) {
            $conditions[] = "created_at <= :end_date";
            $params[':end_date'] = $endDate;
        }

        $whereClause = empty($conditions) ? '' : 'WHERE ' . implode(' AND ', $conditions);

        $sql = "SELECT * FROM notification_log
                {$whereClause}
                ORDER BY created_at DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $db->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Get statistics
     */
    public static function getStatistics(?string $startDate = null, ?string $endDate = null): array
    {
        $db = Database::getConnection();

        $conditions = [];
        $params = [];

        if ($startDate !== null) {
            $conditions[] = "created_at >= :start_date";
            $params[':start_date'] = $startDate;
        }

        if ($endDate !== null) {
            $conditions[] = "created_at <= :end_date";
            $params[':end_date'] = $endDate;
        }

        $whereClause = empty($conditions) ? '' : 'WHERE ' . implode(' AND ', $conditions);

        $sql = "SELECT
                    type,
                    status,
                    COUNT(*) as count
                FROM notification_log
                {$whereClause}
                GROUP BY type, status";

        $stmt = $db->prepare($sql);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Clean old logs
     */
    public static function cleanOldLogs(int $daysOld = 90): int
    {
        $db = Database::getConnection();

        $sql = "DELETE FROM notification_log
                WHERE created_at < NOW() - INTERVAL ':days days'";

        $stmt = $db->prepare($sql);
        $stmt->execute([':days' => $daysOld]);

        return $stmt->rowCount();
    }

    /**
     * Count total logs
     */
    public static function count(): int
    {
        $db = Database::getConnection();

        $sql = "SELECT COUNT(*) as count FROM notification_log";

        $stmt = $db->query($sql);
        $result = $stmt->fetch();

        return (int) $result['count'];
    }
}
