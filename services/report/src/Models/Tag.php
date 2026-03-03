<?php

namespace App\Models;

use App\Database\Database;
use PDO;

class Tag
{
    /**
     * Get all tags
     */
    public static function getAll(): array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM tags ORDER BY name";
        $stmt = $db->query($sql);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get tags for a specific report
     */
    public static function getByReportId(int $reportId): array
    {
        $db = Database::getConnection();

        $sql = "SELECT t.* FROM tags t
                INNER JOIN report_tags rt ON t.id = rt.tag_id
                WHERE rt.report_id = :report_id
                ORDER BY t.name";

        $stmt = $db->prepare($sql);
        $stmt->execute(['report_id' => $reportId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Add a tag to a report
     */
    public static function addToReport(int $reportId, int $tagId): bool
    {
        $db = Database::getConnection();

        try {
            $sql = "INSERT INTO report_tags (report_id, tag_id)
                    VALUES (:report_id, :tag_id)
                    ON CONFLICT (report_id, tag_id) DO NOTHING";

            $stmt = $db->prepare($sql);
            return $stmt->execute([
                'report_id' => $reportId,
                'tag_id' => $tagId
            ]);
        } catch (\Exception $e) {
            error_log("Error adding tag to report: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Remove a tag from a report
     */
    public static function removeFromReport(int $reportId, int $tagId): bool
    {
        $db = Database::getConnection();

        try {
            $sql = "DELETE FROM report_tags
                    WHERE report_id = :report_id AND tag_id = :tag_id";

            $stmt = $db->prepare($sql);
            return $stmt->execute([
                'report_id' => $reportId,
                'tag_id' => $tagId
            ]);
        } catch (\Exception $e) {
            error_log("Error removing tag from report: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Create a new tag
     */
    public static function create(string $name, string $color = '#95a5a6'): ?array
    {
        $db = Database::getConnection();

        try {
            $sql = "INSERT INTO tags (name, color)
                    VALUES (:name, :color)
                    RETURNING *";

            $stmt = $db->prepare($sql);
            $stmt->execute([
                'name' => $name,
                'color' => $color
            ]);

            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (\Exception $e) {
            error_log("Error creating tag: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Update a tag
     */
    public static function update(int $id, string $name, string $color): bool
    {
        $db = Database::getConnection();

        try {
            $sql = "UPDATE tags
                    SET name = :name, color = :color
                    WHERE id = :id";

            $stmt = $db->prepare($sql);
            return $stmt->execute([
                'id' => $id,
                'name' => $name,
                'color' => $color
            ]);
        } catch (\Exception $e) {
            error_log("Error updating tag: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Delete a tag
     */
    public static function delete(int $id): bool
    {
        $db = Database::getConnection();

        try {
            $sql = "DELETE FROM tags WHERE id = :id";
            $stmt = $db->prepare($sql);
            return $stmt->execute(['id' => $id]);
        } catch (\Exception $e) {
            error_log("Error deleting tag: " . $e->getMessage());
            return false;
        }
    }
}