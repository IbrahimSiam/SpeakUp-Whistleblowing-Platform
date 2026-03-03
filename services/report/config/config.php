<?php

return [
    'database' => [
        'host' => getenv('DB_HOST') ?: 'postgres',
        'port' => getenv('DB_PORT') ?: '5432',
        'dbname' => getenv('DB_NAME') ?: 'report_db',
        'user' => getenv('DB_USER') ?: 'postgres',
        'password' => getenv('DB_PASSWORD') ?: 'secret',
    ],
    'jwt' => [
        'secret' => getenv('JWT_SECRET') ?: 'your-secret-key-change-this',
        'expiration' => (int)(getenv('JWT_EXPIRATION') ?: 3600),
    ],
    'services' => [
        'form_builder_url' => getenv('FORM_BUILDER_SERVICE_URL') ?: 'http://form-builder-service:3009',
        'auth_url' => getenv('AUTH_SERVICE_URL') ?: 'http://auth-service:3001',
        'notification_url' => getenv('NOTIFICATION_SERVICE_URL') ?: 'http://notification-service:3005',
    ],
    'app' => [
        'name' => 'Report Service',
        'env' => getenv('APP_ENV') ?: 'development',
        'debug' => filter_var(getenv('APP_DEBUG') ?: true, FILTER_VALIDATE_BOOLEAN),
    ],
];
