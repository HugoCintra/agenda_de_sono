<?php
declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    public static function token(): string
    {
        if (!isset($_SESSION['_csrf']) || !is_string($_SESSION['_csrf']) || strlen($_SESSION['_csrf']) < 64) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function rotate(): void
    {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    public static function validate(): void
    {
        $token = Request::header('X-CSRF-Token');
        if ($token === null) {
            $bodyToken = Request::input('_csrf');
            $token = is_string($bodyToken) ? $bodyToken : null;
        }
        $expected = self::token();
        if (!is_string($token) || !hash_equals($expected, $token)) {
            throw new AppException(
                'A sessão expirou. Atualize a página e tente novamente.',
                419,
                ['csrf' => 'invalid']
            );
        }
    }
}
