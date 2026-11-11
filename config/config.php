<?php

declare(strict_types=1);

return [
    'app' => [
        'name' => 'CWeide',
        'environment' => getenv('CWEIDE_ENVIRONMENT') ?: 'production',
        'debug' => filter_var(
            getenv('CWEIDE_DEBUG') ?: 'false',
            FILTER_VALIDATE_BOOLEAN
        ),
    ],

    'auth' => [
        'username' => getenv('CWEIDE_AUTH_USERNAME') ?: '',
        'password_hash' => getenv('CWEIDE_AUTH_PASSWORD_HASH') ?: '',
    ],

    'database' => [
        'path' => __DIR__ . '/../database/CWeide.db',
    ],
];