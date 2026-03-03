<?php

namespace App\Models;

use App\Database\Database;
use PDO;

class NotificationQueue
{
    /**
     * Add notification to queue
     */
    public static function enqueue(
        string $type,
        string $recipient,
        string $subject,
        string $body,
        ?array $metadata = null,
        int $priority = 5
    ): ?array {
        $db = Database::getConnection();

        $sql = "INSERT INTO notification_queue (type, recipient, subject, body, metadata, priority, status, created_at)
                VALUES (:type, :recipient, :subject, :body, :metadata, :priority, 'pending', NOW())
                RETURNING id, type, recipient, subject, status, priority, created_at";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':type' => $type,
            ':recipient' => $recipient,
            ':subject' => $subject,
            ':body' => $body,
            ':metadata' => json_encode($metadata ?: []),
            ':priority' => $priority
        ]);

        return $stmt->fetch();
    }

    /**
     * Get pending notifications
     */
    public static function getPending(int $limit = 10): array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM notification_queue
                WHERE status = 'pending'
                AND (scheduled_at IS NULL OR scheduled_at <= NOW())
                ORDER BY priority DESC, created_at ASC
                LIMIT :limit";

        $stmt = $db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Mark notification as processing
     */
    public static function markAsProcessing(int $id): bool
    {
        $db = Database::getConnection();

        $sql = "UPDATE notification_queue
                SET status = 'processing', updated_at = NOW()
                WHERE id = :id";

        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Mark notification as sent
     */
    public static function markAsSent(int $id): bool
    {
        $db = Database::getConnection();

        $sql = "UPDATE notification_queue
                SET status = 'sent', sent_at = NOW(), updated_at = NOW()
                WHERE id = :id";

        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Mark notification as failed
     */
    public static function markAsFailed(int $id, string $errorMessage, int $attempts = 1): bool
    {
        $db = Database::getConnection();

        $sql = "UPDATE notification_queue
                SET status = 'failed',
                    error_message = :error_message,
                    attempts = :attempts,
                    updated_at = NOW()
                WHERE id = :id";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id' => $id,
            ':error_message' => $errorMessage,
            ':attempts' => $attempts
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Retry failed notification
     */
    public static function retry(int $id, int $maxAttempts = 3): bool
    {
        $db = Database::getConnection();

        $sql = "UPDATE notification_queue
                SET status = 'pending',
                    attempts = attempts + 1,
                    updated_at = NOW()
                WHERE id = :id
                AND attempts < :max_attempts";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id' => $id,
            ':max_attempts' => $maxAttempts
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Find notification by ID
     */
    public static function findById(int $id): ?array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM notification_queue WHERE id = :id LIMIT 1";

        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $id]);

        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Delete notification
     */
    public static function delete(int $id): bool
    {
        $db = Database::getConnection();

        $sql = "DELETE FROM notification_queue WHERE id = :id";

        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Clean old sent notifications
     */
    public static function cleanOldSent(int $daysOld = 30): int
    {
        $db = Database::getConnection();

        $sql = "DELETE FROM notification_queue
                WHERE status = 'sent'
                AND sent_at < NOW() - INTERVAL ':days days'";

        $stmt = $db->prepare($sql);
        $stmt->execute([':days' => $daysOld]);

        return $stmt->rowCount();
    }

    /**
     * Get queue statistics
     */
    public static function getStatistics(): array
    {
        $db = Database::getConnection();

        $sql = "SELECT
                    status,
                    COUNT(*) as count
                FROM notification_queue
                GROUP BY status";

        $stmt = $db->query($sql);
        $results = $stmt->fetchAll();

        $stats = [
            'pending' => 0,
            'processing' => 0,
            'sent' => 0,
            'failed' => 0
        ];

        foreach ($results as $row) {
            $stats[$row['status']] = (int) $row['count'];
        }

        return $stats;
    }
}
