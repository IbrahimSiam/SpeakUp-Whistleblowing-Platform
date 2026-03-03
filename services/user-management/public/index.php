<?php

use Slim\Factory\AppFactory;
use DI\Container;
use App\Database\Database;
use App\Services\UserService;
use App\Controllers\UserController;
use App\Controllers\RoleController;
use App\Middleware\AuthMiddleware;
use App\Middleware\CorsMiddleware;

require __DIR__ . '/../vendor/autoload.php';

// Load configuration
$config = require __DIR__ . '/../config/config.php';

// No need to initialize database - it will self-initialize when needed

// Create Container
$container = new Container();

// Add configuration to container
$container->set('config', function () use ($config) {
    return $config;
});

// Register services
$container->set(UserService::class, function () {
    return new UserService();
});

// Register controllers with dependency injection
$container->set(UserController::class, function ($container) {
    return new UserController($container->get(UserService::class));
});

$container->set(RoleController::class, function () {
    return new RoleController();
});

// Register middleware
$container->set(AuthMiddleware::class, function ($container) {
    $config = $container->get('config');
    return new AuthMiddleware($config['jwt']['secret']);
});

$container->set(CorsMiddleware::class, function () {
    return new CorsMiddleware();
});

// Create App with container
AppFactory::setContainer($container);
$app = AppFactory::create();

// Add error middleware
$errorMiddleware = $app->addErrorMiddleware(
    $config['app']['debug'],
    true,
    true
);

// Customize error handler
$errorHandler = $errorMiddleware->getDefaultErrorHandler();
$errorHandler->forceContentType('application/json');

// Add global CORS middleware (must be first)
$app->add(CorsMiddleware::class);

// Add body parsing middleware
$app->addBodyParsingMiddleware();

// Register routes
$routes = require __DIR__ . '/../src/routes.php';
$routes($app);

// Run application
$app->run();
