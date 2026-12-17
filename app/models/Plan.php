<?php
declare(strict_types=1);

namespace App\Models;

final class Plan
{
    /** @param int[] $dias */
    public function __construct(
        public int $id,
        public int $usuarioId,
        public string $horaDormir,
        public string $horaAcordar,
        public string $validoDesde,
        public ?string $validoAte,
        public bool $ativo,
        public array $dias = []
    ) {
    }

    public static function fromArray(array $row): self
    {
        $days = [];
        if (isset($row['dias']) && is_string($row['dias']) && $row['dias'] !== '') {
            $days = array_map('intval', explode(',', $row['dias']));
        } elseif (isset($row['dia_semana'])) {
            $days = [(int) $row['dia_semana']];
        }
        sort($days);

        return new self(
            (int) $row['id'],
            (int) $row['usuario_id'],
            (string) $row['hora_dormir'],
            (string) $row['hora_acordar'],
            (string) $row['valido_desde'],
            $row['valido_ate'] !== null ? (string) $row['valido_ate'] : null,
            (bool) ($row['ativo'] ?? true),
            $days
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'hora_dormir' => substr($this->horaDormir, 0, 5),
            'hora_acordar' => substr($this->horaAcordar, 0, 5),
            'dias' => $this->dias,
            'valido_desde' => $this->validoDesde,
            'valido_ate' => $this->validoAte,
            'ativo' => $this->ativo,
        ];
    }
}
