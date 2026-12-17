<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Auth;

final class AdminMiddleware
{
    public static function handle(): array
    {
        return Auth::requireAdmin();
    }
}
