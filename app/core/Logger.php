<?php
declare(strict_types=1);

namespace App\Core;

final class Logger
{
    public static function log(string $level, string $message, array $context = []): void
    {
        $directory = app_path('etc/logs');
        if (!is_dir($directory)) {
            @mkdir($directory, 0770, true);
        }
        $line = json_encode_safe([
            'at' => now_utc(),
            'level' => strtoupper($level),
            'message' => $message,
            'context' => $context,
        ]);
        @file_put_contents(
            $directory . '/app-' . gmdate('Y-m-d') . '.log',
            $line . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );
    }

    public static function error(string $message, array $context = []): void
    {
        self::log('error', $message, $context);
    }

    public static function audit(
        ?int $userId,
        string $action,
        ?string $entity = null,
        ?int $entityId = null,
        array $details = []
    ): void {
        try {
            $statement = Database::connection()->prepare(
                'INSERT INTO logs_auditoria (usuario_id, acao, entidade, entidade_id, detalhes, ip, user_agent)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $statement->execute([
                $userId,
                substr($action, 0, 80),
                $entity !== null ? substr($entity, 0, 80) : null,
                $entityId,
                $details === [] ? null : json_encode_safe($details),
                Request::ip(),
                Request::userAgent(),
            ]);
        } catch (\Throwable $exception) {
            self::error('Falha ao registrar auditoria.', [
                'action' => $action,
                'exception' => $exception->getMessage(),
            ]);
        }
    }
}
