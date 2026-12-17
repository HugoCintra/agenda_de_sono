<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Core\Upload as UploadHandler;
use App\Core\Validator;
use App\Models\Upload;
use App\Repositories\AdminRepository;
use App\Repositories\RecommendationRepository;
use App\Repositories\UploadRepository;
use App\Repositories\UserRepository;

final class AdminService
{
    public function __construct(
        private AdminRepository $admin,
        private UserRepository $users,
        private RecommendationRepository $recommendations,
        private ?UploadRepository $uploads = null
    ) {
    }

    public function statistics(): array
    {
        return $this->admin->statistics();
    }

    public function users(array $query): array
    {
        $term = trim((string) ($query['q'] ?? ''));
        if (str_len($term) > 100) {
            throw new AppException('Pesquisa muito longa.', 422, ['q' => 'Máximo de 100 caracteres.']);
        }

        $page = max(1, (int) ($query['page'] ?? 1));
        $perPage = 20;
        $total = $this->users->countSearch($term);
        $items = $this->users->search($term, $perPage, ($page - 1) * $perPage);

        return [
            'items' => array_map(static fn (array $row): array => [
                'id' => (int) $row['id'],
                'nome' => (string) $row['nome'],
                'email' => (string) $row['email'],
                'perfil' => (string) $row['perfil'],
                'ativo' => (bool) $row['ativo'],
                'criado_em' => (string) $row['criado_em'],
            ], $items),
            'meta' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => $total > 0 ? (int) ceil($total / $perPage) : 0,
                'q' => $term,
            ],
        ];
    }

    public function deleteUser(int $actorId, int $id): void
    {
        if ($id < 1) {
            throw new AppException('Usuário inválido.', 422, ['id' => 'ID inválido.']);
        }
        if ($id === $actorId) {
            throw new AppException('Não é possível excluir a própria conta.', 422, ['id' => 'Conta atual.']);
        }

        if ($this->uploads !== null) {
            foreach ($this->uploads->allForUser($id) as $upload) {
                if ($upload instanceof Upload) {
                    UploadHandler::delete($upload->nomeArquivo, $upload->usuarioId);
                }
            }
        }

        if (!$this->users->deleteCommon($id)) {
            throw new AppException('Usuário não encontrado ou não pode ser excluído.', 404);
        }
    }

    public function recommendations(): array
    {
        return array_map(
            static fn ($recommendation): array => $recommendation->toArray(),
            $this->recommendations->all()
        );
    }

    public function saveRecommendation(?int $id, array $data): array
    {
        $validated = Validator::make($data)->validate([
            'titulo' => 'required|string|min:2|max:160',
            'conteudo' => 'required|string|min:2|max:5000',
        ]);

        $title = trim((string) $validated['titulo']);
        $body = trim((string) $validated['conteudo']);

        if ($id !== null) {
            if ($this->recommendations->find($id) === null) {
                throw new AppException('Recomendação não encontrada.', 404);
            }
            $this->recommendations->update($id, $title, $body);
            $saved = $this->recommendations->find($id);
        } else {
            $newId = $this->recommendations->create($title, $body);
            $saved = $this->recommendations->find($newId);
        }

        if ($saved === null) {
            throw new \RuntimeException('Recomendação não encontrada após salvar.');
        }
        return $saved->toArray();
    }

    public function deleteRecommendation(int $id): void
    {
        if (!$this->recommendations->delete($id)) {
            throw new AppException('Recomendação não encontrada.', 404);
        }
    }
}
