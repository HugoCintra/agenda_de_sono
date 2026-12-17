<?php
declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    protected function requireAuth(): array
    {
        return Auth::requireAuth();
    }

    protected function requireAdmin(): array
    {
        return Auth::requireAdmin();
    }

    protected function validate(array $data, array $rules): array
    {
        return Validator::make($data)->validate($rules);
    }

    protected function input(): array
    {
        return Request::all();
    }

    protected function audit(?int $userId, string $action, ?string $entity = null, ?int $entityId = null, array $details = []): void
    {
        Logger::audit($userId, $action, $entity, $entityId, $details);
    }
}
