<?php

namespace App\Controllers;

use App\Models\Role;
use App\Models\Permission;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class RoleController
{
    /**
     * Get all roles
     */
    public function getAll(Request $request, Response $response): Response
    {
        try {
            $roles = Role::getAllWithPermissions();

            $payload = json_encode([
                'success' => true,
                'data' => ['roles' => $roles],
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in getAll: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve roles'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    /**
     * Get role by ID
     */
    public function getById(Request $request, Response $response, array $args): Response
    {
        try {
            $id = (int)$args['id'];
            $role = Role::getWithPermissions($id);

            if (!$role) {
                $payload = json_encode([
                    'success' => false,
                    'error' => ['message' => 'Role not found'],
                ]);
                $response->getBody()->write($payload);
                return $response->withHeader('Content-Type', 'application/json')->withStatus(404);
            }

            $payload = json_encode([
                'success' => true,
                'data' => ['role' => $role],
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in getById: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve role'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    /**
     * Get all permissions
     */
    public function getPermissions(Request $request, Response $response): Response
    {
        try {
            $permissions = Permission::getAll();

            $payload = json_encode([
                'success' => true,
                'data' => ['permissions' => $permissions],
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in getPermissions: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve permissions'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }

    /**
     * Get user counts by role
     */
    public function getUserCounts(Request $request, Response $response): Response
    {
        try {
            $counts = Role::getUserCounts();

            $payload = json_encode([
                'success' => true,
                'data' => ['role_counts' => $counts],
            ]);

            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(200);
        } catch (\Exception $e) {
            error_log("Error in getUserCounts: " . $e->getMessage());
            $payload = json_encode([
                'success' => false,
                'error' => ['message' => 'Failed to retrieve counts'],
            ]);
            $response->getBody()->write($payload);
            return $response->withHeader('Content-Type', 'application/json')->withStatus(500);
        }
    }
}
