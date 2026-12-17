<?php
declare(strict_types=1);

namespace App\Models;

use DateTimeZone;

final class SleepRecord
{
    public function __construct(
        public int $id,
        public int $usuarioId,
        public string $inicioEm,
        public string $fimEm,
        public ?int $qualidade,
        public ?string $observacao
    ) {
    }

    public static function fromArray(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['usuario_id'],
            (string) $row['inicio_em'],
            (string) $row['fim_em'],
            $row['qualidade'] !== null ? (int) $row['qualidade'] : null,
            $row['observacao'] !== null ? (string) $row['observacao'] : null
        );
    }

    public function durationMinutes(): int
    {
        return duration_minutes($this->inicioEm, $this->fimEm);
    }

    public function toArray(DateTimeZone $timezone): array
    {
        $start = (new \DateTimeImmutable($this->inicioEm, new \DateTimeZone('UTC')))->setTimezone($timezone);
        $end = (new \DateTimeImmutable($this->fimEm, new \DateTimeZone('UTC')))->setTimezone($timezone);

        return [
            'id' => $this->id,
            'inicio_em' => $start->format(\DateTimeInterface::ATOM),
            'fim_em' => $end->format(\DateTimeInterface::ATOM),
            'inicio_local' => $start->format('Y-m-d\TH:i'),
            'fim_local' => $end->format('Y-m-d\TH:i'),
            'duracao_minutos' => $this->durationMinutes(),
            'qualidade' => $this->qualidade,
            'observacao' => $this->observacao,
        ];
    }
}
