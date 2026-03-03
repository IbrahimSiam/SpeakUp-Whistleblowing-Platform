<?php

namespace App\Models;

use App\Database\Database;
use PDO;

class InternalNote
{
    /**
     * Create internal note
     */
    public static function create(array $data): ?int
    {
        $db = Database::getConnection();

        // Set defaults for user_id and user_name if not provided
        $userId = $data['user_id'] ?? 1;  // Default to admin user
        $userName = $data['user_name'] ?? 'Admin';

        $sql = "INSERT INTO internal_notes (report_id, user_id, user_name, note, created_at, updated_at)
                VALUES (:report_id, :user_id, :user_name, :note, NOW(), NOW())
                RETURNING id";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':report_id' => $data['report_id'],
            ':user_id' => $userId,
            ':user_name' => $userName,
            ':note' => $data['note'],
        ]);

        $result = $stmt->fetch();
        return $result ? (int)$result['id'] : null;
    }

    /**
     * Get notes for a report
     */
    public static function getByReportId(int $reportId): array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM internal_notes WHERE report_id = :report_id ORDER BY created_at DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute([':report_id' => $reportId]);

        return $stmt->fetchAll();
    }

    /**
     * Find note by ID
     */
    public static function findById(int $id): ?array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM internal_notes WHERE id = :id";

        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $id]);

        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Update note
     */
    public static function update(int $id, string $note): bool
    {
        $db = Database::getConnection();

        $sql = "UPDATE internal_notes SET note = :note, updated_at = NOW() WHERE id = :id";

        $stmt = $db->prepare($sql);
        return $stmt->execute([':id' => $id, ':note' => $note]);
    }

    /**
     * Delete note
     */
    public static function delete(int $id): bool
    {
        $db = Database::getConnection();

        $sql = "DELETE FROM internal_notes WHERE id = :id";

        $stmt = $db->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }
}
