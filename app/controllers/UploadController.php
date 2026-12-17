<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Upload as UploadHandler;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Models\Upload;
use App\Repositories\UploadRepository;
use App\Services\UploadService;

final class UploadController extends Controller
{
    private UploadService $service;

    public function __construct()
    {
        $this->service = new UploadService(new UploadRepository(Database::connection()));
    }

    public function index(): never
    {
        $user = AuthMiddleware::handle();
        Response::success('OK', ['items' => $this->service->list($user)]);
    }

    public function store(): never
    {
        CsrfMiddleware::handle();
        $user = AuthMiddleware::handle();
        $upload = $this->service->store($user, Request::file('file'));
        $this->audit((int) $user['id'], 'upload.create', 'upload', (int) $upload['id']);
        Response::success('Arquivo enviado.', $upload, 201);
    }

    public function download(array $params): never
    {
        $user = AuthMiddleware::handle();
        $upload = $this->service->findForUser($user, (int) ($params['id'] ?? 0));
        UploadHandler::send($this->uploadArray($upload));
    }

    public function delete(array $params): never
    {
        CsrfMiddleware::handle();
        $user = AuthMiddleware::handle();
        $id = (int) ($params['id'] ?? 0);
        $this->service->delete($user, $id);
        $this->audit((int) $user['id'], 'upload.delete', 'upload', $id);
        Response::success('Arquivo removido.');
    }

    private function uploadArray(Upload $upload): array
    {
        return [
            'usuario_id' => $upload->usuarioId,
            'nome_arquivo' => $upload->nomeArquivo,
            'nome_original' => $upload->nomeOriginal,
            'mime' => $upload->mime,
        ];
    }
}
