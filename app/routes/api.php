<?php
declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\AgendaController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\RecordController;
use App\Controllers\UploadController;
use App\Core\Router;

return static function (Router $router): void {
    // Autenticação
    $router->get('/api/auth/csrf', static fn (): mixed => (new AuthController())->csrf());
    $router->post('/api/auth/register', static fn (): mixed => (new AuthController())->register());
    $router->post('/api/auth/login', static fn (): mixed => (new AuthController())->login());
    $router->post('/api/auth/logout', static fn (): mixed => (new AuthController())->logout());
    $router->get('/api/auth/me', static fn (): mixed => (new AuthController())->me());
    $router->put('/api/auth/password', static fn (): mixed => (new AuthController())->changePassword());
    $router->get('/api/auth/export', static fn (): mixed => (new AuthController())->export());
    $router->delete('/api/auth/account', static fn (): mixed => (new AuthController())->deleteAccount());

    // Dashboard
    $router->get('/api/dashboard', static fn (): mixed => (new DashboardController())->show());

    // Agenda e planejamentos
    $router->get('/api/agenda', static fn (): mixed => (new AgendaController())->agenda());
    $router->get('/api/plans', static fn (): mixed => (new AgendaController())->plans());
    $router->post('/api/plans', static fn (): mixed => (new AgendaController())->createPlan());
    $router->delete('/api/plans/{id}', static fn (array $params): mixed => (new AgendaController())->deletePlan($params));
    $router->put('/api/exceptions/{date}', static fn (array $params): mixed => (new AgendaController())->saveException($params));
    $router->delete('/api/exceptions/{date}', static fn (array $params): mixed => (new AgendaController())->deleteException($params));

    // Registros de sono
    $router->get('/api/records', static fn (): mixed => (new RecordController())->index());
    $router->post('/api/records', static fn (): mixed => (new RecordController())->create());
    $router->put('/api/records/{id}', static fn (array $params): mixed => (new RecordController())->update($params));
    $router->delete('/api/records/{id}', static fn (array $params): mixed => (new RecordController())->delete($params));

    // Administração
    $router->get('/api/admin/stats', static fn (): mixed => (new AdminController())->stats());
    $router->get('/api/admin/users', static fn (): mixed => (new AdminController())->users());
    $router->delete('/api/admin/users/{id}', static fn (array $params): mixed => (new AdminController())->deleteUser($params));
    $router->get('/api/admin/recommendations', static fn (): mixed => (new AdminController())->recommendations());
    $router->post('/api/admin/recommendations', static fn (): mixed => (new AdminController())->createRecommendation());
    $router->put('/api/admin/recommendations/{id}', static fn (array $params): mixed => (new AdminController())->updateRecommendation($params));
    $router->delete('/api/admin/recommendations/{id}', static fn (array $params): mixed => (new AdminController())->deleteRecommendation($params));

    // Uploads protegidos
    $router->get('/api/uploads', static fn (): mixed => (new UploadController())->index());
    $router->post('/api/uploads', static fn (): mixed => (new UploadController())->store());
    $router->get('/api/uploads/{id}', static fn (array $params): mixed => (new UploadController())->download($params));
    $router->delete('/api/uploads/{id}', static fn (array $params): mixed => (new UploadController())->delete($params));
};
