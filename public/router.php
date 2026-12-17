<?php
declare(strict_types=1);

// Router para o servidor embutido do PHP:
// php -S 127.0.0.1:8080 -t public public/router.php

$path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$path = is_string($path) ? $path : '/';

if (str_starts_with($path, '/views/') || $path === '/views') {
    http_response_code(404);
    require __DIR__ . '/index.php';
    exit;
}

$file = __DIR__ . $path;

if ($path !== '/' && is_file($file)) {
    return false;
}

require __DIR__ . '/index.php';
