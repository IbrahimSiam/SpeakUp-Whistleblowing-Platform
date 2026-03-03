<?php

namespace App\Models;

use App\Database\Database;
use PDO;

class Message
{
    /**
     * Create a new message
     */
    public static function create(array $data): ?int
    {
        $db = Database::getConnection();

        $sql = "INSERT INTO messages
                (report_id, sender_type, sender_id, message, is_read, attachment_file_id, has_attachment, created_at)
                VALUES
                (:report_id, :sender_type, :sender_id, :message, :is_read, :attachment_file_id, :has_attachment, NOW())
                RETURNING id";

        $stmt = $db->prepare($sql);
        $stmt->bindValue(':report_id', $data['report_id'], PDO::PARAM_INT);
        $stmt->bindValue(':sender_type', $data['sender_type']);
        $stmt->bindValue(':sender_id', $data['sender_id'] ?? null, $data['sender_id'] ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':message', $data['message']);
        $stmt->bindValue(':is_read', $data['is_read'] ?? false, PDO::PARAM_BOOL);
        $stmt->bindValue(':attachment_file_id', $data['attachment_file_id'] ?? null, isset($data['attachment_file_id']) ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':has_attachment', !empty($data['attachment_file_id']), PDO::PARAM_BOOL);
        $stmt->execute();

        $result = $stmt->fetch();
        return $result ? (int)$result['id'] : null;
    }

    /**
     * Find message by ID
     */
    public static function findById(int $id): ?array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM messages WHERE id = :id";

        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $id]);

        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Get all messages for a report
     */
    public static function getByReportId(int $reportId, array $filters = []): array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM messages WHERE report_id = :report_id";
        $params = [':report_id' => $reportId];

        if (!empty($filters['sender_type'])) {
            $sql .= " AND sender_type = :sender_type";
            $params[':sender_type'] = $filters['sender_type'];
        }

        if (isset($filters['is_read'])) {
            $sql .= " AND is_read = :is_read";
            $params[':is_read'] = filter_var($filters['is_read'], FILTER_VALIDATE_BOOLEAN);
        }

        $sql .= " ORDER BY created_at ASC";

        if (!empty($filters['limit'])) {
            $sql .= " LIMIT :limit";
            $params[':limit'] = (int)$filters['limit'];
        }

        $stmt = $db->prepare($sql);

        foreach ($params as $key => $value) {
            if (in_array($key, [':limit'])) {
                $stmt->bindValue($key, $value, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($key, $value);
            }
        }

        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Mark message as read
     */
    public static function markAsRead(int $id): bool
    {
        $db = Database::getConnection();

        $sql = "UPDATE messages SET is_read = true WHERE id = :id";

        $stmt = $db->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Mark all messages in report as read
     */
    public static function markAllAsRead(int $reportId, ?string $senderType = null): bool
    {
        $db = Database::getConnection();

        $sql = "UPDATE messages SET is_read = true WHERE report_id = :report_id";
        $params = [':report_id' => $reportId];

        if ($senderType) {
            $sql .= " AND sender_type = :sender_type";
            $params[':sender_type'] = $senderType;
        }

        $stmt = $db->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Get unread count for report
     */
    public static function getUnreadCount(int $reportId, ?string $senderType = null): int
    {
        $db = Database::getConnection();

        $sql = "SELECT COUNT(*) as count FROM messages WHERE report_id = :report_id AND is_read = false";
        $params = [':report_id' => $reportId];

        if ($senderType) {
            $sql .= " AND sender_type = :sender_type";
            $params[':sender_type'] = $senderType;
        }

        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        $result = $stmt->fetch();
        return (int)$result['count'];
    }

    /**
     * Get latest message for report
     */
    public static function getLatest(int $reportId): ?array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM messages WHERE report_id = :report_id ORDER BY created_at DESC LIMIT 1";

        $stmt = $db->prepare($sql);
        $stmt->execute([':report_id' => $reportId]);

        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Delete message
     */
    public static function delete(int $id): bool
    {
        $db = Database::getConnection();

        $sql = "DELETE FROM messages WHERE id = :id";

        $stmt = $db->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Count messages for report
     */
    public static function count(int $reportId): int
    {
        $db = Database::getConnection();

        $sql = "SELECT COUNT(*) as count FROM messages WHERE report_id = :report_id";

        $stmt = $db->prepare($sql);
        $stmt->execute([':report_id' => $reportId]);

        $result = $stmt->fetch();
        return (int)$result['count'];
    }

    /**
     * Get message thread (conversation view)
     */
    public static function getThread(int $reportId): array
    {
        $db = Database::getConnection();

        $sql = "SELECT
                    m.*,
                    CASE
                        WHEN m.sender_type = 'reporter' THEN 'Anonymous Reporter'
                        ELSE CONCAT('User ID: ', m.sender_id)
                    END as sender_name
                FROM messages m
                WHERE m.report_id = :report_id
                ORDER BY m.created_at ASC";

        $stmt = $db->prepare($sql);
        $stmt->execute([':report_id' => $reportId]);

        return $stmt->fetchAll();
    }

    /**
     * Check if user has access to message
     */
    public static function hasAccess(int $messageId, int $reportId): bool
    {
        $db = Database::getConnection();

        $sql = "SELECT COUNT(*) as count FROM messages WHERE id = :id AND report_id = :report_id";

        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $messageId, ':report_id' => $reportId]);

        $result = $stmt->fetch();
        return (int)$result['count'] > 0;
    }

    /**
     * Add attachment to message
     */
    public static function addAttachment(int $messageId, int $fileId): bool
    {
        $db = Database::getConnection();

        $sql = "INSERT INTO message_attachments (message_id, file_id) VALUES (:message_id, :file_id)";

        $stmt = $db->prepare($sql);
        return $stmt->execute([':message_id' => $messageId, ':file_id' => $fileId]);
    }

    /**
     * Get attachments for a message
     */
    public static function getAttachments(int $messageId): array
    {
        $db = Database::getConnection();

        $sql = "SELECT file_id FROM message_attachments WHERE message_id = :message_id ORDER BY created_at ASC";

        $stmt = $db->prepare($sql);
        $stmt->execute([':message_id' => $messageId]);

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Get messages with attachments for a report
     */
    public static function getByReportIdWithAttachments(int $reportId): array
    {
        $messages = self::getByReportId($reportId);

        // Get attachments for each message
        foreach ($messages as &$message) {
            $message['attachment_file_ids'] = self::getAttachments($message['id']);
            // Update has_attachment flag based on actual attachments
            $message['has_attachment'] = !empty($message['attachment_file_ids']);
        }

        return $messages;
    }
}
