<?php

namespace App\Models;

use App\Database\Database;
use PDO;

class Session
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Create new session
     */
    public function create(array $data): array
    {
        $sql = "INSERT INTO sessions (user_id, report_credential_id, user_type, token, refresh_token,
                                     ip_address, user_agent, expires_at)
                VALUES (:user_id, :report_credential_id, :user_type, :token, :refresh_token,
                        :ip_address, :user_agent, :expires_at)
                RETURNING id, token, expires_at, created_at";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'user_id' => $data['user_id'] ?? null,
            'report_credential_id' => $data['report_credential_id'] ?? null,
            'user_type' => $data['user_type'],
            'token' => $data['token'],
            'refresh_token' => $data['refresh_token'] ?? null,
            'ip_address' => $data['ip_address'] ?? null,
            'user_agent' => $data['user_agent'] ?? null,
            'expires_at' => $data['expires_at']
        ]);

        return $stmt->fetch();
    }

    /**
     * Find session by token
     */
    public function findByToken(string $token): ?array
    {
        $sql = "SELECT * FROM sessions WHERE token = :token AND expires_at > CURRENT_TIMESTAMP";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['token' => $token]);
        $session = $stmt->fetch();

        return $session ?: null;
    }

    /**
     * Update last activity
     */
    public function updateLastActivity(string $token): bool
    {
        $sql = "UPDATE sessions SET last_activity = CURRENT_TIMESTAMP WHERE token = :token";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['token' => $token]);
    }

    /**
     * Delete session (logout)
     */
    public function deleteByToken(string $token): bool
    {
        $sql = "DELETE FROM sessions WHERE token = :token";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['token' => $token]);
    }

    /**
     * Delete all user sessions
     */
    public function deleteUserSessions(int $userId): bool
    {
        $sql = "DELETE FROM sessions WHERE user_id = :user_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['user_id' => $userId]);
    }

    /**
     * Delete expired sessions
     */
    public function deleteExpiredSessions(): int
    {
        $sql = "DELETE FROM sessions WHERE expires_at <= CURRENT_TIMESTAMP";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->rowCount();
    }

    /**
     * Count active sessions for user
     */
    public function countActiveSessions(int $userId): int
    {
        $sql = "SELECT COUNT(*) as total FROM sessions
                WHERE user_id = :user_id AND expires_at > CURRENT_TIMESTAMP";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        return (int) $stmt->fetch()['total'];
    }
}
