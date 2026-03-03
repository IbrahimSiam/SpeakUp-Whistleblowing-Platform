<?php

use Slim\App;
use App\Controllers\AuthController;
use App\Middleware\AuthMiddleware;

return function (App $app) {
    // CORS preflight
    $app->options('/{routes:.+}', function ($request, $response) {
        return $response;
    });

    // Health check (no auth required)
    $app->get('/health', [AuthController::class, 'health']);

    // Public routes (no authentication required)
    $app->group('/api/auth', function ($group) {
        $group->post('/login', [AuthController::class, 'login']);
        $group->post('/reporter-login', [AuthController::class, 'reporterLogin']);
        $group->post('/create-credentials', [AuthController::class, 'createCredentials']);
        $group->post('/refresh', [AuthController::class, 'refresh']);
        // Internal service endpoint to update report_id in credentials
        $group->patch('/credentials/{reportNumber}', [AuthController::class, 'updateCredentials']);
    });

    // Protected routes (authentication required)
    $app->group('/api/auth', function ($group) {
        $group->get('/validate', [AuthController::class, 'validate']);
        $group->get('/me', [AuthController::class, 'me']);
        $group->post('/logout', [AuthController::class, 'logout']);
        $group->post('/change-password', [AuthController::class, 'changePassword']);
    })->add(AuthMiddleware::class);
};
