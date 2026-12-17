<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;

require dirname(__DIR__) . '/app/core/bootstrap.php';

$method = Request::method();
$path = Request::path();

if ($method === 'OPTIONS') {
    Response::noContent();
}

if ($path === '/api' || str_starts_with($path, '/api/')) {
    $router = new Router();
    $registerRoutes = require app_path('routes/api.php');
    $registerRoutes($router);
    $router->dispatch($method, $path);
    exit;
}

$pages = [
    '/login' => 'login.html',
    '/register' => 'register.html',
    '/dashboard' => 'dashboard.html',
    '/agenda' => 'agenda.html',
    '/record' => 'record.html',
    '/history' => 'history.html',
    '/profile' => 'profile.html',
    '/admin' => 'admin.html',
    '/admin/users' => 'admin-users.html',
    '/admin-users' => 'admin-users.html',
];

if ($path === '/') {
    redirect(Auth::check() ? '/dashboard' : '/login');
}

if (isset($pages[$path])) {
    $publicPages = ['/login', '/register'];
    if (!in_array($path, $publicPages, true) && !Auth::check()) {
        redirect('/login');
    }
    if (in_array($path, ['/admin', '/admin/users', '/admin-users'], true) && !Auth::isAdmin()) {
        redirect('/dashboard');
    }
    if (in_array($path, $publicPages, true) && Auth::check()) {
        redirect('/dashboard');
    }
    $file = public_path('views/' . $pages[$path]);
    if (is_file($file)) {
        header('Content-Type: text/html; charset=utf-8');
        readfile($file);
        exit;
    }
}

http_response_code(404);
header('Content-Type: text/html; charset=utf-8');
$login = Auth::check() ? '/dashboard' : '/login';
echo '<!doctype html><html lang="pt-BR"><meta charset="utf-8">'
    . '<meta name="viewport" content="width=device-width, initial-scale=1">'
    . '<title>Página não encontrada — Agenda de Sono</title>'
    . '<body style="font-family:system-ui,sans-serif;max-width:640px;margin:10vh auto;padding:24px">'
    . '<h1>Página não encontrada</h1><p>O endereço informado não existe.</p>'
    . '<p><a href="' . e($login) . '">Voltar</a></p></body></html>';
