<?php
declare(strict_types=1);

namespace App\Core;

final class AppException extends \RuntimeException
{
    private int $status;
    private array $errors;
    private array $headers;

    public function __construct(string $message, int $status = 400, array $errors = [], array $headers = [])
    {
        parent::__construct($message);
        $this->status = $status;
        $this->errors = $errors;
        $this->headers = $headers;
    }

    public function status(): int
    {
        return $this->status;
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function headers(): array
    {
        return $this->headers;
    }
}
