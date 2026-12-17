<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Models\User;
use App\Repositories\LoginAttemptRepository;
use App\Repositories\PlanRepository;
use App\Repositories\RecordRepository;
use App\Repositories\UploadRepository;
use App\Repositories\UserRepository;
use App\Services\AuthService;

final class AuthController extends Controller
{
    private UserRepository $users;
    private AuthService $service;

    public function __construct()
    {
        $database = Database::connection();
        $this->users = new UserRepository($database);
        $this->service = new AuthService(
            $this->users,
            new LoginAttemptRepository($database),
            new PlanRepository($database),
            new RecordRepository($database),
            new UploadRepository($database)
        );
    }

    public function csrf(): never
    {
        Response::success('Token gerado.', ['csrf_token' => Csrf::token()]);
    }

    public function register(): never
    {
        CsrfMiddleware::handle();
        $user = $this->service->register($this->input());
        $this->audit($user->id, 'auth.register', 'usuario', $user->id);
        Response::success('Conta criada com sucesso.', ['user' => $user->toArray()], 201);
    }

    public function login(): never
    {
        CsrfMiddleware::handle();
        $data = $this->validate($this->input(), [
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = $this->service->login((string) $data['email'], (string) $data['password']);
        $this->audit($user->id, 'auth.login', 'usuario', $user->id);

        Response::success('Login realizado com sucesso.', [
            'user' => $user->toArray(),
            'csrf_token' => Csrf::token(),
        ]);
    }

    public function logout(): never
    {
        CsrfMiddleware::handle();
        $user = AuthMiddleware::handle();
        $this->audit((int) $user['id'], 'auth.logout', 'usuario', (int) $user['id']);
        Auth::logout();
        Response::success('Sessão encerrada.');
    }

    public function me(): never
    {
        $user = AuthMiddleware::handle();
        Response::success('OK', ['user' => $user]);
    }

    public function changePassword(): never
    {
        CsrfMiddleware::handle();
        $session = AuthMiddleware::handle();
        $user = $this->users->findById((int) $session['id']);
        if (!$user instanceof User) {
            Response::error('Usuário não encontrado.', [], 404);
        }

        $this->service->changePassword($user, $this->input());
        $this->audit($user->id, 'auth.password', 'usuario', $user->id);
        Response::success('Senha alterada com sucesso.', ['csrf_token' => Csrf::token()]);
    }

    public function export(): never
    {
        $session = AuthMiddleware::handle();
        $user = $this->users->findById((int) $session['id']);
        if (!$user instanceof User) {
            Response::error('Usuário não encontrado.', [], 404);
        }

        Response::success('Dados exportados.', $this->service->export($user));
    }

    public function deleteAccount(): never
    {
        CsrfMiddleware::handle();
        $session = AuthMiddleware::handle();
        $user = $this->users->findById((int) $session['id']);
        if (!$user instanceof User) {
            Response::error('Usuário não encontrado.', [], 404);
        }

        $this->service->deleteAccount($user, $this->input());
        $this->audit($user->id, 'auth.account.delete', 'usuario', $user->id);
        Response::success('Conta excluída. Seus dados foram removidos.');
    }
}
