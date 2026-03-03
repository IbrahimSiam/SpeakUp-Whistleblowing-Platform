<?php

namespace App\Models;

use App\Database\Database;
use PDO;

class QuestionOption
{
    /**
     * Create a new question option
     */
    public static function create(array $data): ?int
    {
        $db = Database::getConnection();

        $sql = "INSERT INTO form_question_options
                (question_id, option_value, option_label, order_index, created_at)
                VALUES
                (:question_id, :option_value, :option_label, :order_index, NOW())
                RETURNING id";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':question_id' => $data['question_id'],
            ':option_value' => $data['option_value'],
            ':option_label' => $data['option_label'],
            ':order_index' => $data['order_index'] ?? 0,
        ]);

        $result = $stmt->fetch();
        return $result ? (int)$result['id'] : null;
    }

    /**
     * Find option by ID
     */
    public static function findById(int $id): ?array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM form_question_options WHERE id = :id";

        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $id]);

        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Get all options for a question
     */
    public static function getByQuestionId(int $questionId): array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM form_question_options WHERE question_id = :question_id ORDER BY order_index ASC";

        $stmt = $db->prepare($sql);
        $stmt->execute([':question_id' => $questionId]);

        return $stmt->fetchAll();
    }

    /**
     * Update option
     */
    public static function update(int $id, array $data): bool
    {
        $db = Database::getConnection();

        $fields = [];
        $params = [':id' => $id];

        if (isset($data['option_value'])) {
            $fields[] = "option_value = :option_value";
            $params[':option_value'] = $data['option_value'];
        }

        if (isset($data['option_label'])) {
            $fields[] = "option_label = :option_label";
            $params[':option_label'] = $data['option_label'];
        }

        if (isset($data['order_index'])) {
            $fields[] = "order_index = :order_index";
            $params[':order_index'] = (int)$data['order_index'];
        }

        if (empty($fields)) {
            return false;
        }

        $sql = "UPDATE form_question_options SET " . implode(', ', $fields) . " WHERE id = :id";

        $stmt = $db->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Delete option
     */
    public static function delete(int $id): bool
    {
        $db = Database::getConnection();

        $sql = "DELETE FROM form_question_options WHERE id = :id";

        $stmt = $db->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Delete all options for a question
     */
    public static function deleteByQuestionId(int $questionId): bool
    {
        $db = Database::getConnection();

        $sql = "DELETE FROM form_question_options WHERE question_id = :question_id";

        $stmt = $db->prepare($sql);
        return $stmt->execute([':question_id' => $questionId]);
    }

    /**
     * Bulk create options
     */
    public static function bulkCreate(int $questionId, array $options): bool
    {
        $db = Database::getConnection();

        try {
            Database::beginTransaction();

            // Delete existing options
            self::deleteByQuestionId($questionId);

            // Insert new options
            $sql = "INSERT INTO form_question_options
                    (question_id, option_value, option_label, order_index, created_at)
                    VALUES
                    (:question_id, :option_value, :option_label, :order_index, NOW())";

            $stmt = $db->prepare($sql);

            foreach ($options as $index => $option) {
                $stmt->execute([
                    ':question_id' => $questionId,
                    ':option_value' => $option['option_value'],
                    ':option_label' => $option['option_label'],
                    ':order_index' => $option['order_index'] ?? $index,
                ]);
            }

            Database::commit();
            return true;
        } catch (\Exception $e) {
            Database::rollback();
            error_log("Failed to bulk create options: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get next order index for a question
     */
    public static function getNextOrderIndex(int $questionId): int
    {
        $db = Database::getConnection();

        $sql = "SELECT COALESCE(MAX(order_index), 0) + 1 as next_order
                FROM form_question_options
                WHERE question_id = :question_id";

        $stmt = $db->prepare($sql);
        $stmt->execute([':question_id' => $questionId]);

        $result = $stmt->fetch();
        return (int)$result['next_order'];
    }
}
