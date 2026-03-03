<?php

namespace App\Controllers;

use App\Models\User;
use App\Models\UserActivity;
use App\Services\UserService;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class UserController
{
    private UserService $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    /**
     * Get all users
     */
    public function getAll(Request $request, Response $response): Response
    {
        try {
            $params = $request->getQueryParams();
            $users = $this->userService->searchUsers($params);
            $total = User::count($params);

            $payload = json_encode([
                'success' => true,
                'data' => [
                    'users' => $users,
                    'total' => $total,
                    'limit' => (int)($params['limit'] ?? 50),
                    'offset' => (int)($params['offset'] ?? 0),
                ],
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in getAll: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve users'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    /**
     * Get user by ID
     */
    public function getById(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)$args['id'];
            $user = $this->userService->getUserDetails($id);

            if (!$user) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'User not found'],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(404);
            }

            $payload = json_encode([
                'success' => true,
                'data' => ['user' => $user],
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in getById: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve user'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    /**
     * Create user
     */
    public function create(Request $request, Response $response): Response
    {
        try {
            $data = $request->getParsedBody();
            $userId = $request->getAttribute('user_id');

            // Validate
            $errors = $this->userService->validateUser($data);
            if (!empty($errors)) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Validation failed', 'details' => $errors],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
            }

            $user = $this->userService->createUser($data, $userId);

            $payload = json_encode([
                'success' => true,
                'data' => ['user' => $user],
                'message' => 'User created successfully',
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(201);
        } catch (\Exception $e) {
            error_log("Error in create: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => $e->getMessage()],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    /**
     * Update user
     */
    public function update(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)$args['id'];
            $data = $request->getParsedBody();
            $userId = $request->getAttribute('user_id');

            // Validate
            $errors = $this->userService->validateUser($data, true);
            if (!empty($errors)) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Validation failed', 'details' => $errors],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
            }

            $user = $this->userService->updateUser($id, $data, $userId);

            $payload = json_encode([
                'success' => true,
                'data' => ['user' => $user],
                'message' => 'User updated successfully',
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in update: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => $e->getMessage()],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    /**
     * Delete user
     */
    public function delete(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)$args['id'];
            $userId = $request->getAttribute('user_id');

            $deleted = $this->userService->deleteUser($id, $userId);

            $payload = json_encode([
                'success' => true,
                'message' => 'User deleted successfully',
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in delete: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => $e->getMessage()],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    /**
     * Activate user
     */
    public function activate(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)$args['id'];
            $userId = $request->getAttribute('user_id');

            $activated = $this->userService->activateUser($id, $userId);

            $payload = json_encode([
                'success' => true,
                'message' => 'User activated successfully',
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in activate: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => $e->getMessage()],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    /**
     * Deactivate user
     */
    public function deactivate(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)$args['id'];
            $userId = $request->getAttribute('user_id');

            $deactivated = $this->userService->deactivateUser($id, $userId);

            $payload = json_encode([
                'success' => true,
                'message' => 'User deactivated successfully',
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in deactivate: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => $e->getMessage()],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    /**
     * Get user activity
     */
    public function getActivity(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)$args['id'];
            $params = $request->getQueryParams();
            $limit = (int)($params['limit'] ?? 50);

            $activity = UserActivity::getByUserId($id, $limit);

            $payload = json_encode([
                'success' => true,
                'data' => ['activity' => $activity],
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in getActivity: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve activity'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    /**
     * Get statistics
     */
    public function getStatistics(Request $request, Response $response): Response
    {
        try {
            $stats = $this->userService->getStatistics();

            $payload = json_encode([
                'success' => true,
                'data' => ['statistics' => $stats],
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in getStatistics: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve statistics'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    /**
     * Change password
     */
    public function changePassword(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)$args['id'];
            $data = $request->getParsedBody();
            $userId = $request->getAttribute('user_id');

            if (empty($data['current_password']) || empty($data['new_password'])) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'current_password and new_password are required'],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
            }

            $changed = $this->userService->changePassword($id, $data['current_password'], $data['new_password'], $userId);

            $payload = json_encode([
                'success' => true,
                'message' => 'Password changed successfully',
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in changePassword: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => $e->getMessage()],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    /**
     * Reset password (Admin function - no current password required)
     */
    public function resetPassword(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)$args['id'];
            $data = $request->getParsedBody();
            $userId = $request->getAttribute('user_id');

            if (empty($data['new_password'])) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'new_password is required'],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(400);
            }

            // Admin can reset password without knowing the current password
            $reset = User::update($id, ['password' => $data['new_password']]);

            if ($reset) {
                // Log the activity
                UserActivity::log([
                    'user_id' => $id,
                    'action' => 'password_reset',
                    'description' => 'Password reset by admin',
                    'performed_by' => $userId,
                ]);
            }

            $payload = json_encode([
                'success' => true,
                'message' => 'Password reset successfully',
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in resetPassword: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => $e->getMessage()],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }
}
