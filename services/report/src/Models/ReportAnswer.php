<?php

namespace App\Models;

use App\Database\Database;
use PDO;

class ReportAnswer
{
    /**
     * Create report answer
     */
    public static function create(array $data): ?int
    {
        $db = Database::getConnection();

        $sql = "INSERT INTO report_answers
                (report_id, question_id, question_key, answer, created_at, updated_at)
                VALUES
                (:report_id, :question_id, :question_key, :answer, NOW(), NOW())
                RETURNING id";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':report_id' => $data['report_id'],
            ':question_id' => $data['question_id'] ?? null,
            ':question_key' => $data['question_key'],
            ':answer' => is_array($data['answer']) ? json_encode($data['answer']) : $data['answer'],
        ]);

        $result = $stmt->fetch();
        return $result ? (int)$result['id'] : null;
    }

    /**
     * Bulk create answers for a report
     */
    public static function bulkCreate(int $reportId, array $answers): bool
    {
        $db = Database::getConnection();

        try {
            Database::beginTransaction();

            $sql = "INSERT INTO report_answers
                    (report_id, question_id, question_key, answer, created_at, updated_at)
                    VALUES
                    (:report_id, :question_id, :question_key, :answer, NOW(), NOW())";

            $stmt = $db->prepare($sql);

            foreach ($answers as $answer) {
                $stmt->execute([
                    ':report_id' => $reportId,
                    ':question_id' => $answer['question_id'] ?? null,
                    ':question_key' => $answer['question_key'],
                    ':answer' => is_array($answer['answer']) ? json_encode($answer['answer']) : $answer['answer'],
                ]);
            }

            Database::commit();
            return true;
        } catch (\Exception $e) {
            Database::rollback();
            error_log("Failed to bulk create answers: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get all answers for a report
     */
    public static function getByReportId(int $reportId): array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM report_answers WHERE report_id = :report_id ORDER BY id ASC";

        $stmt = $db->prepare($sql);
        $stmt->execute([':report_id' => $reportId]);

        $results = $stmt->fetchAll();

        // Decode JSON answers
        foreach ($results as &$result) {
            if (self::isJson($result['answer'])) {
                $result['answer'] = json_decode($result['answer'], true);
            }
        }

        return $results;
    }

    /**
     * Find answer by ID
     */
    public static function findById(int $id): ?array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM report_answers WHERE id = :id";

        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $id]);

        $result = $stmt->fetch();

        if ($result && self::isJson($result['answer'])) {
            $result['answer'] = json_decode($result['answer'], true);
        }

        return $result ?: null;
    }

    /**
     * Update answer
     */
    public static function update(int $id, string $answer): bool
    {
        $db = Database::getConnection();

        $sql = "UPDATE report_answers SET answer = :answer, updated_at = NOW() WHERE id = :id";

        $stmt = $db->prepare($sql);
        return $stmt->execute([
            ':id' => $id,
            ':answer' => is_array($answer) ? json_encode($answer) : $answer,
        ]);
    }

    /**
     * Delete answer
     */
    public static function delete(int $id): bool
    {
        $db = Database::getConnection();

        $sql = "DELETE FROM report_answers WHERE id = :id";

        $stmt = $db->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Delete all answers for a report
     */
    public static function deleteByReportId(int $reportId): bool
    {
        $db = Database::getConnection();

        $sql = "DELETE FROM report_answers WHERE report_id = :report_id";

        $stmt = $db->prepare($sql);
        return $stmt->execute([':report_id' => $reportId]);
    }

    /**
     * Check if string is JSON
     */
    private static function isJson(string $string): bool
    {
        json_decode($string);
        return json_last_error() === JSON_ERROR_NONE;
    }
}
