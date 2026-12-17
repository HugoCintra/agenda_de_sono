<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class LoginAttemptRepository
{
    public function __construct(private PDO $db)
    {
    }

    public function countFailures(string $email, string $ip, string $sinceUtc): int
    {
        $statement = $this->db->prepare(
            'SELECT COUNT(*) FROM tentativas_login
             WHERE email = ? AND ip = ? AND sucesso = 0 AND criado_em >= ?'
        );
        $statement->execute([$email, $ip, $sinceUtc]);
        return (int) $statement->fetchColumn();
    }

    public function record(string $email, string $ip, bool $success): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO tentativas_login (email, ip, sucesso) VALUES (?, ?, ?)'
        );
        $statement->execute([$email, $ip, $success ? 1 : 0]);
    }

    public function clear(string $email, string $ip): void
    {
        $statement = $this->db->prepare(
            'DELETE FROM tentativas_login WHERE email = ? AND ip = ? AND sucesso = 0'
        );
        $statement->execute([$email, $ip]);
    }

    public function prune(string $beforeUtc): void
    {
        $statement = $this->db->prepare('DELETE FROM tentativas_login WHERE criado_em < ?');
        $statement->execute([$beforeUtc]);
    }
}
