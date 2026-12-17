<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class ExceptionRepository
{
    public function __construct(private PDO $db)
    {
    }

    public function forDate(int $userId, string $date): ?array
    {
        $statement = $this->db->prepare(
            'SELECT * FROM excecoes_agenda WHERE usuario_id = ? AND data_inicio = ? LIMIT 1'
        );
        $statement->execute([$userId, $date]);
        $row = $statement->fetch();
        return $row ?: null;
    }

    public function save(int $userId, string $date, bool $cancel, ?string $bed, ?string $wake): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO excecoes_agenda (usuario_id, data_inicio, cancelada, hora_dormir, hora_acordar)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE cancelada = VALUES(cancelada), hora_dormir = VALUES(hora_dormir), hora_acordar = VALUES(hora_acordar)'
        );
        $statement->execute([$userId, $date, $cancel ? 1 : 0, $bed, $wake]);
    }

    public function delete(int $userId, string $date): bool
    {
        $statement = $this->db->prepare(
            'DELETE FROM excecoes_agenda WHERE usuario_id = ? AND data_inicio = ?'
        );
        $statement->execute([$userId, $date]);
        return $statement->rowCount() > 0;
    }
}
