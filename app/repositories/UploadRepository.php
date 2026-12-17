<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\Upload;
use PDO;

final class UploadRepository
{
    public function __construct(private PDO $db)
    {
    }

    public function create(
        int $userId,
        string $originalName,
        string $storedName,
        string $mime,
        int $size
    ): int {
        $statement = $this->db->prepare(
            'INSERT INTO uploads (usuario_id, nome_original, nome_arquivo, mime, tamanho)
             VALUES (?, ?, ?, ?, ?)'
        );
        $statement->execute([$userId, $originalName, $storedName, $mime, $size]);
        return (int) $this->db->lastInsertId();
    }

    /** @return Upload[] */
    public function allForUser(int $userId): array
    {
        $statement = $this->db->prepare(
            'SELECT * FROM uploads WHERE usuario_id = ? ORDER BY criado_em DESC, id DESC'
        );
        $statement->execute([$userId]);
        return array_map(static fn (array $row): Upload => Upload::fromArray($row), $statement->fetchAll());
    }

    public function find(int $id): ?Upload
    {
        $statement = $this->db->prepare('SELECT * FROM uploads WHERE id = ? LIMIT 1');
        $statement->execute([$id]);
        $row = $statement->fetch();
        return $row ? Upload::fromArray($row) : null;
    }

    public function delete(int $id): bool
    {
        $statement = $this->db->prepare('DELETE FROM uploads WHERE id = ?');
        $statement->execute([$id]);
        return $statement->rowCount() > 0;
    }
}
