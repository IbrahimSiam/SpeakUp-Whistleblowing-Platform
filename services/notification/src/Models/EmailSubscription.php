<?php

namespace App\Models;

use App\Database\Database;
use PDO;

class EmailSubscription
{
    /**
     * Create a new email subscription
     */
    public static function create(string $email, string $reportNumber, ?string $token = null): ?array
    {
        $db = Database::getConnection();

        // Generate verification token if not provided
        if ($token === null) {
            $token = bin2hex(random_bytes(32));
        }

        $sql = "INSERT INTO email_subscriptions (email, report_number, verification_token, is_verified, is_active, created_at)
                VALUES (:email, :report_number, :verification_token, :is_verified, :is_active, NOW())
                RETURNING id, email, report_number, verification_token, is_verified, is_active, created_at";

        $stmt = $db->prepare($sql);
        $stmt->bindValue(':email', $email, PDO::PARAM_STR);
        $stmt->bindValue(':report_number', $reportNumber, PDO::PARAM_STR);
        $stmt->bindValue(':verification_token', $token, PDO::PARAM_STR);
        $stmt->bindValue(':is_verified', false, PDO::PARAM_BOOL);
        $stmt->bindValue(':is_active', true, PDO::PARAM_BOOL);
        $stmt->execute();

        return $stmt->fetch();
    }

    /**
     * Find subscription by email and report number
     */
    public static function findByEmailAndReport(string $email, string $reportNumber): ?array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM email_subscriptions
                WHERE email = :email AND report_number = :report_number
                LIMIT 1";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':email' => $email,
            ':report_number' => $reportNumber
        ]);

        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Find subscription by token
     */
    public static function findByToken(string $token): ?array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM email_subscriptions
                WHERE verification_token = :token
                LIMIT 1";

        $stmt = $db->prepare($sql);
        $stmt->execute([':token' => $token]);

        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Find subscription by ID
     */
    public static function findById(int $id): ?array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM email_subscriptions WHERE id = :id LIMIT 1";

        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $id]);

        $result = $stmt->fetch();
        return $result ?: null;
    }

    /**
     * Verify email subscription
     */
    public static function verify(string $token): bool
    {
        $db = Database::getConnection();

        $sql = "UPDATE email_subscriptions
                SET is_verified = true, verified_at = NOW(), updated_at = NOW()
                WHERE verification_token = :token";

        $stmt = $db->prepare($sql);
        $stmt->execute([':token' => $token]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Unsubscribe (deactivate) subscription
     */
    public static function unsubscribe(string $token): bool
    {
        $db = Database::getConnection();

        $sql = "UPDATE email_subscriptions
                SET is_active = false, updated_at = NOW()
                WHERE verification_token = :token OR unsubscribe_token = :token";

        $stmt = $db->prepare($sql);
        $stmt->execute([':token' => $token]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Get all active subscriptions for a report
     */
    public static function getActiveByReport(string $reportNumber): array
    {
        $db = Database::getConnection();

        $sql = "SELECT * FROM email_subscriptions
                WHERE report_number = :report_number
                AND is_active = true
                AND is_verified = true
                ORDER BY created_at DESC";

        $stmt = $db->prepare($sql);
        $stmt->execute([':report_number' => $reportNumber]);

        return $stmt->fetchAll();
    }

    /**
     * Update last notified timestamp
     */
    public static function updateLastNotified(int $id): bool
    {
        $db = Database::getConnection();

        $sql = "UPDATE email_subscriptions
                SET last_notified_at = NOW(), updated_at = NOW()
                WHERE id = :id";

        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Delete subscription
     */
    public static function delete(int $id): bool
    {
        $db = Database::getConnection();

        $sql = "DELETE FROM email_subscriptions WHERE id = :id";

        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Count active subscriptions
     */
    public static function countActive(): int
    {
        $db = Database::getConnection();

        $sql = "SELECT COUNT(*) as count FROM email_subscriptions
                WHERE is_active = true AND is_verified = true";

        $stmt = $db->query($sql);
        $result = $stmt->fetch();

        return (int) $result['count'];
    }
}
