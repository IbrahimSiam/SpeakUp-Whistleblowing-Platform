<?php

use App\Controllers\MessageController;
use App\Controllers\TemplateController;
use App\Middleware\AuthMiddleware;
use App\Middleware\CorsMiddleware;
use Slim\App;

return function (App $app) {
    // Apply CORS middleware globally
    $app->add(new CorsMiddleware());

    // All routes require authentication
    $app->group('/api', function ($group) {
        // Message routes
        $group->post('/messages', [MessageController::class, 'send']);
        $group->get('/messages/report/{reportId}', [MessageController::class, 'getByReport']);
        $group->patch('/messages/report/{reportId}/read', [MessageController::class, 'markAsRead']);
        $group->get('/messages/report/{reportId}/unread', [MessageController::class, 'getUnreadCount']);
        $group->get('/messages/report/{reportId}/statistics', [MessageController::class, 'getStatistics']);
        $group->post('/messages/template', [MessageController::class, 'sendFromTemplate']);

        // Template routes (compliance only)
        $group->get('/templates', [TemplateController::class, 'getAll']);
        $group->get('/templates/{id}', [TemplateController::class, 'getById']);
        $group->post('/templates', [TemplateController::class, 'create']);
        $group->put('/templates/{id}', [TemplateController::class, 'update']);
        $group->delete('/templates/{id}', [TemplateController::class, 'delete']);
    })->add(new AuthMiddleware());

    // Health check
    $app->get('/health', function ($request, $response) {
        $payload = json_encode([
            'success' => true,
            'service' => 'Messaging Service',
            'status' => 'healthy',
            'timestamp' => date('Y-m-d H:i:s'),
        ]);

        $response->getBody()->write($payload);
        return $response->withHeader('Content-Type', 'application/json');
    });
};
