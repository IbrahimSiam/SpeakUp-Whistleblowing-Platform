<?php

namespace App\Models;

use App\Database\Database;
use PDO;

class ReportCredential
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Create new report credentials (anonymous reporter)
     */
    public function create(string $reportNumber, string $passwordHash, ?int $reportId = null): array
    {
        $sql = "INSERT INTO report_credentials (report_number, password_hash, report_id)
                VALUES (:report_number, :password_hash, :report_id)
                RETURNING id, report_number, created_at";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'report_number' => $reportNumber,
            'password_hash' => $passwordHash,
            'report_id' => $reportId
        ]);

        return $stmt->fetch();
    }

    /**
     * Find credentials by report number
     */
    public function findByReportNumber(string $reportNumber): ?array
    {
        $sql = "SELECT * FROM report_credentials WHERE report_number = :report_number";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['report_number' => $reportNumber]);
        $credential = $stmt->fetch();

        return $credential ?: null;
    }

    /**
     * Find credentials by ID
     */
    public function findById(int $id): ?array
    {
        $sql = "SELECT * FROM report_credentials WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $credential = $stmt->fetch();

        return $credential ?: null;
    }

    /**
     * Update last login time
     */
    public function updateLastLogin(int $id): bool
    {
        $sql = "UPDATE report_credentials SET last_login = CURRENT_TIMESTAMP WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }

    /**
     * Update report ID
     */
    public function updateReportId(string $reportNumber, int $reportId): bool
    {
        $sql = "UPDATE report_credentials SET report_id = :report_id WHERE report_number = :report_number";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'report_id' => $reportId,
            'report_number' => $reportNumber
        ]);
    }

    /**
     * Check if report number exists
     */
    public function reportNumberExists(string $reportNumber): bool
    {
        $sql = "SELECT COUNT(*) as count FROM report_credentials WHERE report_number = :report_number";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['report_number' => $reportNumber]);
        $result = $stmt->fetch();

        return $result['count'] > 0;
    }

    /**
     * Generate unique report number
     */
    public function generateUniqueReportNumber(int $length = 8): string
    {
        do {
            $reportNumber = '';
            for ($i = 0; $i < $length; $i++) {
                $reportNumber .= random_int(0, 9);
            }
        } while ($this->reportNumberExists($reportNumber));

        return $reportNumber;
    }
}
