<?php
declare(strict_types=1);

namespace App\Core;

final class Request
{
    private static ?array $body = null;

    public static function method(): string
    {
        return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    }

    public static function path(): string
    {
        $uri = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        $path = is_string($uri) && $uri !== '' ? $uri : '/';
        $path = '/' . trim($path, '/');
        return $path === '/' ? '/' : rtrim($path, '/');
    }

    public static function all(): array
    {
        if (self::$body !== null) {
            return self::$body;
        }

        $contentType = strtolower(self::header('Content-Type') ?? '');
        $method = self::method();

        if (str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input');
            if ($raw === false || trim($raw) === '') {
                self::$body = [];
                return self::$body;
            }
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                throw new AppException('JSON inválido.', 400, ['body' => 'Envie um objeto JSON válido.']);
            }
            self::$body = $decoded;
            return self::$body;
        }

        if ($method === 'POST') {
            self::$body = $_POST;
            return self::$body;
        }

        if (in_array($method, ['PUT', 'PATCH', 'DELETE'], true)) {
            $raw = file_get_contents('php://input');
            $parsed = [];
            if (is_string($raw) && $raw !== '') {
                parse_str($raw, $parsed);
            }
            self::$body = $parsed ?: $_POST;
            return self::$body;
        }

        self::$body = $_GET;
        return self::$body;
    }

    public static function input(string $key, mixed $default = null): mixed
    {
        $body = self::all();
        return array_key_exists($key, $body) ? $body[$key] : $default;
    }

    public static function has(string $key): bool
    {
        return array_key_exists($key, self::all());
    }

    public static function query(string $key, mixed $default = null): mixed
    {
        return array_key_exists($key, $_GET) ? $_GET[$key] : $default;
    }

    public static function header(string $name): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        if (isset($_SERVER[$key])) {
            return (string) $_SERVER[$key];
        }
        if (strcasecmp($name, 'Content-Type') === 0 && isset($_SERVER['CONTENT_TYPE'])) {
            return (string) $_SERVER['CONTENT_TYPE'];
        }
        return null;
    }

    public static function file(string $key): ?array
    {
        return isset($_FILES[$key]) && is_array($_FILES[$key]) ? $_FILES[$key] : null;
    }

    public static function ip(): string
    {
        return client_ip();
    }

    public static function userAgent(): string
    {
        return user_agent();
    }
}
