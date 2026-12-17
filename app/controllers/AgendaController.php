<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Repositories\ExceptionRepository;
use App\Repositories\PlanRepository;
use App\Services\PlanService;

final class AgendaController extends Controller
{
    private PlanService $service;

    public function __construct()
    {
        $database = Database::connection();
        $plans = new PlanRepository($database);
        $this->service = new PlanService($plans, new ExceptionRepository($database));
    }

    public function agenda(): never
    {
        $user = AuthMiddleware::handle();
        $week = Request::query('week');
        Response::success('OK', $this->service->agenda($user, is_string($week) ? $week : null));
    }

    public function plans(): never
    {
        $user = AuthMiddleware::handle();
        Response::success('OK', ['items' => $this->service->list($user)]);
    }

    public function createPlan(): never
    {
        CsrfMiddleware::handle();
        $user = AuthMiddleware::handle();
        $plan = $this->service->create($user, $this->input());
        $this->audit((int) $user['id'], 'plan.create', 'planejamento', (int) $plan['id']);
        Response::success('Planejamento adicionado.', $plan, 201);
    }

    public function deletePlan(array $params): never
    {
        CsrfMiddleware::handle();
        $user = AuthMiddleware::handle();
        $id = (int) ($params['id'] ?? 0);
        $this->service->delete($user, $id);
        $this->audit((int) $user['id'], 'plan.delete', 'planejamento', $id);
        Response::success('Planejamento removido.');
    }

    public function saveException(array $params): never
    {
        CsrfMiddleware::handle();
        $user = AuthMiddleware::handle();
        $date = (string) ($params['date'] ?? '');
        $exception = $this->service->saveException($user, $date, $this->input());
        $this->audit((int) $user['id'], 'exception.save', 'excecao', null, ['data' => $date]);
        Response::success('Exceção salva.', $exception);
    }

    public function deleteException(array $params): never
    {
        CsrfMiddleware::handle();
        $user = AuthMiddleware::handle();
        $date = (string) ($params['date'] ?? '');
        $this->service->deleteException($user, $date);
        $this->audit((int) $user['id'], 'exception.delete', 'excecao', null, ['data' => $date]);
        Response::success('Exceção removida.');
    }
}
