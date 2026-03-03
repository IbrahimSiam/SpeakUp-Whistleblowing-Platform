<?php

namespace App\Models;

use App\Database\Database;
use PDO;

class Form
{
    /**
     * Create a new form
     */
    public static function create(array $data): ?int
    {
        $db = Database::getConnection();

        $sql = "INSERT INTO forms (name, description, language_code, created_by, created_at, updated_at)
                VALUES (:name, :description, :language_code, :created_by, NOW(), NOW())
                RETURNING id";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':name' => $data['name'],
            ':description' => $data['description'] ?? null,
            ':language_code' => $data['language_code'] ?? 'en',
            ':created_by' => $data['created_by'] ?? null,
        ]);

        $result = $stmt->fetch();
        return $result ? (int)$result['id'] : null;
    }

    /**
     * Find form by ID
     */
    public static function findById(int $id): ?array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM forms WHERE id = :id";

        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $id]);

        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Get all forms
     */
    public static function getAll(array $filters = []): array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM forms WHERE 1=1";
        $params = [];

        if (!empty($filters['status'])) {
            $sql .= " AND status = :status";
            $params[':status'] = $filters['status'];
        }

        if (!empty($filters['language_code'])) {
            $sql .= " AND language_code = :language_code";
            $params[':language_code'] = $filters['language_code'];
        }

        if (!empty($filters['is_active'])) {
            $sql .= " AND is_active = :is_active";
            $params[':is_active'] = filter_var($filters['is_active'], FILTER_VALIDATE_BOOLEAN);
        }

        $sql .= " ORDER BY created_at DESC";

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
            if (in_array($key, [':limit', ':offset'])) {
                $stmt->bindValue($key, $value, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($key, $value);
            }
        }

        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Update form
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

        if (isset($data['status'])) {
            $fields[] = "status = :status";
            $params[':status'] = $data['status'];
        }

        if (isset($data['is_active'])) {
            $fields[] = "is_active = :is_active";
            $params[':is_active'] = filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN);
        }

        if (empty($fields)) {
            return false;
        }

        $fields[] = "updated_at = NOW()";

        $sql = "UPDATE forms SET " . implode(', ', $fields) . " WHERE id = :id";

        $stmt = $db->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Delete form (soft delete by setting status to archived)
     */
    public static function delete(int $id): bool
    {
        $db = Database::getConnection();

        $sql = "UPDATE forms SET status = 'archived', updated_at = NOW() WHERE id = :id";

        $stmt = $db->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Publish form (set as active)
     * Only one form per language can be active at a time
     */
    public static function publish(int $id): bool
    {
        $db = Database::getConnection();

        try {
            Database::beginTransaction();

            // Get the language of the form being published
            $form = self::findById($id);
            if (!$form) {
                Database::rollback();
                return false;
            }

            // Set all other forms with the same language to inactive
            $sql1 = "UPDATE forms SET status = 'inactive'
                     WHERE status = 'active' AND language_code = :language_code";
            $stmt1 = $db->prepare($sql1);
            $stmt1->execute([':language_code' => $form['language_code']]);

            // Set this form as active
            $sql2 = "UPDATE forms SET status = 'active', published_at = NOW(), updated_at = NOW() WHERE id = :id";
            $stmt2 = $db->prepare($sql2);
            $stmt2->execute([':id' => $id]);

            Database::commit();
            return true;
        } catch (\Exception $e) {
            Database::rollback();
            error_log("Failed to activate form: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get active form for specific language
     *
     * @param string $languageCode ISO 639-1 language code (default: 'en')
     * @return array|null
     */
    public static function getActive(string $languageCode = 'en'): ?array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM forms
                WHERE status = 'active'
                AND language_code = :language_code
                LIMIT 1";

        $stmt = $db->prepare($sql);
        $stmt->execute([':language_code' => $languageCode]);
        $result = $stmt->fetch();

        return $result ?: null;
    }

    /**
     * Duplicate form
     */
    public static function duplicate(int $id, int $createdBy): ?int
    {
        $db = Database::getConnection();

        // Get original form
        $original = self::findById($id);
        if (!$original) {
            return null;
        }

        // Create new form
        $newFormData = [
            'name' => $original['name'] . ' (Copy)',
            'description' => $original['description'],
            'language_code' => $original['language_code'],
            'created_by' => $createdBy,
        ];

        return self::create($newFormData);
    }

    /**
     * Get form version history
     */
    public static function getVersions(int $formId): array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM form_versions WHERE form_id = :form_id ORDER BY version DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute([':form_id' => $formId]);

        return $stmt->fetchAll();
    }

    /**
     * Count total forms
     */
    public static function count(array $filters = []): int
    {
        $db = Database::getConnection();

        $sql = "SELECT COUNT(*) as total FROM forms WHERE 1=1";
        $params = [];

        if (!empty($filters['status'])) {
            $sql .= " AND status = :status";
            $params[':status'] = $filters['status'];
        }

        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        $result = $stmt->fetch();
        return (int)$result['total'];
    }
}
