<?php

namespace App\Models;

use App\Database\Database;
use PDO;

class Permission
{
    /**
     * Get all permissions
     */
    public static function getAll(): array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM permissions ORDER BY name ASC";

        $stmt = $db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Find permission by ID
     */
    public static function findById(int $id): ?array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM permissions WHERE id = :id";

        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $id]);

        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Check if user has permission
     */
    public static function userHasPermission(int $userId, string $permissionName): bool
    {
        $db = Database::getConnection();

        $sql = "SELECT COUNT(*) as count
                FROM permissions p
                INNER JOIN role_permissions rp ON p.id = rp.permission_id
                INNER JOIN users u ON u.role_id = rp.role_id
                WHERE u.id = :user_id AND p.name = :permission_name";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':user_id' => $userId,
            ':permission_name' => $permissionName,
        ]);

        $result = $stmt->fetch();
        return (int)$result['count'] > 0;
    }

    /**
     * Get permissions for role
     */
    public static function getByRoleId(int $roleId): array
    {
        $db = Database::getConnection();

        $sql = "SELECT p.*
                FROM permissions p
                INNER JOIN role_permissions rp ON p.id = rp.permission_id
                WHERE rp.role_id = :role_id
                ORDER BY p.name ASC";

        $stmt = $db->prepare($sql);
        $stmt->execute([':role_id' => $roleId]);

        return $stmt->fetchAll();
    }
}
