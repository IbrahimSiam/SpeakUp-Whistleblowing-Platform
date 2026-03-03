<?php

namespace App\Models;

use App\Database\Database;
use PDO;

class FormQuestion
{
    /**
     * Create a new form question
     */
    public static function create(array $data): ?int
    {
        $db = Database::getConnection();

        $sql = "INSERT INTO form_questions
                (form_id, section_id, question_key, question_type, label, placeholder, help_text,
                 is_required, order_index, validation_rules, conditional_logic, created_at, updated_at)
                VALUES
                (:form_id, :section_id, :question_key, :question_type, :label, :placeholder, :help_text,
                 :is_required, :order_index, :validation_rules, :conditional_logic, NOW(), NOW())
                RETURNING id";

        // Convert boolean properly for PostgreSQL
        $isRequired = false;
        if (isset($data['is_required'])) {
            if (is_bool($data['is_required'])) {
                $isRequired = $data['is_required'];
            } else if (is_string($data['is_required'])) {
                $isRequired = in_array(strtolower($data['is_required']), ['true', '1', 'yes', 'on'], true);
            } else {
                $isRequired = (bool)$data['is_required'];
            }
        }

        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':form_id' => $data['form_id'],
            ':section_id' => $data['section_id'] ?? null,
            ':question_key' => $data['question_key'],
            ':question_type' => $data['question_type'],
            ':label' => $data['label'],
            ':placeholder' => $data['placeholder'] ?? null,
            ':help_text' => $data['help_text'] ?? null,
            ':is_required' => $isRequired ? 'true' : 'false',
            ':order_index' => $data['order_index'] ?? 0,
            ':validation_rules' => isset($data['validation_rules']) ? json_encode($data['validation_rules']) : null,
            ':conditional_logic' => isset($data['conditional_logic']) ? json_encode($data['conditional_logic']) : null,
        ]);

        $result = $stmt->fetch();
        return $result ? (int)$result['id'] : null;
    }

    /**
     * Find question by ID
     */
    public static function findById(int $id): ?array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM form_questions WHERE id = :id";

        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $id]);

        $result = $stmt->fetch();

        if ($result) {
            // Decode JSON fields
            if ($result['validation_rules']) {
                $result['validation_rules'] = json_decode($result['validation_rules'], true);
            }
            if ($result['conditional_logic']) {
                $result['conditional_logic'] = json_decode($result['conditional_logic'], true);
            }
        }

        return $result ?: null;
    }

    /**
     * Get all questions for a form
     */
    public static function getByFormId(int $formId): array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM form_questions WHERE form_id = :form_id ORDER BY order_index ASC";

        $stmt = $db->prepare($sql);
        $stmt->execute([':form_id' => $formId]);

        $results = $stmt->fetchAll();

        // Decode JSON fields
        foreach ($results as &$result) {
            if ($result['validation_rules']) {
                $result['validation_rules'] = json_decode($result['validation_rules'], true);
            }
            if ($result['conditional_logic']) {
                $result['conditional_logic'] = json_decode($result['conditional_logic'], true);
            }
        }

        return $results;
    }

    /**
     * Get all questions for a section
     */
    public static function getBySectionId(int $sectionId): array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM form_questions WHERE section_id = :section_id ORDER BY order_index ASC";

        $stmt = $db->prepare($sql);
        $stmt->execute([':section_id' => $sectionId]);

        $results = $stmt->fetchAll();

        // Decode JSON fields
        foreach ($results as &$result) {
            if ($result['validation_rules']) {
                $result['validation_rules'] = json_decode($result['validation_rules'], true);
            }
            if ($result['conditional_logic']) {
                $result['conditional_logic'] = json_decode($result['conditional_logic'], true);
            }
        }

        return $results;
    }

    /**
     * Update question
     */
    public static function update(int $id, array $data): bool
    {
        $db = Database::getConnection();

        $fields = [];
        $params = [':id' => $id];

        if (isset($data['question_key'])) {
            $fields[] = "question_key = :question_key";
            $params[':question_key'] = $data['question_key'];
        }

        if (isset($data['question_type'])) {
            $fields[] = "question_type = :question_type";
            $params[':question_type'] = $data['question_type'];
        }

        if (isset($data['label'])) {
            $fields[] = "label = :label";
            $params[':label'] = $data['label'];
        }

        if (isset($data['placeholder'])) {
            $fields[] = "placeholder = :placeholder";
            $params[':placeholder'] = $data['placeholder'];
        }

        if (isset($data['help_text'])) {
            $fields[] = "help_text = :help_text";
            $params[':help_text'] = $data['help_text'];
        }

        if (isset($data['is_required'])) {
            $fields[] = "is_required = :is_required";
            // Convert boolean properly for PostgreSQL
            $isRequired = false;
            if (is_bool($data['is_required'])) {
                $isRequired = $data['is_required'];
            } else if (is_string($data['is_required'])) {
                $isRequired = in_array(strtolower($data['is_required']), ['true', '1', 'yes', 'on'], true);
            } else {
                $isRequired = (bool)$data['is_required'];
            }
            $params[':is_required'] = $isRequired ? 'true' : 'false';
        }

        if (isset($data['order_index'])) {
            $fields[] = "order_index = :order_index";
            $params[':order_index'] = (int)$data['order_index'];
        }

        if (isset($data['validation_rules'])) {
            $fields[] = "validation_rules = :validation_rules";
            $params[':validation_rules'] = json_encode($data['validation_rules']);
        }

        if (isset($data['conditional_logic'])) {
            $fields[] = "conditional_logic = :conditional_logic";
            $params[':conditional_logic'] = json_encode($data['conditional_logic']);
        }

        if (isset($data['section_id'])) {
            $fields[] = "section_id = :section_id";
            $params[':section_id'] = $data['section_id'];
        }

        if (empty($fields)) {
            return false;
        }

        $fields[] = "updated_at = NOW()";

        $sql = "UPDATE form_questions SET " . implode(', ', $fields) . " WHERE id = :id";

        $stmt = $db->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Delete question
     */
    public static function delete(int $id): bool
    {
        $db = Database::getConnection();

        $sql = "DELETE FROM form_questions WHERE id = :id";

        $stmt = $db->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Reorder questions
     */
    public static function reorder(array $questionOrders): bool
    {
        $db = Database::getConnection();

        try {
            Database::beginTransaction();

            $sql = "UPDATE form_questions SET order_index = :order_index, updated_at = NOW() WHERE id = :id";
            $stmt = $db->prepare($sql);

            foreach ($questionOrders as $order) {
                $stmt->execute([
                    ':id' => $order['id'],
                    ':order_index' => $order['order_index'],
                ]);
            }

            Database::commit();
            return true;
        } catch (\Exception $e) {
            Database::rollback();
            error_log("Failed to reorder questions: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get next order index for a form or section
     */
    public static function getNextOrderIndex(int $formId, ?int $sectionId = null): int
    {
        $db = Database::getConnection();

        if ($sectionId) {
            $sql = "SELECT COALESCE(MAX(order_index), 0) + 1 as next_order
                    FROM form_questions
                    WHERE form_id = :form_id AND section_id = :section_id";
            $params = [':form_id' => $formId, ':section_id' => $sectionId];
        } else {
            $sql = "SELECT COALESCE(MAX(order_index), 0) + 1 as next_order
                    FROM form_questions
                    WHERE form_id = :form_id AND section_id IS NULL";
            $params = [':form_id' => $formId];
        }

        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        $result = $stmt->fetch();
        return (int)$result['next_order'];
    }

    /**
     * Check if question key exists in form
     */
    public static function questionKeyExists(int $formId, string $questionKey, ?int $excludeId = null): bool
    {
        $db = Database::getConnection();

        $sql = "SELECT COUNT(*) as count FROM form_questions WHERE form_id = :form_id AND question_key = :question_key";
        $params = [':form_id' => $formId, ':question_key' => $questionKey];

        if ($excludeId) {
            $sql .= " AND id != :exclude_id";
            $params[':exclude_id'] = $excludeId;
        }

        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        $result = $stmt->fetch();
        return (int)$result['count'] > 0;
    }
}
