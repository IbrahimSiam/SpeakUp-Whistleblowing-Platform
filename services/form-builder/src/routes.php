<?php

use App\Controllers\FormController;
use App\Controllers\QuestionController;
use App\Controllers\SectionController;
use App\Middleware\AuthMiddleware;
use App\Middleware\CorsMiddleware;
use Slim\App;

return function (App $app) {
    // Apply CORS middleware globally
    $app->add(new CorsMiddleware());

    // Public routes (no authentication required)
    $app->group('/api', function ($group) {
        // Get active form (public - for report submission)
        $group->get('/forms/active', [FormController::class, 'getActive']);
        // Get form by ID (public for internal services)
        $group->get('/forms/{id}', [FormController::class, 'getById']);
    });

    // Protected routes (authentication required)
    $app->group('/api', function ($group) {
        // Form routes
        $group->get('/forms', [FormController::class, 'getAll']);
        $group->post('/forms', [FormController::class, 'create']);
        $group->put('/forms/{id}', [FormController::class, 'update']);
        $group->delete('/forms/{id}', [FormController::class, 'delete']);
        $group->post('/forms/{id}/publish', [FormController::class, 'publish']);
        $group->post('/forms/{id}/duplicate', [FormController::class, 'duplicate']);

        // Section routes
        $group->get('/forms/{formId}/sections', [SectionController::class, 'getByFormId']);
        $group->post('/forms/{formId}/sections', [SectionController::class, 'create']);
        $group->put('/forms/{formId}/sections/{sectionId}', [SectionController::class, 'update']);
        $group->delete('/forms/{formId}/sections/{sectionId}', [SectionController::class, 'delete']);
        $group->patch('/forms/{formId}/sections/reorder', [SectionController::class, 'reorder']);

        // Question routes
        $group->get('/forms/{formId}/questions', [QuestionController::class, 'getByFormId']);
        $group->post('/forms/{formId}/questions', [QuestionController::class, 'create']);
        $group->put('/forms/{formId}/questions/{questionId}', [QuestionController::class, 'update']);
        $group->delete('/forms/{formId}/questions/{questionId}', [QuestionController::class, 'delete']);
        $group->patch('/forms/{formId}/questions/reorder', [QuestionController::class, 'reorder']);
    })->add(new AuthMiddleware());

    // Health check
    $app->get('/health', function ($request, $response) {
        $payload = json_encode([
            'success' => true,
            'service' => 'Form Builder Service',
            'status' => 'healthy',
            'timestamp' => date('Y-m-d H:i:s'),
        ]);

        $response->getBody()->write($payload);
        return $response->withHeader('Content-Type', 'application/json');
    });
};
