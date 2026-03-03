<?php

namespace App\Models;

use App\Database\Database;
use PDO;

class User
{
    /**
     * Create new user
     */
    public static function create(array $data): ?int
    {
        $db = Database::getConnection();

        $sql = "INSERT INTO users
                (email, password_hash, first_name, last_name, role_id, is_active, created_at, updated_at)
                VALUES
                (:email, :password_hash, :first_name, :last_name, :role_id, :is_active, NOW(), NOW())
                RETURNING id";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':email' => $data['email'],
            ':password_hash' => password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]),
            ':first_name' => $data['first_name'] ?? null,
            ':last_name' => $data['last_name'] ?? null,
            ':role_id' => $data['role_id'],
            ':is_active' => filter_var($data['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN),
        ]);

        $result = $stmt->fetch();
        return $result ? (int)$result['id'] : null;
    }

    /**
     * Find user by ID
     */
    public static function findById(int $id): ?array
    {
        $db = Database::getConnection();

        $sql = "SELECT u.*, r.name as role_name
                FROM users u
                LEFT JOIN roles r ON u.role_id = r.id
                WHERE u.id = :id";

        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $id]);

        $result = $stmt->fetch();

        if ($result) {
            unset($result['password_hash']); // Don't expose password hash
        }

        return $result ?: null;
    }

    /**
     * Find user by email
     */
    public static function findByEmail(string $email): ?array
    {
        $db = Database::getConnection();

        $sql = "SELECT u.*, r.name as role_name
                FROM users u
                LEFT JOIN roles r ON u.role_id = r.id
                WHERE u.email = :email";

        $stmt = $db->prepare($sql);
        $stmt->execute([':email' => $email]);

        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Get all users
     */
    public static function getAll(array $filters = []): array
    {
        $db = Database::getConnection();

        $sql = "SELECT u.id, u.email, u.first_name, u.last_name, u.role_id, u.is_active,
                       u.last_login, u.created_at, u.updated_at, r.name as role_name
                FROM users u
                LEFT JOIN roles r ON u.role_id = r.id
                WHERE 1=1";
        $params = [];

        if (isset($filters['is_active'])) {
            $sql .= " AND u.is_active = :is_active";
            $params[':is_active'] = filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN);
        }

        if (!empty($filters['role_id'])) {
            $sql .= " AND u.role_id = :role_id";
            $params[':role_id'] = (int)$filters['role_id'];
        }

        if (!empty($filters['search'])) {
            $sql .= " AND (u.email LIKE :search OR u.first_name LIKE :search OR u.last_name LIKE :search)";
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        $sql .= " ORDER BY u.created_at DESC";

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
            if (in_array($key, [':limit', ':offset', ':role_id'])) {
                $stmt->bindValue($key, $value, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($key, $value);
            }
        }

        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Update user
     */
    public static function update(int $id, array $data): bool
    {
        $db = Database::getConnection();

        $fields = [];
        $params = [':id' => $id];

        if (isset($data['email'])) {
            $fields[] = "email = :email";
            $params[':email'] = $data['email'];
        }

        if (isset($data['first_name'])) {
            $fields[] = "first_name = :first_name";
            $params[':first_name'] = $data['first_name'];
        }

        if (isset($data['last_name'])) {
            $fields[] = "last_name = :last_name";
            $params[':last_name'] = $data['last_name'];
        }

        if (isset($data['role_id'])) {
            $fields[] = "role_id = :role_id";
            $params[':role_id'] = (int)$data['role_id'];
        }

        if (isset($data['is_active'])) {
            $fields[] = "is_active = :is_active";
            $params[':is_active'] = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN) ? 'true' : 'false';
        }

        if (isset($data['password'])) {
            $fields[] = "password_hash = :password_hash";
            $params[':password_hash'] = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 12]);
        }

        if (empty($fields)) {
            return false;
        }

        $fields[] = "updated_at = NOW()";

        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = :id";

        $stmt = $db->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Delete user (soft delete by deactivating)
     */
    public static function delete(int $id): bool
    {
        return self::update($id, ['is_active' => false]);
    }

    /**
     * Activate user
     */
    public static function activate(int $id): bool
    {
        return self::update($id, ['is_active' => true]);
    }

    /**
     * Deactivate user
     */
    public static function deactivate(int $id): bool
    {
        return self::update($id, ['is_active' => false]);
    }

    /**
     * Update last login
     */
    public static function updateLastLogin(int $id): bool
    {
        $db = Database::getConnection();

        $sql = "UPDATE users SET last_login = NOW() WHERE id = :id";

        $stmt = $db->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Check if email exists
     */
    public static function emailExists(string $email, ?int $excludeId = null): bool
    {
        $db = Database::getConnection();

        $sql = "SELECT COUNT(*) as count FROM users WHERE email = :email";
        $params = [':email' => $email];

        if ($excludeId) {
            $sql .= " AND id != :exclude_id";
            $params[':exclude_id'] = $excludeId;
        }

        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        $result = $stmt->fetch();
        return (int)$result['count'] > 0;
    }

    /**
     * Count users
     */
    public static function count(array $filters = []): int
    {
        $db = Database::getConnection();

        $sql = "SELECT COUNT(*) as total FROM users WHERE 1=1";
        $params = [];

        if (isset($filters['is_active'])) {
            $sql .= " AND is_active = :is_active";
            $params[':is_active'] = filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN);
        }

        if (!empty($filters['role_id'])) {
            $sql .= " AND role_id = :role_id";
            $params[':role_id'] = (int)$filters['role_id'];
        }

        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        $result = $stmt->fetch();
        return (int)$result['total'];
    }

    /**
     * Get user permissions
     */
    public static function getUserPermissions(int $userId): array
    {
        $db = Database::getConnection();

        $sql = "SELECT p.id, p.name, p.description
                FROM permissions p
                INNER JOIN role_permissions rp ON p.id = rp.permission_id
                INNER JOIN users u ON u.role_id = rp.role_id
                WHERE u.id = :user_id";

        $stmt = $db->prepare($sql);
        $stmt->execute([':user_id' => $userId]);

        return $stmt->fetchAll();
    }

    /**
     * Get user statistics
     */
    public static function getStatistics(): array
    {
        $db = Database::getConnection();

        $sql = "SELECT
                    COUNT(*) as total,
                    COUNT(CASE WHEN is_active = true THEN 1 END) as active,
                    COUNT(CASE WHEN is_active = false THEN 1 END) as inactive,
                    COUNT(CASE WHEN created_at >= NOW() - INTERVAL '30 days' THEN 1 END) as new_last_30_days
                FROM users";

        $stmt = $db->query($sql);
        return $stmt->fetch();
    }
}
