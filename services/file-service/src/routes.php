<?php

use App\Controllers\FileController;
use App\Middleware\AuthMiddleware;
use App\Middleware\CorsMiddleware;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return function (App $app) {
    // Add CORS middleware
    $app->add(CorsMiddleware::class);

    // OPTIONS for CORS preflight
    $app->options('/{routes:.+}', function ($request, $response) {
        return $response;
    });

    // Public routes
    $app->get('/health', [FileController::class, 'health']);

    // Public file upload (for anonymous users creating reports)
    $app->post('/api/files/upload', [FileController::class, 'upload']);

    // Protected routes
    $app->group('/api', function (RouteCollectorProxy $group) {

        // Get file by ID
        $group->get('/files/{id:[0-9]+}', [FileController::class, 'getById']);

        // Download file
        $group->get('/files/{id:[0-9]+}/download', [FileController::class, 'download']);

        // View file (inline)
        $group->get('/files/{id:[0-9]+}/view', [FileController::class, 'view']);

        // Get files by report ID
        $group->get('/files/report/{reportId:[0-9]+}', [FileController::class, 'getByReportId']);

        // Get evidence files by report ID
        $group->get('/files/report/{reportId:[0-9]+}/evidence', [FileController::class, 'getEvidenceByReportId']);

        // Update file metadata
        $group->patch('/files/{id:[0-9]+}', [FileController::class, 'update']);

        // Delete file
        $group->delete('/files/{id:[0-9]+}', [FileController::class, 'delete']);

        // Get storage statistics
        $group->get('/files/stats', [FileController::class, 'getStats']);

    })->add(AuthMiddleware::class);
};
