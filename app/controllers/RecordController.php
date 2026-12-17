<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Repositories\RecordRepository;
use App\Services\RecordService;

final class RecordController extends Controller
{
    private RecordService $service;

    public function __construct()
    {
        $this->service = new RecordService(new RecordRepository(Database::connection()));
    }

    public function index(): never
    {
        $user = AuthMiddleware::handle();
        Response::success('OK', $this->service->list($user, $_GET));
    }

    public function create(): never
    {
        CsrfMiddleware::handle();
        $user = AuthMiddleware::handle();
        $record = $this->service->create($user, $this->input());
        $this->audit((int) $user['id'], 'record.create', 'registro', (int) $record['id']);
        Response::success('Registro salvo.', $record, 201);
    }

    public function update(array $params): never
    {
        CsrfMiddleware::handle();
        $user = AuthMiddleware::handle();
        $id = (int) ($params['id'] ?? 0);
        $record = $this->service->update($user, $id, $this->input());
        $this->audit((int) $user['id'], 'record.update', 'registro', $id);
        Response::success('Registro atualizado.', $record);
    }

    public function delete(array $params): never
    {
        CsrfMiddleware::handle();
        $user = AuthMiddleware::handle();
        $id = (int) ($params['id'] ?? 0);
        $this->service->delete($user, $id);
        $this->audit((int) $user['id'], 'record.delete', 'registro', $id);
        Response::success('Registro removido.');
    }
}
