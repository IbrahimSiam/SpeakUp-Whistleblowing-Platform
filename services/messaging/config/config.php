<?php

return [
    'database' => [
        'host' => getenv('DB_HOST') ?: 'postgres',
        'port' => getenv('DB_PORT') ?: '5432',
        'dbname' => getenv('DB_NAME') ?: 'messaging_db',
        'user' => getenv('DB_USER') ?: 'postgres',
        'password' => getenv('DB_PASSWORD') ?: 'secret',
    ],
    'jwt' => [
        'secret' => getenv('JWT_SECRET') ?: 'your-secret-key-change-this',
        'expiration' => (int)(getenv('JWT_EXPIRATION') ?: 3600),
    ],
    'app' => [
        'name' => 'Messaging Service',
        'env' => getenv('APP_ENV') ?: 'development',
        'debug' => filter_var(getenv('APP_DEBUG') ?: true, FILTER_VALIDATE_BOOLEAN),
    ],
];
