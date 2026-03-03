<?php

namespace App\Models;

use App\Database\Database;
use PDO;

class Timeline
{
    /**
     * Create timeline entry
     */
    public static function create(array $data): ?int
    {
        $db = Database::getConnection();

        $sql = "INSERT INTO report_timeline
                (report_id, event_type, description, user_id, user_name, old_value, new_value, metadata, created_at)
                VALUES
                (:report_id, :event_type, :description, :user_id, :user_name, :old_value, :new_value, :metadata, NOW())
                RETURNING id";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':report_id' => $data['report_id'],
            ':event_type' => $data['action'] ?? $data['event_type'] ?? 'unknown',
            ':description' => $data['description'] ?? null,
            ':user_id' => $data['user_id'] ?? null,
            ':user_name' => $data['user_name'] ?? null,
            ':old_value' => $data['old_value'] ?? null,
            ':new_value' => $data['new_value'] ?? null,
            ':metadata' => isset($data['metadata']) ? json_encode($data['metadata']) : null,
        ]);

        $result = $stmt->fetch();
        return $result ? (int)$result['id'] : null;
    }

    /**
     * Get timeline for a report
     */
    public static function getByReportId(int $reportId): array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM report_timeline WHERE report_id = :report_id ORDER BY created_at DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute([':report_id' => $reportId]);

        $results = $stmt->fetchAll();

        // Decode metadata JSON
        foreach ($results as &$result) {
            if ($result['metadata']) {
                $result['metadata'] = json_decode($result['metadata'], true);
            }
        }

        return $results;
    }

    /**
     * Log report creation
     */
    public static function logCreation(int $reportId, ?int $userId = null): ?int
    {
        return self::create([
            'report_id' => $reportId,
            'action' => 'report_created',
            'description' => 'Report was submitted',
            'user_id' => $userId,
        ]);
    }

    /**
     * Log status change
     */
    public static function logStatusChange(int $reportId, string $oldStatus, string $newStatus, int $userId, ?string $userName = null): ?int
    {
        return self::create([
            'report_id' => $reportId,
            'action' => 'status_changed',
            'description' => "Status changed from '$oldStatus' to '$newStatus'",
            'user_id' => $userId,
            'user_name' => $userName,
            'old_value' => $oldStatus,
            'new_value' => $newStatus,
            'metadata' => ['old_status' => $oldStatus, 'new_status' => $newStatus],
        ]);
    }

    /**
     * Log assignment
     */
    public static function logAssignment(int $reportId, int $assignedTo, int $assignedBy, ?string $assignedByName = null, ?string $assignedToName = null): ?int
    {
        return self::create([
            'report_id' => $reportId,
            'action' => 'report_assigned',
            'description' => "Report assigned" . ($assignedToName ? " to $assignedToName" : " to user ID: $assignedTo"),
            'user_id' => $assignedBy,
            'user_name' => $assignedByName,
            'new_value' => $assignedToName ?? "User ID: $assignedTo",
            'metadata' => ['assigned_to' => $assignedTo, 'assigned_to_name' => $assignedToName],
        ]);
    }

    /**
     * Log note addition
     */
    public static function logNote(int $reportId, int $userId, ?string $userName = null): ?int
    {
        return self::create([
            'report_id' => $reportId,
            'action' => 'note_added',
            'description' => 'Internal note was added',
            'user_id' => $userId,
            'user_name' => $userName,
        ]);
    }

    /**
     * Log priority change
     */
    public static function logPriorityChange(int $reportId, string $oldPriority, string $newPriority, int $userId, ?string $userName = null): ?int
    {
        return self::create([
            'report_id' => $reportId,
            'action' => 'priority_changed',
            'description' => "Priority changed from '$oldPriority' to '$newPriority'",
            'user_id' => $userId,
            'user_name' => $userName,
            'old_value' => $oldPriority,
            'new_value' => $newPriority,
            'metadata' => ['old_priority' => $oldPriority, 'new_priority' => $newPriority],
        ]);
    }
}
