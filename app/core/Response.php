<?php
declare(strict_types=1);

namespace App\Core;

final class Response
{
    public static function json(
        bool $success,
        string $message,
        mixed $data = null,
        array $errors = [],
        int $status = 200
    ): never {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('X-Content-Type-Options: nosniff');
        echo json_encode_safe([
            'success' => $success,
            'message' => $message,
            'data' => $data ?? new \stdClass(),
            'errors' => $errors === [] ? new \stdClass() : $errors,
        ]);
        exit;
    }

    public static function success(string $message, mixed $data = null, int $status = 200): never
    {
        self::json(true, $message, $data, [], $status);
    }

    public static function error(string $message, array $errors = [], int $status = 400): never
    {
        self::json(false, $message, null, $errors, $status);
    }

    public static function noContent(): never
    {
        http_response_code(204);
        exit;
    }
}
