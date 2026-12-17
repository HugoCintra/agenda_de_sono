<?php
declare(strict_types=1);

namespace App\Core;

final class Auth
{
    private static ?array $user = null;

    public static function check(): bool
    {
        return isset($_SESSION['user']['id']);
    }

    public static function user(): ?array
    {
        if (self::$user !== null) {
            return self::$user;
        }
        if (!self::check()) {
            return null;
        }
        return $_SESSION['user'];
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user ? (int) $user['id'] : null;
    }

    public static function isAdmin(): bool
    {
        return (self::user()['perfil'] ?? '') === 'admin';
    }

    public static function setUser(array $user): void
    {
        self::$user = [
            'id' => (int) $user['id'],
            'nome' => (string) $user['nome'],
            'email' => (string) $user['email'],
            'perfil' => (string) $user['perfil'],
            'ativo' => (int) ($user['ativo'] ?? 1),
            'fuso_horario' => (string) ($user['fuso_horario'] ?? 'America/Sao_Paulo'),
        ];
        $_SESSION['user'] = self::$user;
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);
        self::$user = null;
        self::setUser($user);
        Csrf::rotate();
    }

    public static function logout(): void
    {
        self::$user = null;
        session_regenerate_id(true);
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }
        session_destroy();
    }

    public static function requireAuth(): array
    {
        $user = self::user();
        if ($user === null) {
            throw new AppException('Não autenticado.', 401, ['auth' => 'required']);
        }
        if (($user['ativo'] ?? 1) !== 1) {
            self::logout();
            throw new AppException('Conta inativa.', 403, ['auth' => 'inactive']);
        }
        return $user;
    }

    public static function requireAdmin(): array
    {
        $user = self::requireAuth();
        if (($user['perfil'] ?? '') !== 'admin') {
            throw new AppException('Acesso não autorizado.', 403, ['auth' => 'forbidden']);
        }
        return $user;
    }
}
