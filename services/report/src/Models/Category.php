<?php

namespace App\Models;

use App\Database\Database;
use PDO;

class Category
{
    /**
     * Get all categories
     */
    public static function getAll(): array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM categories WHERE is_active = true ORDER BY name ASC";

        $stmt = $db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Find category by ID
     */
    public static function findById(int $id): ?array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM categories WHERE id = :id";

        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $id]);

        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Find category by name
     */
    public static function findByName(string $name): ?array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM categories WHERE name = :name";

        $stmt = $db->prepare($sql);
        $stmt->execute([':name' => $name]);

        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Create category
     */
    public static function create(array $data): ?int
    {
        $db = Database::getConnection();

        $sql = "INSERT INTO categories (name, description, created_at, updated_at)
                VALUES (:name, :description, NOW(), NOW())
                RETURNING id";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':name' => $data['name'],
            ':description' => $data['description'] ?? null,
        ]);

        $result = $stmt->fetch();
        return $result ? (int)$result['id'] : null;
    }

    /**
     * Update category
     */
    public static function update(int $id, array $data): bool
    {
        $db = Database::getConnection();

        $fields = [];
        $params = [':id' => $id];

        if (isset($data['name'])) {
            $fields[] = "name = :name";
            $params[':name'] = $data['name'];
        }

        if (isset($data['description'])) {
            $fields[] = "description = :description";
            $params[':description'] = $data['description'];
        }

        if (isset($data['is_active'])) {
            $fields[] = "is_active = :is_active";
            $params[':is_active'] = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN);
        }

        if (empty($fields)) {
            return false;
        }

        $fields[] = "updated_at = NOW()";

        $sql = "UPDATE categories SET " . implode(', ', $fields) . " WHERE id = :id";

        $stmt = $db->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Delete category (soft delete)
     */
    public static function delete(int $id): bool
    {
        return self::update($id, ['is_active' => false]);
    }

    /**
     * Count reports by category
     */
    public static function getReportCounts(): array
    {
        $db = Database::getConnection();

        $sql = "SELECT c.id, c.name, COUNT(r.id) as report_count
                FROM categories c
                LEFT JOIN reports r ON c.id = r.category_id
                WHERE c.is_active = true
                GROUP BY c.id, c.name
                ORDER BY c.name ASC";

        $stmt = $db->query($sql);
        return $stmt->fetchAll();
    }
}
