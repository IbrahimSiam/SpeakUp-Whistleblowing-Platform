<?php

namespace App\Controllers;

use App\Services\AuthService;
use App\Models\User;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class AuthController
{
    private AuthService $authService;
    private User $userModel;

    public function __construct()
    {
        $this->authService = new AuthService();
        $this->userModel = new User();
    }

    /**
     * Login - Compliance team
     * POST /api/auth/login
     */
    public function login(Request $request, Response $response): Response
    {
        $data = json_decode($request->getBody()->getContents(), true);

        // Validate input
        if (!isset($data['email']) || !isset($data['password'])) {
            return $this->jsonResponse($response, [
                'success' => false,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'Email and password are required'
                ]
            ], 400);
        }

        try {
            // Get metadata
            $metadata = [
                'ip_address' => $this->getClientIp($request),
                'user_agent' => $request->getHeaderLine('User-Agent')
            ];

            $result = $this->authService->loginUser($data['email'], $data['password'], $metadata);

            if (!$result) {
                return $this->jsonResponse($response, [
                    'success' => false,
                    'error' => [
                        'code' => 'INVALID_CREDENTIALS',
                        'message' => 'Invalid email or password'
                    ]
                ], 401);
            }

            return $this->jsonResponse($response, [
                'success' => true,
                'data' => $result,
                'meta' => [
                    'timestamp' => date('c')
                ]
            ], 200);

        } catch (\Exception $e) {
            return $this->jsonResponse($response, [
                'success' => false,
                'error' => [
                    'code' => 'LOGIN_ERROR',
                    'message' => $e->getMessage()
                ]
            ], 400);
        }
    }

    /**
     * Login - Anonymous Reporter
     * POST /api/auth/reporter-login
     */
    public function reporterLogin(Request $request, Response $response): Response
    {
        $data = json_decode($request->getBody()->getContents(), true);

        // Validate input
        if (!isset($data['report_number']) || !isset($data['password'])) {
            return $this->jsonResponse($response, [
                'success' => false,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'Report number and password are required'
                ]
            ], 400);
        }

        try {
            // Get metadata
            $metadata = [
                'ip_address' => $this->getClientIp($request),
                'user_agent' => $request->getHeaderLine('User-Agent')
            ];

            $result = $this->authService->loginReporter($data['report_number'], $data['password'], $metadata);

            if (!$result) {
                return $this->jsonResponse($response, [
                    'success' => false,
                    'error' => [
                        'code' => 'INVALID_CREDENTIALS',
                        'message' => 'Invalid report number or password'
                    ]
                ], 401);
            }

            return $this->jsonResponse($response, [
                'success' => true,
                'data' => $result,
                'meta' => [
                    'timestamp' => date('c')
                ]
            ], 200);

        } catch (\Exception $e) {
            return $this->jsonResponse($response, [
                'success' => false,
                'error' => [
                    'code' => 'LOGIN_ERROR',
                    'message' => $e->getMessage()
                ]
            ], 400);
        }
    }

    /**
     * Create report credentials
     * POST /api/auth/create-credentials
     */
    public function createCredentials(Request $request, Response $response): Response
    {
        $data = json_decode($request->getBody()->getContents(), true);

        // Validate input
        if (!isset($data['password'])) {
            return $this->jsonResponse($response, [
                'success' => false,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'Password is required'
                ]
            ], 400);
        }

        // Validate password strength
        if (strlen($data['password']) < 8) {
            return $this->jsonResponse($response, [
                'success' => false,
                'error' => [
                    'code' => 'WEAK_PASSWORD',
                    'message' => 'Password must be at least 8 characters long'
                ]
            ], 400);
        }

        try {
            $result = $this->authService->createReportCredentials($data['password']);

            return $this->jsonResponse($response, [
                'success' => true,
                'data' => $result,
                'meta' => [
                    'timestamp' => date('c')
                ]
            ], 201);

        } catch (\Exception $e) {
            return $this->jsonResponse($response, [
                'success' => false,
                'error' => [
                    'code' => 'CREATION_ERROR',
                    'message' => $e->getMessage()
                ]
            ], 500);
        }
    }

    /**
     * Validate token
     * GET /api/auth/validate
     */
    public function validate(Request $request, Response $response): Response
    {
        $authHeader = $request->getHeaderLine('Authorization');

        if (!$authHeader || !preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            return $this->jsonResponse($response, [
                'success' => false,
                'error' => [
                    'code' => 'MISSING_TOKEN',
                    'message' => 'Authorization token is required'
                ]
            ], 401);
        }

        $token = $matches[1];

        try {
            $payload = $this->authService->validateToken($token);

            if (!$payload) {
                return $this->jsonResponse($response, [
                    'success' => false,
                    'error' => [
                        'code' => 'INVALID_TOKEN',
                        'message' => 'Token is invalid or expired'
                    ]
                ], 401);
            }

            return $this->jsonResponse($response, [
                'success' => true,
                'data' => [
                    'valid' => true,
                    'payload' => $payload
                ],
                'meta' => [
                    'timestamp' => date('c')
                ]
            ], 200);

        } catch (\Exception $e) {
            return $this->jsonResponse($response, [
                'success' => false,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => $e->getMessage()
                ]
            ], 500);
        }
    }

    /**
     * Refresh token
     * POST /api/auth/refresh
     */
    public function refresh(Request $request, Response $response): Response
    {
        $data = json_decode($request->getBody()->getContents(), true);

        if (!isset($data['refresh_token'])) {
            return $this->jsonResponse($response, [
                'success' => false,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'Refresh token is required'
                ]
            ], 400);
        }

        try {
            $result = $this->authService->refreshToken($data['refresh_token']);

            if (!$result) {
                return $this->jsonResponse($response, [
                    'success' => false,
                    'error' => [
                        'code' => 'INVALID_TOKEN',
                        'message' => 'Invalid or expired refresh token'
                    ]
                ], 401);
            }

            return $this->jsonResponse($response, [
                'success' => true,
                'data' => $result,
                'meta' => [
                    'timestamp' => date('c')
                ]
            ], 200);

        } catch (\Exception $e) {
            return $this->jsonResponse($response, [
                'success' => false,
                'error' => [
                    'code' => 'REFRESH_ERROR',
                    'message' => $e->getMessage()
                ]
            ], 500);
        }
    }

    /**
     * Logout
     * POST /api/auth/logout
     */
    public function logout(Request $request, Response $response): Response
    {
        $authHeader = $request->getHeaderLine('Authorization');

        if (!$authHeader || !preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            return $this->jsonResponse($response, [
                'success' => false,
                'error' => [
                    'code' => 'MISSING_TOKEN',
                    'message' => 'Authorization token is required'
                ]
            ], 401);
        }

        $token = $matches[1];

        try {
            $this->authService->logout($token);

            return $this->jsonResponse($response, [
                'success' => true,
                'data' => [
                    'message' => 'Logged out successfully'
                ],
                'meta' => [
                    'timestamp' => date('c')
                ]
            ], 200);

        } catch (\Exception $e) {
            return $this->jsonResponse($response, [
                'success' => false,
                'error' => [
                    'code' => 'LOGOUT_ERROR',
                    'message' => $e->getMessage()
                ]
            ], 500);
        }
    }

    /**
     * Get current user info
     * GET /api/auth/me
     */
    public function me(Request $request, Response $response): Response
    {
        $authHeader = $request->getHeaderLine('Authorization');

        if (!$authHeader || !preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            return $this->jsonResponse($response, [
                'success' => false,
                'error' => [
                    'code' => 'MISSING_TOKEN',
                    'message' => 'Authorization token is required'
                ]
            ], 401);
        }

        $token = $matches[1];

        try {
            $payload = $this->authService->validateToken($token);

            if (!$payload) {
                return $this->jsonResponse($response, [
                    'success' => false,
                    'error' => [
                        'code' => 'INVALID_TOKEN',
                        'message' => 'Token is invalid or expired'
                    ]
                ], 401);
            }

            // If compliance user, get full user info
            if (isset($payload['user_id'])) {
                $user = $this->userModel->findById($payload['user_id']);
                $permissions = $this->userModel->getUserPermissions($payload['user_id']);

                if ($user) {
                    unset($user['password_hash']); // Remove sensitive data

                    return $this->jsonResponse($response, [
                        'success' => true,
                        'data' => [
                            'user' => $user,
                            'permissions' => $permissions
                        ],
                        'meta' => [
                            'timestamp' => date('c')
                        ]
                    ], 200);
                }
            }

            // For reporter, return payload data
            return $this->jsonResponse($response, [
                'success' => true,
                'data' => $payload,
                'meta' => [
                    'timestamp' => date('c')
                ]
            ], 200);

        } catch (\Exception $e) {
            return $this->jsonResponse($response, [
                'success' => false,
                'error' => [
                    'code' => 'ERROR',
                    'message' => $e->getMessage()
                ]
            ], 500);
        }
    }

    /**
     * Update report credentials with report_id
     * PATCH /api/auth/credentials/{reportNumber}
     */
    public function updateCredentials(Request $request, Response $response, array $args): Response
    {
        // Only allow internal service calls
        $internalService = $request->getHeaderLine('X-Internal-Service');
        if ($internalService !== 'report-service') {
            return $this->jsonResponse($response, [
                'success' => false,
                'error' => [
                    'code' => 'FORBIDDEN',
                    'message' => 'Access denied'
                ]
            ], 403);
        }

        $reportNumber = $args['reportNumber'];
        $data = json_decode($request->getBody()->getContents(), true);

        if (!isset($data['report_id'])) {
            return $this->jsonResponse($response, [
                'success' => false,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'Report ID is required'
                ]
            ], 400);
        }

        try {
            $updated = $this->authService->updateCredentialsReportId($reportNumber, $data['report_id']);

            if (!$updated) {
                return $this->jsonResponse($response, [
                    'success' => false,
                    'error' => [
                        'code' => 'NOT_FOUND',
                        'message' => 'Credentials not found'
                    ]
                ], 404);
            }

            return $this->jsonResponse($response, [
                'success' => true,
                'data' => [
                    'message' => 'Credentials updated successfully'
                ],
                'meta' => [
                    'timestamp' => date('c')
                ]
            ], 200);

        } catch (\Exception $e) {
            return $this->jsonResponse($response, [
                'success' => false,
                'error' => [
                    'code' => 'UPDATE_ERROR',
                    'message' => $e->getMessage()
                ]
            ], 500);
        }
    }

    /**
     * Change password
     * POST /api/auth/change-password
     */
    public function changePassword(Request $request, Response $response): Response
    {
        $data = json_decode($request->getBody()->getContents(), true);

        // Validate input
        if (!isset($data['user_id']) || !isset($data['current_password']) || !isset($data['new_password'])) {
            return $this->jsonResponse($response, [
                'success' => false,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'User ID, current password and new password are required'
                ]
            ], 400);
        }

        // Validate new password length
        if (strlen($data['new_password']) < 8) {
            return $this->jsonResponse($response, [
                'success' => false,
                'error' => [
                    'code' => 'VALIDATION_ERROR',
                    'message' => 'New password must be at least 8 characters long'
                ]
            ], 400);
        }

        try {
            // Get user and verify current password
            $user = $this->userModel->findById($data['user_id']);

            if (!$user) {
                return $this->jsonResponse($response, [
                    'success' => false,
                    'error' => [
                        'code' => 'USER_NOT_FOUND',
                        'message' => 'User not found'
                    ]
                ], 404);
            }

            // Verify current password
            if (!password_verify($data['current_password'], $user['password_hash'])) {
                return $this->jsonResponse($response, [
                    'success' => false,
                    'error' => [
                        'code' => 'INVALID_PASSWORD',
                        'message' => 'Current password is incorrect'
                    ]
                ], 401);
            }

            // Update password
            $newPasswordHash = password_hash($data['new_password'], PASSWORD_BCRYPT, ['cost' => 12]);
            $updated = $this->userModel->updatePassword($data['user_id'], $newPasswordHash);

            if (!$updated) {
                return $this->jsonResponse($response, [
                    'success' => false,
                    'error' => [
                        'code' => 'UPDATE_ERROR',
                        'message' => 'Failed to update password'
                    ]
                ], 500);
            }

            return $this->jsonResponse($response, [
                'success' => true,
                'data' => [
                    'message' => 'Password changed successfully'
                ],
                'meta' => [
                    'timestamp' => date('c')
                ]
            ], 200);

        } catch (\Exception $e) {
            return $this->jsonResponse($response, [
                'success' => false,
                'error' => [
                    'code' => 'ERROR',
                    'message' => $e->getMessage()
                ]
            ], 500);
        }
    }

    /**
     * Health check
     * GET /health
     */
    public function health(Request $request, Response $response): Response
    {
        return $this->jsonResponse($response, [
            'success' => true,
            'data' => [
                'status' => 'healthy',
                'service' => 'auth-service',
                'timestamp' => date('c')
            ]
        ], 200);
    }

    /**
     * Helper: JSON response
     */
    private function jsonResponse(Response $response, array $data, int $statusCode = 200): Response
    {
        $response->getBody()->write(json_encode($data));
        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus($statusCode);
    }

    /**
     * Helper: Get client IP
     */
    private function getClientIp(Request $request): string
    {
        $serverParams = $request->getServerParams();

        if (!empty($serverParams['HTTP_X_FORWARDED_FOR'])) {
            return $serverParams['HTTP_X_FORWARDED_FOR'];
        }

        if (!empty($serverParams['HTTP_X_REAL_IP'])) {
            return $serverParams['HTTP_X_REAL_IP'];
        }

        return $serverParams['REMOTE_ADDR'] ?? '0.0.0.0';
    }
}
