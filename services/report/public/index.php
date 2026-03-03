<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Controllers\ReportController;
use App\Controllers\CategoryController;
use App\Services\ReportService;
use DI\Container;
use Slim\Factory\AppFactory;

// Load environment variables
if (file_exists(__DIR__ . '/../.env')) {
    $dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../');
    $dotenv->load();
}

// Create container
$container = new Container();

// Register services in container
$container->set(ReportService::class, function () {
    return new ReportService();
});

$container->set(ReportController::class, function ($container) {
    return new ReportController($container->get(ReportService::class));
});

$container->set(CategoryController::class, function () {
    return new CategoryController();
});

// Set container to create App with dependency injection
AppFactory::setContainer($container);

// Create Slim app
$app = AppFactory::create();

// Add error middleware
$app->addErrorMiddleware(true, true, true);

// Add body parsing middleware
$app->addBodyParsingMiddleware();

// Register routes
$routes = require __DIR__ . '/../src/routes.php';
$routes($app);

// Run app
$app->run();
