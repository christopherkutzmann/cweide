<?php

declare(strict_types=1);

return [
    'app' => [
        'name' => 'cweide',
        'environment' => getenv('CWEIDE_ENVIRONMENT') ?: 'production',
        'debug' => filter_var(
            getenv('CWEIDE_DEBUG') ?: 'false',
            FILTER_VALIDATE_BOOLEAN
        ),
    ],

    'auth' => [
        'username' => getenv('CWEIDE_AUTH_USERNAME') ?: 'admin',
        'password_hash' => getenv('CWEIDE_AUTH_PASSWORD_HASH') ?: '',
    ],

    'api' => [
        'token' => getenv('CWEIDE_API_TOKEN') ?: '',
    ],

    'database' => [
        'path' => getenv('CWEIDE_DATABASE_PATH')
            ?: dirname(__DIR__) . '/database/cweide.db',

        'backup_directory' => getenv('CWEIDE_BACKUP_DIRECTORY')
            ?: dirname(__DIR__) . '/storage/backups',
    ],
];
