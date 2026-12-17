<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Core\Upload as UploadHandler;
use App\Models\Upload;
use App\Repositories\UploadRepository;

final class UploadService
{
    public function __construct(private UploadRepository $uploads)
    {
    }

    public function store(array $user, ?array $file): array
    {
        if ($file === null) {
            throw new AppException('Envie um arquivo no campo "file".', 422, ['file' => 'Arquivo obrigatório.']);
        }

        $stored = UploadHandler::store($file, (int) $user['id']);
        $id = $this->uploads->create(
            (int) $user['id'],
            $stored['nome_original'],
            $stored['nome_arquivo'],
            $stored['mime'],
            $stored['tamanho']
        );
        $upload = $this->uploads->find($id);
        if ($upload === null) {
            throw new \RuntimeException('Upload não encontrado após o registro.');
        }
        return $upload->toArray();
    }

    public function list(array $user): array
    {
        return array_map(
            static fn (Upload $upload): array => $upload->toArray(),
            $this->uploads->allForUser((int) $user['id'])
        );
    }

    public function findForUser(array $user, int $id): Upload
    {
        $upload = $this->uploads->find($id);
        if ($upload === null) {
            throw new AppException('Arquivo não encontrado.', 404);
        }
        $isOwner = $upload->usuarioId === (int) $user['id'];
        $isAdmin = ($user['perfil'] ?? '') === 'admin';
        if (!$isOwner && !$isAdmin) {
            throw new AppException('Acesso não autorizado.', 403);
        }
        return $upload;
    }

    public function delete(array $user, int $id): void
    {
        $upload = $this->findForUser($user, $id);
        UploadHandler::delete($upload->nomeArquivo, $upload->usuarioId);
        $this->uploads->delete($upload->id);
    }
}
