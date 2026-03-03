<?php

namespace App\Services;

use App\Models\User;
use App\Models\ReportCredential;
use App\Models\Session;

class AuthService
{
    private User $userModel;
    private ReportCredential $reportCredentialModel;
    private Session $sessionModel;
    private JWTService $jwtService;

    public function __construct()
    {
        $this->userModel = new User();
        $this->reportCredentialModel = new ReportCredential();
        $this->sessionModel = new Session();
        $this->jwtService = new JWTService();
    }

    /**
     * Login compliance team member
     */
    public function loginUser(string $email, string $password, array $metadata = []): ?array
    {
        $user = $this->userModel->findByEmail($email);

        if (!$user) {
            return null;
        }

        // Check if account is locked
        if ($user['locked_until'] && strtotime($user['locked_until']) > time()) {
            throw new \Exception('Account is locked. Please try again later.');
        }

        // Check if account is active
        if (!$user['is_active']) {
            throw new \Exception('Account is deactivated.');
        }

        // Verify password
        if (!password_verify($password, $user['password_hash'])) {
            $this->userModel->incrementFailedAttempts($user['id']);

            // Lock account after 5 failed attempts
            if ($user['failed_login_attempts'] >= 4) {
                $this->userModel->lockAccount($user['id'], 30);
                throw new \Exception('Too many failed attempts. Account locked for 30 minutes.');
            }

            return null;
        }

        // Reset failed attempts on successful login
        $this->userModel->resetFailedAttempts($user['id']);
        $this->userModel->updateLastLogin($user['id']);

        // Get user permissions
        $permissions = $this->userModel->getUserPermissions($user['id']);

        // Generate tokens
        $userName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
        if (empty($userName)) {
            $userName = $user['email'];
        }

        $tokenPayload = [
            'user_id' => $user['id'],
            'email' => $user['email'],
            'user_name' => $userName,
            'role' => $user['role_name'],
            'permissions' => $permissions,
            'type' => 'compliance'
        ];

        $accessToken = $this->jwtService->generateToken($tokenPayload);
        $refreshToken = $this->jwtService->generateRefreshToken(['user_id' => $user['id']]);

        // Create session
        $this->sessionModel->create([
            'user_id' => $user['id'],
            'user_type' => 'compliance',
            'token' => $accessToken,
            'refresh_token' => $refreshToken,
            'ip_address' => $metadata['ip_address'] ?? null,
            'user_agent' => $metadata['user_agent'] ?? null,
            'expires_at' => date('Y-m-d H:i:s', $this->jwtService->getTokenExpiration())
        ]);

        return [
            'user' => [
                'id' => $user['id'],
                'email' => $user['email'],
                'first_name' => $user['first_name'],
                'last_name' => $user['last_name'],
                'role' => $user['role_name'],
                'permissions' => $permissions
            ],
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'expires_in' => $this->jwtService->getTokenExpiration()
        ];
    }

    /**
     * Login anonymous reporter
     */
    public function loginReporter(string $reportNumber, string $password, array $metadata = []): ?array
    {
        $credential = $this->reportCredentialModel->findByReportNumber($reportNumber);

        if (!$credential) {
            return null;
        }

        // Verify password
        if (!password_verify($password, $credential['password_hash'])) {
            return null;
        }

        // Update last login
        $this->reportCredentialModel->updateLastLogin($credential['id']);

        // Generate tokens
        $tokenPayload = [
            'report_credential_id' => $credential['id'],
            'report_number' => $credential['report_number'],
            'report_id' => $credential['report_id'],
            'type' => 'reporter'
        ];

        $accessToken = $this->jwtService->generateToken($tokenPayload);
        $refreshToken = $this->jwtService->generateRefreshToken(['report_credential_id' => $credential['id']]);

        // Create session
        $this->sessionModel->create([
            'report_credential_id' => $credential['id'],
            'user_type' => 'reporter',
            'token' => $accessToken,
            'refresh_token' => $refreshToken,
            'ip_address' => $metadata['ip_address'] ?? null,
            'user_agent' => $metadata['user_agent'] ?? null,
            'expires_at' => date('Y-m-d H:i:s', $this->jwtService->getTokenExpiration())
        ]);

        return [
            'reporter' => [
                'report_number' => $credential['report_number'],
                'report_id' => $credential['report_id']
            ],
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'expires_in' => $this->jwtService->getTokenExpiration()
        ];
    }

    /**
     * Create report credentials (when creating new report)
     */
    public function createReportCredentials(string $password): array
    {
        $reportNumber = $this->reportCredentialModel->generateUniqueReportNumber();
        $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

        $credential = $this->reportCredentialModel->create($reportNumber, $passwordHash);

        return [
            'report_number' => $credential['report_number'],
            'created_at' => $credential['created_at']
        ];
    }

    /**
     * Validate token
     */
    public function validateToken(string $token): ?array
    {
        // Validate JWT
        $payload = $this->jwtService->validateToken($token);

        if (!$payload) {
            return null;
        }

        // Check if session exists and is valid
        $session = $this->sessionModel->findByToken($token);

        if (!$session) {
            return null;
        }

        // Update last activity
        $this->sessionModel->updateLastActivity($token);

        return $payload;
    }

    /**
     * Logout
     */
    public function logout(string $token): bool
    {
        return $this->sessionModel->deleteByToken($token);
    }

    /**
     * Refresh token
     */
    public function refreshToken(string $refreshToken): ?array
    {
        $payload = $this->jwtService->validateToken($refreshToken);

        if (!$payload || !isset($payload['type']) || $payload['type'] !== 'refresh') {
            return null;
        }

        // Generate new access token
        if (isset($payload['user_id'])) {
            $user = $this->userModel->findById($payload['user_id']);
            if (!$user || !$user['is_active']) {
                return null;
            }

            $permissions = $this->userModel->getUserPermissions($user['id']);

            $tokenPayload = [
                'user_id' => $user['id'],
                'email' => $user['email'],
                'role' => $user['role_name'],
                'permissions' => $permissions,
                'type' => 'compliance'
            ];

            $newAccessToken = $this->jwtService->generateToken($tokenPayload);

            return [
                'access_token' => $newAccessToken,
                'expires_in' => $this->jwtService->getTokenExpiration()
            ];
        }

        if (isset($payload['report_credential_id'])) {
            $credential = $this->reportCredentialModel->findById($payload['report_credential_id']);
            if (!$credential) {
                return null;
            }

            $tokenPayload = [
                'report_credential_id' => $credential['id'],
                'report_number' => $credential['report_number'],
                'report_id' => $credential['report_id'],
                'type' => 'reporter'
            ];

            $newAccessToken = $this->jwtService->generateToken($tokenPayload);

            return [
                'access_token' => $newAccessToken,
                'expires_in' => $this->jwtService->getTokenExpiration()
            ];
        }

        return null;
    }

    /**
     * Update report credentials with report_id
     */
    public function updateCredentialsReportId(string $reportNumber, int $reportId): bool
    {
        return $this->reportCredentialModel->updateReportId($reportNumber, $reportId);
    }
}
