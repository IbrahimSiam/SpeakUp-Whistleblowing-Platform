<?php

require __DIR__ . '/../vendor/autoload.php';

use Slim\Factory\AppFactory;
use Dotenv\Dotenv;

// Load environment variables
$dotenv = Dotenv::createImmutable(__DIR__ . '/../../../');
$dotenv->safeLoad();

// Create Slim app
$app = AppFactory::create();

// Add body parsing middleware for JSON
$app->addBodyParsingMiddleware();

// Add error middleware
$errorMiddleware = $app->addErrorMiddleware(
    (getenv('APP_DEBUG') === 'true'),
    true,
    true
);

// Register routes
$routes = require __DIR__ . '/../src/routes.php';
$routes($app);

$app->run();
