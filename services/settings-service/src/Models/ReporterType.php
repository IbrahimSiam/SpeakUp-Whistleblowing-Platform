<?php

namespace App\Models;

use App\Database\Database;
use PDO;

class ReporterType
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Get all reporter types
     */
    public function getAll(bool $includeInactive = false): array
    {
        $sql = "SELECT * FROM reporter_types";

        if (!$includeInactive) {
            $sql .= " WHERE is_active = true";
        }

        $sql .= " ORDER BY display_order ASC, name ASC";

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Get reporter type by ID
     */
    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM reporter_types WHERE id = ?");
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Get reporter type by code
     */
    public function getByCode(string $code): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM reporter_types WHERE code = ?");
        $stmt->execute([$code]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Create new reporter type
     */
    public function create(array $data): array
    {
        $sql = "INSERT INTO reporter_types (code, name, is_active, display_order)
                VALUES (?, ?, ?, ?) RETURNING *";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $data['code'],
            $data['name'],
            $data['is_active'] ?? true,
            $data['display_order'] ?? 0
        ]);

        return $stmt->fetch();
    }

    /**
     * Update reporter type
     */
    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE reporter_types
                SET code = ?, name = ?, is_active = ?, display_order = ?, updated_at = CURRENT_TIMESTAMP
                WHERE id = ?";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $data['code'],
            $data['name'],
            $data['is_active'],
            $data['display_order'],
            $id
        ]);
    }

    /**
     * Soft delete reporter type (deactivate)
     */
    public function deactivate(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE reporter_types SET is_active = false, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        return $stmt->execute([$id]);
    }

    /**
     * Activate reporter type
     */
    public function activate(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE reporter_types SET is_active = true, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        return $stmt->execute([$id]);
    }

    /**
     * Delete reporter type permanently
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM reporter_types WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
