<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\User;
use PDO;

final class UserRepository
{
    public function __construct(private PDO $db)
    {
    }

    public function findByEmail(string $email): ?User
    {
        $statement = $this->db->prepare('SELECT * FROM usuarios WHERE email = ? LIMIT 1');
        $statement->execute([$email]);
        $row = $statement->fetch();
        return $row ? User::fromArray($row) : null;
    }

    public function findById(int $id): ?User
    {
        $statement = $this->db->prepare('SELECT * FROM usuarios WHERE id = ? LIMIT 1');
        $statement->execute([$id]);
        $row = $statement->fetch();
        return $row ? User::fromArray($row) : null;
    }

    public function create(string $name, string $email, string $hash, string $timezone): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO usuarios (nome, email, senha_hash, fuso_horario) VALUES (?, ?, ?, ?)'
        );
        $statement->execute([$name, $email, $hash, $timezone]);
        return (int) $this->db->lastInsertId();
    }

    public function updatePassword(int $id, string $hash): void
    {
        $statement = $this->db->prepare('UPDATE usuarios SET senha_hash = ? WHERE id = ?');
        $statement->execute([$hash, $id]);
    }

    public function search(string $term, int $limit, int $offset): array
    {
        $like = '%' . $term . '%';
        $statement = $this->db->prepare(
            'SELECT id, nome, email, perfil, ativo, criado_em
             FROM usuarios
             WHERE nome LIKE ? OR email LIKE ?
             ORDER BY criado_em DESC
             LIMIT ? OFFSET ?'
        );
        $statement->bindValue(1, $like);
        $statement->bindValue(2, $like);
        $statement->bindValue(3, $limit, PDO::PARAM_INT);
        $statement->bindValue(4, $offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    public function countSearch(string $term): int
    {
        $like = '%' . $term . '%';
        $statement = $this->db->prepare(
            'SELECT COUNT(*) FROM usuarios WHERE nome LIKE ? OR email LIKE ?'
        );
        $statement->execute([$like, $like]);
        return (int) $statement->fetchColumn();
    }

    public function deleteCommon(int $id): bool
    {
        $statement = $this->db->prepare("DELETE FROM usuarios WHERE id = ? AND perfil = 'user'");
        $statement->execute([$id]);
        return $statement->rowCount() > 0;
    }

    public function deleteById(int $id): bool
    {
        $statement = $this->db->prepare('DELETE FROM usuarios WHERE id = ?');
        $statement->execute([$id]);
        return $statement->rowCount() > 0;
    }
}
