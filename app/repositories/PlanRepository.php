<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\Plan;
use PDO;

final class PlanRepository
{
    public function __construct(private PDO $db)
    {
    }

    /** @return Plan[] */
    public function allForUser(int $userId): array
    {
        $statement = $this->db->prepare(
            "SELECT p.*, GROUP_CONCAT(d.dia_semana ORDER BY d.dia_semana) AS dias
             FROM planejamentos_sono p
             LEFT JOIN planejamentos_dias d ON d.planejamento_id = p.id
             WHERE p.usuario_id = ? AND p.ativo = 1
             GROUP BY p.id
             ORDER BY p.valido_desde DESC, p.id DESC"
        );
        $statement->execute([$userId]);
        return array_map(static fn (array $row): Plan => Plan::fromArray($row), $statement->fetchAll());
    }

    public function findById(int $userId, int $id): ?Plan
    {
        $statement = $this->db->prepare(
            "SELECT p.*, GROUP_CONCAT(d.dia_semana ORDER BY d.dia_semana) AS dias
             FROM planejamentos_sono p
             LEFT JOIN planejamentos_dias d ON d.planejamento_id = p.id
             WHERE p.id = ? AND p.usuario_id = ?
             GROUP BY p.id
             LIMIT 1"
        );
        $statement->execute([$id, $userId]);
        $row = $statement->fetch();
        return $row ? Plan::fromArray($row) : null;
    }

    public function create(
        int $userId,
        string $bed,
        string $wake,
        array $days,
        string $validFrom,
        ?string $validTo
    ): int {
        $this->db->beginTransaction();
        try {
            $statement = $this->db->prepare(
                'INSERT INTO planejamentos_sono (usuario_id, hora_dormir, hora_acordar, valido_desde, valido_ate)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $statement->execute([$userId, $bed, $wake, $validFrom, $validTo]);
            $planId = (int) $this->db->lastInsertId();

            $dayStatement = $this->db->prepare(
                'INSERT INTO planejamentos_dias (planejamento_id, dia_semana) VALUES (?, ?)'
            );
            foreach (array_values(array_unique(array_map('intval', $days))) as $day) {
                $dayStatement->execute([$planId, $day]);
            }

            $this->db->commit();
            return $planId;
        } catch (\Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }

    public function delete(int $userId, int $id): bool
    {
        $statement = $this->db->prepare(
            'DELETE FROM planejamentos_sono WHERE id = ? AND usuario_id = ?'
        );
        $statement->execute([$id, $userId]);
        return $statement->rowCount() > 0;
    }

    public function forDate(int $userId, string $date, int $weekday): ?array
    {
        $statement = $this->db->prepare(
            'SELECT p.hora_dormir, p.hora_acordar
             FROM planejamentos_sono p
             INNER JOIN planejamentos_dias d ON d.planejamento_id = p.id
             WHERE p.usuario_id = ?
               AND p.ativo = 1
               AND p.valido_desde <= ?
               AND (p.valido_ate IS NULL OR p.valido_ate >= ?)
               AND d.dia_semana = ?
             ORDER BY p.valido_desde DESC, p.id DESC
             LIMIT 1'
        );
        $statement->execute([$userId, $date, $date, $weekday]);
        $row = $statement->fetch();
        return $row ?: null;
    }
}
