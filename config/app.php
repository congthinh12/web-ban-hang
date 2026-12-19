<?php

declare(strict_types=1);

return [
    'name' => $_ENV['APP_NAME'] ?? 'Aura Store',
    'env' => $_ENV['APP_ENV'] ?? 'production',
    'debug' => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN),
    'url' => rtrim((string) ($_ENV['APP_URL'] ?? 'http://localhost:8000'), '/'),
    'session_name' => $_ENV['SESSION_NAME'] ?? 'aura_store_session',
    'session_lifetime' => (int) ($_ENV['SESSION_LIFETIME'] ?? 7200),
];
