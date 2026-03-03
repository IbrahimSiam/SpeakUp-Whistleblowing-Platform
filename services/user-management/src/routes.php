<?php

use Slim\App;
use Slim\Routing\RouteCollectorProxy;
use App\Controllers\UserController;
use App\Controllers\RoleController;
use App\Middleware\AuthMiddleware;
use App\Middleware\AdminMiddleware;

return function (App $app) {
    // Health check endpoint (no auth required)
    $app->get('/health', function ($request, $response) {
        $payload = json_encode([
            'success' => true,
            'service' => 'user-management',
            'status' => 'healthy',
            'timestamp' => date('Y-m-d H:i:s'),
        ]);
        $response->getBody()->write($payload);
        return $response->withHeader('Content-Type', 'application/json');
    });

    // User routes (require authentication + admin permissions)
    $app->group('/users', function (RouteCollectorProxy $group) {
        // List and search users
        $group->get('', [UserController::class, 'getAll']);

        // User statistics
        $group->get('/statistics', [UserController::class, 'getStatistics']);

        // Get user by ID
        $group->get('/{id:[0-9]+}', [UserController::class, 'getById']);

        // Get user activity
        $group->get('/{id:[0-9]+}/activity', [UserController::class, 'getActivity']);

        // Create user
        $group->post('', [UserController::class, 'create']);

        // Update user
        $group->put('/{id:[0-9]+}', [UserController::class, 'update']);

        // Delete user
        $group->delete('/{id:[0-9]+}', [UserController::class, 'delete']);

        // Activate user
        $group->patch('/{id:[0-9]+}/activate', [UserController::class, 'activate']);

        // Deactivate user
        $group->patch('/{id:[0-9]+}/deactivate', [UserController::class, 'deactivate']);

        // Change password
        $group->post('/{id:[0-9]+}/change-password', [UserController::class, 'changePassword']);

        // Reset password (Admin only - no current password required)
        $group->post('/{id:[0-9]+}/reset-password', [UserController::class, 'resetPassword']);

    })->add(new AdminMiddleware(['manage_users']))
      ->add(AuthMiddleware::class);

    // Role routes (require authentication + admin permissions)
    $app->group('/roles', function (RouteCollectorProxy $group) {
        // Get all roles
        $group->get('', [RoleController::class, 'getAll']);

        // Get role by ID
        $group->get('/{id:[0-9]+}', [RoleController::class, 'getById']);

        // Get user counts by role
        $group->get('/user-counts', [RoleController::class, 'getUserCounts']);

    })->add(new AdminMiddleware(['manage_users']))
      ->add(AuthMiddleware::class);

    // Permission routes (require authentication + admin permissions)
    $app->group('/permissions', function (RouteCollectorProxy $group) {
        // Get all permissions
        $group->get('', [RoleController::class, 'getPermissions']);

    })->add(new AdminMiddleware(['manage_users']))
      ->add(AuthMiddleware::class);
};
