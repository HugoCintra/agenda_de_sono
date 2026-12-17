<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\SleepRecord;
use PDO;

final class RecordRepository
{
    public function __construct(private PDO $db)
    {
    }

    /** @return SleepRecord[] */
    public function list(int $userId, ?string $fromUtc, ?string $toUtc, int $limit, int $offset): array
    {
        $sql = 'SELECT * FROM registros_sono WHERE usuario_id = ?';
        $params = [$userId];
        if ($fromUtc !== null) {
            $sql .= ' AND inicio_em >= ?';
            $params[] = $fromUtc;
        }
        if ($toUtc !== null) {
            $sql .= ' AND inicio_em < ?';
            $params[] = $toUtc;
        }
        $sql .= ' ORDER BY inicio_em DESC LIMIT ? OFFSET ?';

        $statement = $this->db->prepare($sql);
        $index = 1;
        foreach ($params as $param) {
            $statement->bindValue($index++, $param);
        }
        $statement->bindValue($index++, $limit, PDO::PARAM_INT);
        $statement->bindValue($index, $offset, PDO::PARAM_INT);
        $statement->execute();

        return array_map(static fn (array $row): SleepRecord => SleepRecord::fromArray($row), $statement->fetchAll());
    }

    public function count(int $userId, ?string $fromUtc, ?string $toUtc): int
    {
        $sql = 'SELECT COUNT(*) FROM registros_sono WHERE usuario_id = ?';
        $params = [$userId];
        if ($fromUtc !== null) {
            $sql .= ' AND inicio_em >= ?';
            $params[] = $fromUtc;
        }
        if ($toUtc !== null) {
            $sql .= ' AND inicio_em < ?';
            $params[] = $toUtc;
        }
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return (int) $statement->fetchColumn();
    }

    public function find(int $userId, int $id): ?SleepRecord
    {
        $statement = $this->db->prepare(
            'SELECT * FROM registros_sono WHERE id = ? AND usuario_id = ? LIMIT 1'
        );
        $statement->execute([$id, $userId]);
        $row = $statement->fetch();
        return $row ? SleepRecord::fromArray($row) : null;
    }

    public function create(
        int $userId,
        string $startUtc,
        string $endUtc,
        ?int $quality,
        ?string $note
    ): int {
        $statement = $this->db->prepare(
            'INSERT INTO registros_sono (usuario_id, inicio_em, fim_em, qualidade, observacao)
             VALUES (?, ?, ?, ?, ?)'
        );
        $statement->execute([$userId, $startUtc, $endUtc, $quality, $note]);
        return (int) $this->db->lastInsertId();
    }

    public function update(
        int $userId,
        int $id,
        string $startUtc,
        string $endUtc,
        ?int $quality,
        ?string $note
    ): bool {
        $statement = $this->db->prepare(
            'UPDATE registros_sono
             SET inicio_em = ?, fim_em = ?, qualidade = ?, observacao = ?
             WHERE id = ? AND usuario_id = ?'
        );
        $statement->execute([$startUtc, $endUtc, $quality, $note, $id, $userId]);
        return $statement->rowCount() > 0;
    }

    public function delete(int $userId, int $id): bool
    {
        $statement = $this->db->prepare(
            'DELETE FROM registros_sono WHERE id = ? AND usuario_id = ?'
        );
        $statement->execute([$id, $userId]);
        return $statement->rowCount() > 0;
    }

    public function last(int $userId): ?SleepRecord
    {
        $statement = $this->db->prepare(
            'SELECT * FROM registros_sono WHERE usuario_id = ? ORDER BY inicio_em DESC LIMIT 1'
        );
        $statement->execute([$userId]);
        $row = $statement->fetch();
        return $row ? SleepRecord::fromArray($row) : null;
    }

    /** @return array{count:int, average_minutes:?float} */
    public function averageSince(int $userId, string $fromUtc): array
    {
        $statement = $this->db->prepare(
            'SELECT COUNT(*) AS total,
                    AVG(TIMESTAMPDIFF(SECOND, inicio_em, fim_em)) AS media_segundos
             FROM registros_sono
             WHERE usuario_id = ? AND inicio_em >= ?'
        );
        $statement->execute([$userId, $fromUtc]);
        $row = $statement->fetch() ?: ['total' => 0, 'media_segundos' => null];
        return [
            'count' => (int) $row['total'],
            'average_minutes' => $row['media_segundos'] !== null
                ? ((float) $row['media_segundos']) / 60
                : null,
        ];
    }
}
