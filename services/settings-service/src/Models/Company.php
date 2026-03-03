<?php

namespace App\Models;

use App\Database\Database;
use PDO;

class Company
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Get all companies
     */
    public function getAll(bool $includeInactive = false): array
    {
        $sql = "SELECT * FROM companies";

        if (!$includeInactive) {
            $sql .= " WHERE is_active = true";
        }

        $sql .= " ORDER BY display_order ASC, name ASC";

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Get company by ID
     */
    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM companies WHERE id = ?");
        $stmt->execute([$id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Get company by code
     */
    public function getByCode(string $code): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM companies WHERE code = ?");
        $stmt->execute([$code]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Shift display orders up to make room for a new order
     */
    private function shiftOrdersUp(int $fromOrder, ?int $excludeId = null): void
    {
        $sql = "UPDATE companies SET display_order = display_order + 1, updated_at = CURRENT_TIMESTAMP
                WHERE display_order >= ?";
        $params = [$fromOrder];

        if ($excludeId !== null) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
    }

    /**
     * Shift display orders down to close gaps after deactivation
     */
    private function shiftOrdersDown(int $fromOrder): void
    {
        $sql = "UPDATE companies SET display_order = display_order - 1, updated_at = CURRENT_TIMESTAMP
                WHERE display_order > ? AND is_active = true";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$fromOrder]);
    }

    /**
     * Re-align all display orders to remove gaps (1, 2, 3, ...)
     */
    private function realignDisplayOrders(): void
    {
        // Get all active companies ordered by current display_order
        $sql = "SELECT id FROM companies WHERE is_active = true ORDER BY display_order ASC, name ASC";
        $stmt = $this->db->query($sql);
        $companies = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // Update each company with sequential order starting from 1
        $order = 1;
        $updateStmt = $this->db->prepare("UPDATE companies SET display_order = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        foreach ($companies as $companyId) {
            $updateStmt->execute([$order, $companyId]);
            $order++;
        }
    }

    /**
     * Check if display order exists
     */
    private function orderExists(int $order, ?int $excludeId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM companies WHERE display_order = ?";
        $params = [$order];

        if ($excludeId !== null) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Create new company
     */
    public function create(array $data): array
    {
        $displayOrder = $data['display_order'] ?? 0;

        // If the display order already exists, shift others up
        if ($displayOrder > 0 && $this->orderExists($displayOrder)) {
            $this->shiftOrdersUp($displayOrder);
        }

        $sql = "INSERT INTO companies (code, name, is_active, display_order)
                VALUES (?, ?, ?, ?) RETURNING *";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $data['code'],
            $data['name'],
            $data['is_active'] ?? true,
            $displayOrder
        ]);

        return $stmt->fetch();
    }

    /**
     * Update company
     */
    public function update(int $id, array $data): bool
    {
        $displayOrder = $data['display_order'] ?? 0;

        // If the display order already exists (for another company), shift others up
        if ($displayOrder > 0 && $this->orderExists($displayOrder, $id)) {
            $this->shiftOrdersUp($displayOrder, $id);
        }

        $sql = "UPDATE companies
                SET code = ?, name = ?, is_active = ?, display_order = ?, updated_at = CURRENT_TIMESTAMP
                WHERE id = ?";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $data['code'],
            $data['name'],
            $data['is_active'],
            $displayOrder,
            $id
        ]);
    }

    /**
     * Soft delete company (deactivate)
     */
    public function deactivate(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE companies SET is_active = false, display_order = 0, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $result = $stmt->execute([$id]);

        // Re-align display orders to remove gaps
        if ($result) {
            $this->realignDisplayOrders();
        }

        return $result;
    }

    /**
     * Activate company
     */
    public function activate(int $id): bool
    {
        $stmt = $this->db->prepare("UPDATE companies SET is_active = true, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        return $stmt->execute([$id]);
    }

    /**
     * Delete company permanently
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM companies WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
