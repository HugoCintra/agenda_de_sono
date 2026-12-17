<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class AdminRepository
{
    public function __construct(private PDO $db)
    {
    }

    /** @return array{usuarios:int, registros:int, media_horas:?float} */
    public function statistics(): array
    {
        $row = $this->db->query(
            'SELECT
                (SELECT COUNT(*) FROM usuarios) AS usuarios,
                (SELECT COUNT(*) FROM registros_sono) AS registros,
                (SELECT AVG(TIMESTAMPDIFF(SECOND, inicio_em, fim_em)) / 3600 FROM registros_sono) AS media_horas'
        )->fetch() ?: [];

        return [
            'usuarios' => (int) ($row['usuarios'] ?? 0),
            'registros' => (int) ($row['registros'] ?? 0),
            'media_horas' => $row['media_horas'] !== null ? (float) $row['media_horas'] : null,
        ];
    }
}
