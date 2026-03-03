<?php

use App\Controllers\ReportController;
use App\Controllers\CategoryController;
use App\Controllers\TagController;
use App\Middleware\AuthMiddleware;
use App\Middleware\CorsMiddleware;
use Slim\App;

return function (App $app) {
    // Apply CORS middleware globally
    $app->add(new CorsMiddleware());

    // Public routes (no authentication required)
    $app->group('/api', function ($group) {
        // Create report (anonymous submission)
        $group->post('/reports', [ReportController::class, 'create']);

        // Get active form (for report submission)
        $group->get('/reports/form', [ReportController::class, 'getActiveForm']);

        // Get categories (for form dropdown)
        $group->get('/categories', [CategoryController::class, 'getAll']);
    });

    // Protected routes (authentication required)
    $app->group('/api', function ($group) {
        // Report routes
        $group->get('/reports', [ReportController::class, 'getAll']);
        $group->get('/reports/statistics', [ReportController::class, 'getStatistics']);
        $group->get('/reports/{id}', [ReportController::class, 'getById']);
        $group->get('/reports/number/{reportNumber}', [ReportController::class, 'getByReportNumber']);
        $group->put('/reports/{id}', [ReportController::class, 'update']);
        $group->patch('/reports/{id}/status', [ReportController::class, 'updateStatus']);
        $group->patch('/reports/{id}/priority', [ReportController::class, 'updatePriority']);
        $group->patch('/reports/{id}/assign', [ReportController::class, 'assign']);

        // Timeline
        $group->get('/reports/{id}/timeline', [ReportController::class, 'getTimeline']);

        // Internal notes
        $group->get('/reports/{id}/notes', [ReportController::class, 'getNotes']);
        $group->post('/reports/{id}/notes', [ReportController::class, 'addNote']);

        // Categories with counts
        $group->get('/categories/counts', [CategoryController::class, 'getWithCounts']);

        // Tag management routes
        $group->get('/tags', [TagController::class, 'getAllTags']);
        $group->post('/tags', [TagController::class, 'createTag']);
        $group->put('/tags/{id}', [TagController::class, 'updateTag']);
        $group->delete('/tags/{id}', [TagController::class, 'deleteTag']);

        // Report tags
        $group->get('/reports/{id}/tags', [TagController::class, 'getReportTags']);
        $group->post('/reports/{id}/tags', [TagController::class, 'addTagToReport']);
        $group->delete('/reports/{id}/tags/{tag_id}', [TagController::class, 'removeTagFromReport']);
    })->add(new AuthMiddleware());

    // Health check
    $app->get('/health', function ($request, $response) {
        $payload = json_encode([
            'success' => true,
            'service' => 'Report Service',
            'status' => 'healthy',
            'timestamp' => date('Y-m-d H:i:s'),
        ]);

        $response->getBody()->write($payload);
        return $response->withHeader('Content-Type', 'application/json');
    });
};
