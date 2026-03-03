<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Controllers\FormController;
use App\Controllers\QuestionController;
use App\Controllers\SectionController;
use App\Services\FormService;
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
$container->set(FormService::class, function () {
    return new FormService();
});

$container->set(FormController::class, function ($container) {
    return new FormController($container->get(FormService::class));
});

$container->set(QuestionController::class, function ($container) {
    return new QuestionController($container->get(FormService::class));
});

$container->set(SectionController::class, function () {
    return new SectionController();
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
