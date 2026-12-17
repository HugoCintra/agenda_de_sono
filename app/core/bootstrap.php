<?php
declare(strict_types=1);

use App\Core\AppException;
use App\Core\Auth;
use App\Core\Config;
use App\Core\Database;
use App\Core\Logger;
use App\Core\Request;
use App\Core\Response;

if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__, 2));
}

require __DIR__ . '/helpers.php';

spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) {
        return;
    }
    $relative = substr($class, 4);
    $parts = explode('\\', $relative);
    if ($parts === []) {
        return;
    }
    $first = strtolower(array_shift($parts));
    $file = APP_ROOT . '/app/' . $first . '/' . implode('/', $parts) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

Config::loadEnv(APP_ROOT . '/app/etc/.env');
Config::load(APP_ROOT . '/app/etc/config.php');

date_default_timezone_set((string) config('app.timezone', 'UTC'));
error_reporting(E_ALL);
ini_set('display_errors', '0');

set_exception_handler(static function (Throwable $exception): void {
    $isApi = str_starts_with(Request::path(), '/api');
    $status = 500;
    $message = 'Erro interno do servidor.';
    $errors = [];

    if ($exception instanceof AppException) {
        $status = $exception->status();
        $message = $exception->getMessage();
        $errors = $exception->errors();
        foreach ($exception->headers() as $header) {
            header($header);
        }
    } else {
        Logger::error('Exceção não tratada.', [
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'path' => Request::path(),
        ]);
    }

    if ($isApi) {
        Response::error($message, $errors, $status);
    }

    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    $safeMessage = e($status >= 500 ? 'Não foi possível concluir a operação.' : $message);
    echo '<!doctype html><html lang="pt-BR"><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>Agenda de Sono</title>'
        . '<body style="font-family:system-ui,sans-serif;max-width:640px;margin:10vh auto;padding:24px">'
        . '<h1>Agenda de Sono</h1><p>' . $safeMessage . '</p>'
        . '<p><a href="/">Voltar</a></p></body></html>';
    exit;
});

if (PHP_SAPI !== 'cli') {
    $sessionName = (string) config('security.session_name', 'agenda_sono_session');
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_name($sessionName);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: no-referrer');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
    if ($https) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }

    $corsOrigin = (string) config('security.cors_origin', '');
    $requestOrigin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($corsOrigin !== '' && $requestOrigin === $corsOrigin) {
        header('Access-Control-Allow-Origin: ' . $corsOrigin);
        header('Vary: Origin');
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Allow-Headers: Content-Type, X-CSRF-Token, X-Requested-With, Accept');
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    }

    if (Auth::check()) {
        try {
            $statement = Database::connection()->prepare(
                'SELECT id, nome, email, perfil, ativo, fuso_horario FROM usuarios WHERE id = ? LIMIT 1'
            );
            $statement->execute([Auth::id()]);
            $row = $statement->fetch();
            if (!$row || !(int) $row['ativo']) {
                Auth::logout();
            } else {
                Auth::setUser($row);
            }
        } catch (Throwable $exception) {
            Logger::error('Falha ao atualizar a sessão do usuário.', ['message' => $exception->getMessage()]);
        }
    }
}
