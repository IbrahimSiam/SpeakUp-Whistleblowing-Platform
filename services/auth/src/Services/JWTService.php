<?php

namespace App\Services;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Exception;

class JWTService
{
    private string $secret;
    private string $algorithm;
    private int $expiration;

    public function __construct()
    {
        $this->secret = getenv('JWT_SECRET') ?: 'your-secret-key-change-this';
        $this->algorithm = getenv('JWT_ALGORITHM') ?: 'HS256';
        $this->expiration = (int)(getenv('JWT_EXPIRATION') ?: 3600);
    }

    /**
     * Generate JWT token
     */
    public function generateToken(array $payload): string
    {
        $issuedAt = time();
        $expire = $issuedAt + $this->expiration;

        $token = [
            'iat' => $issuedAt,
            'exp' => $expire,
            'data' => $payload
        ];

        return JWT::encode($token, $this->secret, $this->algorithm);
    }

    /**
     * Generate refresh token
     */
    public function generateRefreshToken(array $payload): string
    {
        $issuedAt = time();
        $expire = $issuedAt + (30 * 24 * 60 * 60); // 30 days

        $token = [
            'iat' => $issuedAt,
            'exp' => $expire,
            'data' => $payload,
            'type' => 'refresh'
        ];

        return JWT::encode($token, $this->secret, $this->algorithm);
    }

    /**
     * Decode and validate JWT token
     */
    public function validateToken(string $token): ?array
    {
        try {
            $decoded = JWT::decode($token, new Key($this->secret, $this->algorithm));
            return (array) $decoded->data;
        } catch (Exception $e) {
            error_log("JWT validation failed: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Get token expiration time
     */
    public function getTokenExpiration(): int
    {
        return time() + $this->expiration;
    }
}
