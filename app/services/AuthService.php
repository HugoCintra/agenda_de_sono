<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Upload as UploadHandler;
use App\Core\Validator;
use App\Models\Upload;
use App\Models\User;
use App\Repositories\LoginAttemptRepository;
use App\Repositories\PlanRepository;
use App\Repositories\RecordRepository;
use App\Repositories\UploadRepository;
use App\Repositories\UserRepository;

final class AuthService
{
    public function __construct(
        private UserRepository $users,
        private LoginAttemptRepository $attempts,
        private ?PlanRepository $plans = null,
        private ?RecordRepository $records = null,
        private ?UploadRepository $uploads = null
    ) {
    }

    public function register(array $data): User
    {
        $validated = Validator::make($data)->validate([
            'nome' => 'required|string|min:2|max:120',
            'email' => 'required|email|max:190',
            'password' => 'required|string|min:10|max:200',
            'fuso_horario' => 'required|timezone',
        ]);

        $name = trim((string) $validated['nome']);
        $email = str_lower(trim((string) $validated['email']));
        $timezone = (string) $validated['fuso_horario'];

        if ($this->users->findByEmail($email) !== null) {
            throw new AppException('Este e-mail já está cadastrado.', 409, ['email' => 'E-mail em uso.']);
        }

        try {
            $id = $this->users->create(
                $name,
                $email,
                password_hash((string) $validated['password'], PASSWORD_DEFAULT),
                $timezone
            );
        } catch (\PDOException $exception) {
            if ((string) $exception->getCode() === '23000') {
                throw new AppException('Este e-mail já está cadastrado.', 409, ['email' => 'E-mail em uso.']);
            }
            throw $exception;
        }

        $user = $this->users->findById($id);
        if ($user === null) {
            throw new \RuntimeException('Usuário não encontrado após o cadastro.');
        }
        return $user;
    }

    public function login(string $email, string $password): User
    {
        $email = str_lower(trim($email));
        $ip = client_ip();
        $maxAttempts = (int) config('security.login_max_attempts', 5);
        $windowMinutes = (int) config('security.login_window_minutes', 15);
        $since = (new \DateTimeImmutable("-{$windowMinutes} minutes", new \DateTimeZone('UTC')))
            ->format('Y-m-d H:i:s');

        if ($this->attempts->countFailures($email, $ip, $since) >= $maxAttempts) {
            throw new AppException(
                'Muitas tentativas. Aguarde alguns minutos e tente novamente.',
                429,
                ['login' => 'rate_limited'],
                ['Retry-After: ' . ($windowMinutes * 60)]
            );
        }

        $user = $email !== '' ? $this->users->findByEmail($email) : null;
        $valid = $user !== null
            && $user->ativo
            && password_verify($password, $user->senhaHash);

        if (!$valid) {
            if ($email !== '') {
                $this->attempts->record($email, $ip, false);
            }
            throw new AppException('E-mail ou senha inválidos.', 401, ['credentials' => 'invalid']);
        }

        $this->attempts->clear($email, $ip);
        $this->attempts->record($email, $ip, true);
        $this->attempts->prune(
            (new \DateTimeImmutable('-7 days', new \DateTimeZone('UTC')))->format('Y-m-d H:i:s')
        );

        Auth::login($user->sessionData());
        return $user;
    }

    public function changePassword(User $user, array $data): void
    {
        $validated = Validator::make($data)->validate([
            'senha_atual' => 'required|string',
            'nova_senha' => 'required|string|min:10|max:200',
        ]);

        $fresh = $this->users->findById($user->id);
        if ($fresh === null || !password_verify((string) $validated['senha_atual'], $fresh->senhaHash)) {
            throw new AppException('Senha atual incorreta.', 422, ['senha_atual' => 'Senha incorreta.']);
        }

        if (password_verify((string) $validated['nova_senha'], $fresh->senhaHash)) {
            throw new AppException('A nova senha deve ser diferente da atual.', 422, ['nova_senha' => 'Escolha outra senha.']);
        }

        $this->users->updatePassword($user->id, password_hash((string) $validated['nova_senha'], PASSWORD_DEFAULT));
        session_regenerate_id(true);
        Csrf::rotate();
    }

    public function export(User $user): array
    {
        $timezone = user_timezone([
            'fuso_horario' => $user->fusoHorario,
        ]);

        $plans = $this->plans !== null
            ? array_map(static fn ($plan): array => $plan->toArray(), $this->plans->allForUser($user->id))
            : [];
        $records = $this->records !== null
            ? array_map(static fn ($record): array => $record->toArray($timezone), $this->records->list($user->id, null, null, 1000, 0))
            : [];
        $uploads = $this->uploads !== null
            ? array_map(static fn ($upload): array => $upload->toArray(), $this->uploads->allForUser($user->id))
            : [];

        return [
            'exportado_em' => now_utc(),
            'usuario' => $user->toArray(),
            'planejamentos' => $plans,
            'registros_sono' => $records,
            'uploads' => $uploads,
        ];
    }

    public function deleteAccount(User $user, array $data): void
    {
        $validated = Validator::make($data)->validate([
            'password' => 'required|string',
        ]);

        if ($user->isAdmin()) {
            throw new AppException('Contas administrativas não podem ser excluídas por este recurso.', 422, ['password' => 'Conta administrativa.']);
        }

        $fresh = $this->users->findById($user->id);
        if ($fresh === null || !password_verify((string) $validated['password'], $fresh->senhaHash)) {
            throw new AppException('Senha incorreta.', 422, ['password' => 'Senha incorreta.']);
        }

        if ($this->uploads !== null) {
            foreach ($this->uploads->allForUser($user->id) as $upload) {
                if ($upload instanceof Upload) {
                    UploadHandler::delete($upload->nomeArquivo, $upload->usuarioId);
                }
            }
        }

        if (!$this->users->deleteById($user->id)) {
            throw new AppException('Não foi possível excluir a conta.', 422);
        }

        Auth::logout();
    }
}
