<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Response;
use App\Middleware\AuthMiddleware;
use App\Repositories\ExceptionRepository;
use App\Repositories\PlanRepository;
use App\Repositories\RecommendationRepository;
use App\Repositories\RecordRepository;
use App\Services\DashboardService;

final class DashboardController extends Controller
{
    private DashboardService $service;

    public function __construct()
    {
        $database = Database::connection();
        $this->service = new DashboardService(
            new PlanRepository($database),
            new ExceptionRepository($database),
            new RecordRepository($database),
            new RecommendationRepository($database)
        );
    }

    public function show(): never
    {
        $user = AuthMiddleware::handle();
        Response::success('OK', $this->service->build($user));
    }
}
