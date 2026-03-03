<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Controllers\MessageController;
use App\Controllers\TemplateController;
use App\Services\MessageService;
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
$container->set(MessageService::class, function () {
    return new MessageService();
});

$container->set(MessageController::class, function ($container) {
    return new MessageController($container->get(MessageService::class));
});

$container->set(TemplateController::class, function () {
    return new TemplateController();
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
