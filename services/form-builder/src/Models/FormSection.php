<?php

namespace App\Models;

use App\Database\Database;
use PDO;

class FormSection
{
    /**
     * Create a new form section
     */
    public static function create(array $data): ?int
    {
        $db = Database::getConnection();

        $sql = "INSERT INTO form_sections (form_id, name, description, order_index, created_at, updated_at)
                VALUES (:form_id, :name, :description, :order_index, NOW(), NOW())
                RETURNING id";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':form_id' => $data['form_id'],
            ':name' => $data['name'],
            ':description' => $data['description'] ?? null,
            ':order_index' => $data['order_index'] ?? 0,
        ]);

        $result = $stmt->fetch();
        return $result ? (int)$result['id'] : null;
    }

    /**
     * Find section by ID
     */
    public static function findById(int $id): ?array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM form_sections WHERE id = :id";

        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $id]);

        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Get all sections for a form
     */
    public static function getByFormId(int $formId): array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM form_sections WHERE form_id = :form_id ORDER BY order_index ASC";

        $stmt = $db->prepare($sql);
        $stmt->execute([':form_id' => $formId]);

        return $stmt->fetchAll();
    }

    /**
     * Update section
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

        if (isset($data['order_index'])) {
            $fields[] = "order_index = :order_index";
            $params[':order_index'] = (int)$data['order_index'];
        }

        if (empty($fields)) {
            return false;
        }

        $fields[] = "updated_at = NOW()";

        $sql = "UPDATE form_sections SET " . implode(', ', $fields) . " WHERE id = :id";

        $stmt = $db->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Delete section
     */
    public static function delete(int $id): bool
    {
        $db = Database::getConnection();

        $sql = "DELETE FROM form_sections WHERE id = :id";

        $stmt = $db->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Reorder sections
     */
    public static function reorder(array $sectionOrders): bool
    {
        $db = Database::getConnection();

        try {
            Database::beginTransaction();

            $sql = "UPDATE form_sections SET order_index = :order_index, updated_at = NOW() WHERE id = :id";
            $stmt = $db->prepare($sql);

            foreach ($sectionOrders as $order) {
                $stmt->execute([
                    ':id' => $order['id'],
                    ':order_index' => $order['order_index'],
                ]);
            }

            Database::commit();
            return true;
        } catch (\Exception $e) {
            Database::rollback();
            error_log("Failed to reorder sections: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get next order index for a form
     */
    public static function getNextOrderIndex(int $formId): int
    {
        $db = Database::getConnection();

        $sql = "SELECT COALESCE(MAX(order_index), 0) + 1 as next_order FROM form_sections WHERE form_id = :form_id";

        $stmt = $db->prepare($sql);
        $stmt->execute([':form_id' => $formId]);

        $result = $stmt->fetch();
        return (int)$result['next_order'];
    }
}
