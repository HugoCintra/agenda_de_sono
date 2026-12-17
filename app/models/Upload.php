<?php
declare(strict_types=1);

namespace App\Models;

final class Upload
{
    public function __construct(
        public int $id,
        public int $usuarioId,
        public string $nomeOriginal,
        public string $nomeArquivo,
        public string $mime,
        public int $tamanho
    ) {
    }

    public static function fromArray(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['usuario_id'],
            (string) $row['nome_original'],
            (string) $row['nome_arquivo'],
            (string) $row['mime'],
            (int) $row['tamanho']
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'nome_original' => $this->nomeOriginal,
            'mime' => $this->mime,
            'tamanho' => $this->tamanho,
            'download_url' => '/api/uploads/' . $this->id,
        ];
    }
}
