<?php

namespace App\Models;

use App\Database\Database;
use PDO;

class UserActivity
{
    /**
     * Log user activity
     */
    public static function log(array $data): ?int
    {
        $db = Database::getConnection();

        // Prepare details as JSONB - can include description and other metadata
        $details = [];
        if (isset($data['description'])) {
            $details['description'] = $data['description'];
        }
        if (isset($data['resource_type'])) {
            $details['resource_type'] = $data['resource_type'];
        }
        if (isset($data['resource_id'])) {
            $details['resource_id'] = $data['resource_id'];
        }

        $sql = "INSERT INTO user_activity_log (user_id, action, resource_type, resource_id, ip_address, user_agent, details, created_at)
                VALUES (:user_id, :action, :resource_type, :resource_id, :ip_address, :user_agent, :details, NOW())
                RETURNING id";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':user_id' => $data['user_id'],
            ':action' => $data['action'],
            ':resource_type' => $data['resource_type'] ?? null,
            ':resource_id' => $data['resource_id'] ?? null,
            ':ip_address' => $data['ip_address'] ?? null,
            ':user_agent' => $data['user_agent'] ?? null,
            ':details' => !empty($details) ? json_encode($details) : null,
        ]);

        $result = $stmt->fetch();
        return $result ? (int)$result['id'] : null;
    }

    /**
     * Get activity for user
     */
    public static function getByUserId(int $userId, int $limit = 50): array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM user_activity_log
                WHERE user_id = :user_id
                ORDER BY created_at DESC
                LIMIT :limit";

        $stmt = $db->prepare($sql);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Get recent activity
     */
    public static function getRecent(int $limit = 100): array
    {
        $db = Database::getConnection();

        $sql = "SELECT ual.*, u.email, u.first_name, u.last_name
                FROM user_activity_log ual
                LEFT JOIN users u ON ual.user_id = u.id
                ORDER BY ual.created_at DESC
                LIMIT :limit";

        $stmt = $db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Log login
     */
    public static function logLogin(int $userId, ?string $ipAddress = null, ?string $userAgent = null): ?int
    {
        return self::log([
            'user_id' => $userId,
            'action' => 'login',
            'description' => 'User logged in',
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
        ]);
    }

    /**
     * Log logout
     */
    public static function logLogout(int $userId, ?string $ipAddress = null): ?int
    {
        return self::log([
            'user_id' => $userId,
            'action' => 'logout',
            'description' => 'User logged out',
            'ip_address' => $ipAddress,
        ]);
    }

    /**
     * Log password change
     */
    public static function logPasswordChange(int $userId): ?int
    {
        return self::log([
            'user_id' => $userId,
            'action' => 'password_change',
            'description' => 'User changed password',
        ]);
    }
}
