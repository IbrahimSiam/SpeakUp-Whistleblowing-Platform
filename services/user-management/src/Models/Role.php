<?php

namespace App\Models;

use App\Database\Database;
use PDO;

class Role
{
    /**
     * Get all roles
     */
    public static function getAll(): array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM roles ORDER BY name ASC";

        $stmt = $db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Find role by ID
     */
    public static function findById(int $id): ?array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM roles WHERE id = :id";

        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $id]);

        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Find role by name
     */
    public static function findByName(string $name): ?array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM roles WHERE name = :name";

        $stmt = $db->prepare($sql);
        $stmt->execute([':name' => $name]);

        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Get role with permissions
     */
    public static function getWithPermissions(int $roleId): ?array
    {
        $db = Database::getConnection();

        // Get role
        $role = self::findById($roleId);
        if (!$role) {
            return null;
        }

        // Get permissions
        $sql = "SELECT p.id, p.name, p.description
                FROM permissions p
                INNER JOIN role_permissions rp ON p.id = rp.permission_id
                WHERE rp.role_id = :role_id
                ORDER BY p.name ASC";

        $stmt = $db->prepare($sql);
        $stmt->execute([':role_id' => $roleId]);

        $role['permissions'] = $stmt->fetchAll();

        return $role;
    }

    /**
     * Get all roles with permissions
     */
    public static function getAllWithPermissions(): array
    {
        $roles = self::getAll();

        foreach ($roles as &$role) {
            $roleWithPerms = self::getWithPermissions($role['id']);
            $role['permissions'] = $roleWithPerms['permissions'] ?? [];
        }

        return $roles;
    }

    /**
     * Count users by role
     */
    public static function getUserCounts(): array
    {
        $db = Database::getConnection();

        $sql = "SELECT r.id, r.name, COUNT(u.id) as user_count
                FROM roles r
                LEFT JOIN users u ON r.id = u.role_id AND u.is_active = true
                GROUP BY r.id, r.name
                ORDER BY r.name ASC";

        $stmt = $db->query($sql);
        return $stmt->fetchAll();
    }
}
