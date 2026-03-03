<?php

namespace App\Models;

use App\Database\Database;
use PDO;

class File
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Create new file record
     */
    public function create(array $data): array
    {
        $sql = "INSERT INTO files (
            report_id,
            uploaded_by,
            file_name,
            stored_name,
            original_name,
            file_path,
            file_size,
            mime_type,
            file_type,
            is_evidence,
            question_id,
            question_key,
            description
        ) VALUES (
            :report_id,
            :uploaded_by,
            :file_name,
            :stored_name,
            :original_name,
            :file_path,
            :file_size,
            :mime_type,
            :file_type,
            :is_evidence,
            :question_id,
            :question_key,
            :description
        ) RETURNING *";

        $stmt = $this->db->prepare($sql);

        // Bind parameters with explicit types for PostgreSQL
        $stmt->bindValue(':report_id', $data['report_id'] ?? null, PDO::PARAM_INT);
        $stmt->bindValue(':uploaded_by', $data['uploaded_by'] ?? null, PDO::PARAM_INT);
        $stmt->bindValue(':file_name', $data['file_name'], PDO::PARAM_STR);
        $stmt->bindValue(':stored_name', $data['file_name'], PDO::PARAM_STR);
        $stmt->bindValue(':original_name', $data['original_name'], PDO::PARAM_STR);
        $stmt->bindValue(':file_path', $data['file_path'], PDO::PARAM_STR);
        $stmt->bindValue(':file_size', $data['file_size'], PDO::PARAM_INT);
        $stmt->bindValue(':mime_type', $data['mime_type'], PDO::PARAM_STR);
        $stmt->bindValue(':file_type', $data['file_type'] ?? 'document', PDO::PARAM_STR);
        $stmt->bindValue(':is_evidence', ($data['is_evidence'] ?? false) ? 1 : 0, PDO::PARAM_BOOL);
        $stmt->bindValue(':question_id', $data['question_id'] ?? null, PDO::PARAM_INT);
        $stmt->bindValue(':question_key', $data['question_key'] ?? null, PDO::PARAM_STR);
        $stmt->bindValue(':description', $data['description'] ?? null, PDO::PARAM_STR);

        $stmt->execute();

        return $stmt->fetch();
    }

    /**
     * Find file by ID
     */
    public function findById(int $id): ?array
    {
        $sql = "SELECT * FROM files WHERE id = :id AND deleted_at IS NULL";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();

        return $result ?: null;
    }

    /**
     * Get all files for a report
     */
    public function getByReportId(int $reportId): array
    {
        $sql = "SELECT * FROM files
                WHERE report_id = :report_id
                AND deleted_at IS NULL
                ORDER BY created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['report_id' => $reportId]);

        return $stmt->fetchAll();
    }

    /**
     * Get evidence files for a report
     */
    public function getEvidenceByReportId(int $reportId): array
    {
        $sql = "SELECT * FROM files
                WHERE report_id = :report_id
                AND is_evidence = true
                AND deleted_at IS NULL
                ORDER BY created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['report_id' => $reportId]);

        return $stmt->fetchAll();
    }

    /**
     * Get files uploaded by user
     */
    public function getByUploadedBy(int $userId, int $limit = 50, int $offset = 0): array
    {
        $sql = "SELECT * FROM files
                WHERE uploaded_by = :uploaded_by
                AND deleted_at IS NULL
                ORDER BY created_at DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue('uploaded_by', $userId, PDO::PARAM_INT);
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue('offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Update file metadata
     */
    public function update(int $id, array $data): bool
    {
        $allowedFields = ['file_type', 'is_evidence', 'description', 'report_id', 'question_id', 'question_key', 'blob_path', 'file_path', 'storage_type'];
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
        $sql = "UPDATE files SET " . implode(', ', $updates) . " WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Soft delete file
     */
    public function delete(int $id): bool
    {
        $sql = "UPDATE files
                SET deleted_at = CURRENT_TIMESTAMP
                WHERE id = :id AND deleted_at IS NULL";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Hard delete file (for cleanup)
     */
    public function hardDelete(int $id): bool
    {
        $sql = "DELETE FROM files WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Get total file size for a report
     */
    public function getTotalSizeByReportId(int $reportId): int
    {
        $sql = "SELECT COALESCE(SUM(file_size), 0) as total_size
                FROM files
                WHERE report_id = :report_id
                AND deleted_at IS NULL";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['report_id' => $reportId]);
        $result = $stmt->fetch();

        return (int) $result['total_size'];
    }

    /**
     * Count files by report
     */
    public function countByReportId(int $reportId): int
    {
        $sql = "SELECT COUNT(*) as count
                FROM files
                WHERE report_id = :report_id
                AND deleted_at IS NULL";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['report_id' => $reportId]);
        $result = $stmt->fetch();

        return (int) $result['count'];
    }

    /**
     * Get files by type
     */
    public function getByType(string $fileType, int $limit = 50, int $offset = 0): array
    {
        $sql = "SELECT * FROM files
                WHERE file_type = :file_type
                AND deleted_at IS NULL
                ORDER BY created_at DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue('file_type', $fileType, PDO::PARAM_STR);
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue('offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Get storage statistics
     */
    public function getStorageStats(): array
    {
        $sql = "SELECT
                    COUNT(*) as total_files,
                    COALESCE(SUM(file_size), 0) as total_size,
                    COUNT(DISTINCT report_id) as reports_with_files,
                    COUNT(CASE WHEN is_evidence = true THEN 1 END) as evidence_files
                FROM files
                WHERE deleted_at IS NULL";

        $stmt = $this->db->query($sql);
        return $stmt->fetch();
    }

    /**
     * Get files uploaded for specific form question
     */
    public function getByQuestionKey(int $reportId, string $questionKey): array
    {
        $sql = "SELECT * FROM files
                WHERE report_id = :report_id
                AND question_key = :question_key
                AND deleted_at IS NULL
                ORDER BY created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'report_id' => $reportId,
            'question_key' => $questionKey
        ]);

        return $stmt->fetchAll();
    }

    /**
     * Get all form upload files (exclude evidence files)
     */
    public function getFormUploadsByReportId(int $reportId): array
    {
        $sql = "SELECT * FROM files
                WHERE report_id = :report_id
                AND file_type = 'form_upload'
                AND deleted_at IS NULL
                ORDER BY created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['report_id' => $reportId]);

        return $stmt->fetchAll();
    }
}
