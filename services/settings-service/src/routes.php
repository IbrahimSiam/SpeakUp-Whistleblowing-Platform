<?php

use App\Controllers\SettingController;
use App\Controllers\LanguageController;
use App\Controllers\CompanyController;
use App\Controllers\ReporterTypeController;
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
    $app->get('/health', [SettingController::class, 'health']);

    // Public API routes (for user portal)
    $app->group('/api/public', function (RouteCollectorProxy $group) {
        // Get active companies
        $group->get('/companies', [CompanyController::class, 'getAll']);

        // Get active reporter types
        $group->get('/reporter-types', [ReporterTypeController::class, 'getAll']);
    });

    // Internal API routes (for service-to-service communication)
    $app->group('/api/internal', function (RouteCollectorProxy $group) {
        // Get company by ID
        $group->get('/companies/{id:[0-9]+}', [CompanyController::class, 'getById']);

        // Get reporter type by ID
        $group->get('/reporter-types/{id:[0-9]+}', [ReporterTypeController::class, 'getById']);
    });

    // Protected routes
    $app->group('/api', function (RouteCollectorProxy $group) {

        // Settings
        $group->group('/settings', function (RouteCollectorProxy $group) {
            // Get all settings
            $group->get('', [SettingController::class, 'getAll']);

            // Get settings as key-value
            $group->get('/key-value', [SettingController::class, 'getAllKeyValue']);

            // Get categories
            $group->get('/categories', [SettingController::class, 'getCategories']);

            // Get by category
            $group->get('/category/{category}', [SettingController::class, 'getByCategory']);

            // Get by key
            $group->get('/{key}', [SettingController::class, 'getByKey']);

            // Create or update setting
            $group->post('', [SettingController::class, 'set']);

            // Update setting
            $group->patch('/{key}', [SettingController::class, 'update']);

            // Bulk update
            $group->post('/bulk', [SettingController::class, 'bulkUpdate']);

            // Delete setting
            $group->delete('/{key}', [SettingController::class, 'delete']);
        });

        // Languages
        $group->group('/languages', function (RouteCollectorProxy $group) {
            // Get all languages
            $group->get('', [LanguageController::class, 'getAll']);

            // Get active languages
            $group->get('/active', [LanguageController::class, 'getActive']);

            // Get by ID
            $group->get('/{id:[0-9]+}', [LanguageController::class, 'getById']);

            // Create language
            $group->post('', [LanguageController::class, 'create']);

            // Update language
            $group->patch('/{id:[0-9]+}', [LanguageController::class, 'update']);

            // Toggle active status
            $group->patch('/{id:[0-9]+}/toggle', [LanguageController::class, 'toggleActive']);

            // Delete language
            $group->delete('/{id:[0-9]+}', [LanguageController::class, 'delete']);
        });

        // Companies
        $group->group('/companies', function (RouteCollectorProxy $group) {
            // Get all companies
            $group->get('', [CompanyController::class, 'getAll']);

            // Get by ID
            $group->get('/{id:[0-9]+}', [CompanyController::class, 'getById']);

            // Create company
            $group->post('', [CompanyController::class, 'create']);

            // Update company
            $group->put('/{id:[0-9]+}', [CompanyController::class, 'update']);

            // Deactivate company
            $group->delete('/{id:[0-9]+}', [CompanyController::class, 'deactivate']);
        });

        // Reporter Types
        $group->group('/reporter-types', function (RouteCollectorProxy $group) {
            // Get all reporter types
            $group->get('', [ReporterTypeController::class, 'getAll']);

            // Get by ID
            $group->get('/{id:[0-9]+}', [ReporterTypeController::class, 'getById']);

            // Create reporter type
            $group->post('', [ReporterTypeController::class, 'create']);

            // Update reporter type
            $group->put('/{id:[0-9]+}', [ReporterTypeController::class, 'update']);

            // Deactivate reporter type
            $group->delete('/{id:[0-9]+}', [ReporterTypeController::class, 'deactivate']);
        });

    })->add(AuthMiddleware::class);
};
