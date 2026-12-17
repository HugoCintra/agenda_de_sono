<?php
declare(strict_types=1);

namespace App\Models;

final class User
{
    public function __construct(
        public int $id,
        public string $nome,
        public string $email,
        public string $senhaHash,
        public string $perfil,
        public bool $ativo,
        public string $fusoHorario
    ) {
    }

    public static function fromArray(array $row): self
    {
        return new self(
            (int) $row['id'],
            (string) $row['nome'],
            (string) $row['email'],
            (string) $row['senha_hash'],
            (string) ($row['perfil'] ?? 'user'),
            (bool) ($row['ativo'] ?? true),
            (string) ($row['fuso_horario'] ?? 'America/Sao_Paulo')
        );
    }

    public function isAdmin(): bool
    {
        return $this->perfil === 'admin';
    }

    public function sessionData(): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'email' => $this->email,
            'perfil' => $this->perfil,
            'ativo' => $this->ativo ? 1 : 0,
            'fuso_horario' => $this->fusoHorario,
        ];
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'email' => $this->email,
            'perfil' => $this->perfil,
            'ativo' => $this->ativo,
            'fuso_horario' => $this->fusoHorario,
        ];
    }
}
