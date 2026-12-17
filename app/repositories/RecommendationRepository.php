<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\Recommendation;
use PDO;

final class RecommendationRepository
{
    public function __construct(private PDO $db)
    {
    }

    /** @return Recommendation[] */
    public function all(): array
    {
        $statement = $this->db->query(
            'SELECT id, titulo, conteudo, criado_em, atualizado_em
             FROM recomendacoes
             ORDER BY atualizado_em DESC, id DESC'
        );
        return array_map(
            static fn (array $row): Recommendation => Recommendation::fromArray($row),
            $statement->fetchAll()
        );
    }

    public function find(int $id): ?Recommendation
    {
        $statement = $this->db->prepare(
            'SELECT id, titulo, conteudo, criado_em, atualizado_em FROM recomendacoes WHERE id = ? LIMIT 1'
        );
        $statement->execute([$id]);
        $row = $statement->fetch();
        return $row ? Recommendation::fromArray($row) : null;
    }

    public function create(string $title, string $body): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO recomendacoes (titulo, conteudo) VALUES (?, ?)'
        );
        $statement->execute([$title, $body]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $title, string $body): bool
    {
        $statement = $this->db->prepare(
            'UPDATE recomendacoes SET titulo = ?, conteudo = ? WHERE id = ?'
        );
        $statement->execute([$title, $body, $id]);
        return $statement->rowCount() > 0;
    }

    public function delete(int $id): bool
    {
        $statement = $this->db->prepare('DELETE FROM recomendacoes WHERE id = ?');
        $statement->execute([$id]);
        return $statement->rowCount() > 0;
    }
}
