<?php
declare(strict_types=1);

return [
    'app' => [
        'name' => getenv('APP_NAME') ?: 'Agenda de Sono',
        'env' => getenv('APP_ENV') ?: 'development',
        'debug' => (getenv('APP_DEBUG') ?: '0') === '1',
        'timezone' => 'UTC',
    ],
    'db' => [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'name' => getenv('DB_NAME') ?: 'agenda_sono',
        'user' => getenv('DB_USER') ?: 'root',
        'pass' => getenv('DB_PASS') ?: 'senha',
        'charset' => 'utf8mb4',
    ],
    'security' => [
        'session_name' => getenv('SESSION_NAME') ?: 'agenda_sono_session',
        'password_min' => 10,
        'login_max_attempts' => 5,
        'login_window_minutes' => 15,
        'upload_max_bytes' => 5242880,
        'upload_allowed' => [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf',
        ],
        'cors_origin' => getenv('CORS_ORIGIN') ?: '',
    ],
];
