<?php
declare(strict_types=1);

namespace App\Models;

final class Recommendation
{
    public function __construct(
        public int $id,
        public string $titulo,
        public string $conteudo,
        public string $criadoEm,
        public string $atualizadoEm
    ) {
    }

    public static function fromArray(array $row): self
    {
        return new self(
            (int) $row['id'],
            (string) $row['titulo'],
            (string) $row['conteudo'],
            (string) ($row['criado_em'] ?? ''),
            (string) ($row['atualizado_em'] ?? '')
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'titulo' => $this->titulo,
            'conteudo' => $this->conteudo,
            'criado_em' => $this->criadoEm,
            'atualizado_em' => $this->atualizadoEm,
        ];
    }
}
