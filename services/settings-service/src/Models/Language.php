<?php

namespace App\Models;

use App\Database\Database;
use PDO;

class Language
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Get all languages
     */
    public function getAll(): array
    {
        $sql = "SELECT * FROM languages ORDER BY name";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Get active languages
     */
    public function getActive(): array
    {
        $sql = "SELECT * FROM languages WHERE is_active = true ORDER BY name";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Get language by ID
     */
    public function findById(int $id): ?array
    {
        $sql = "SELECT * FROM languages WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();

        return $result ?: null;
    }

    /**
     * Get language by code
     */
    public function findByCode(string $code): ?array
    {
        $sql = "SELECT * FROM languages WHERE code = :code";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['code' => $code]);
        $result = $stmt->fetch();

        return $result ?: null;
    }

    /**
     * Create language
     */
    public function create(array $data): array
    {
        $sql = "INSERT INTO languages (code, name, native_name, direction, is_active)
                VALUES (:code, :name, :native_name, :direction, :is_active)
                RETURNING *";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'code' => $data['code'],
            'name' => $data['name'],
            'native_name' => $data['native_name'],
            'direction' => $data['direction'] ?? 'ltr',
            'is_active' => $data['is_active'] ?? true
        ]);

        return $stmt->fetch();
    }

    /**
     * Update language
     */
    public function update(int $id, array $data): bool
    {
        $allowedFields = ['name', 'native_name', 'direction', 'is_active'];
        $updates = [];
        $params = ['id' => $id];

        foreach ($allowedFields as $field) {
            if (isset($data[$field])) {
                $updates[] = "{$field} = :{$field}";
                $params[$field] = $data[$field];
            }
        }

        if (empty($updates)) {
            return false;
        }

        $updates[] = "updated_at = CURRENT_TIMESTAMP";
        $sql = "UPDATE languages SET " . implode(', ', $updates) . " WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Toggle language active status
     */
    public function toggleActive(int $id): bool
    {
        $sql = "UPDATE languages
                SET is_active = NOT is_active,
                    updated_at = CURRENT_TIMESTAMP
                WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Delete language
     */
    public function delete(int $id): bool
    {
        $sql = "DELETE FROM languages WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Get RTL languages
     */
    public function getRTL(): array
    {
        $sql = "SELECT * FROM languages WHERE direction = 'rtl' AND is_active = true ORDER BY name";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Count active languages
     */
    public function countActive(): int
    {
        $sql = "SELECT COUNT(*) as count FROM languages WHERE is_active = true";
        $stmt = $this->db->query($sql);
        $result = $stmt->fetch();
        return (int) $result['count'];
    }
}
