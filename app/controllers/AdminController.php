<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Response;
use App\Middleware\AdminMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Repositories\AdminRepository;
use App\Repositories\RecommendationRepository;
use App\Repositories\UploadRepository;
use App\Repositories\UserRepository;
use App\Services\AdminService;

final class AdminController extends Controller
{
    private AdminService $service;

    public function __construct()
    {
        $database = Database::connection();
        $this->service = new AdminService(
            new AdminRepository($database),
            new UserRepository($database),
            new RecommendationRepository($database),
            new UploadRepository($database)
        );
    }

    public function stats(): never
    {
        AdminMiddleware::handle();
        Response::success('OK', $this->service->statistics());
    }

    public function users(): never
    {
        AdminMiddleware::handle();
        Response::success('OK', $this->service->users($_GET));
    }

    public function deleteUser(array $params): never
    {
        CsrfMiddleware::handle();
        $admin = AdminMiddleware::handle();
        $id = (int) ($params['id'] ?? 0);
        $this->service->deleteUser((int) $admin['id'], $id);
        $this->audit((int) $admin['id'], 'admin.user.delete', 'usuario', $id);
        Response::success('Conta excluída.');
    }

    public function recommendations(): never
    {
        AdminMiddleware::handle();
        Response::success('OK', ['items' => $this->service->recommendations()]);
    }

    public function createRecommendation(): never
    {
        CsrfMiddleware::handle();
        $admin = AdminMiddleware::handle();
        $recommendation = $this->service->saveRecommendation(null, $this->input());
        $this->audit((int) $admin['id'], 'admin.recommendation.create', 'recomendacao', (int) $recommendation['id']);
        Response::success('Recomendação cadastrada.', $recommendation, 201);
    }

    public function updateRecommendation(array $params): never
    {
        CsrfMiddleware::handle();
        $admin = AdminMiddleware::handle();
        $id = (int) ($params['id'] ?? 0);
        $recommendation = $this->service->saveRecommendation($id, $this->input());
        $this->audit((int) $admin['id'], 'admin.recommendation.update', 'recomendacao', $id);
        Response::success('Recomendação atualizada.', $recommendation);
    }

    public function deleteRecommendation(array $params): never
    {
        CsrfMiddleware::handle();
        $admin = AdminMiddleware::handle();
        $id = (int) ($params['id'] ?? 0);
        $this->service->deleteRecommendation($id);
        $this->audit((int) $admin['id'], 'admin.recommendation.delete', 'recomendacao', $id);
        Response::success('Recomendação excluída.');
    }
}
