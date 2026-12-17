<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Core\Validator;
use App\Models\Plan;
use App\Repositories\ExceptionRepository;
use App\Repositories\PlanRepository;

final class PlanService
{
    public function __construct(
        private PlanRepository $plans,
        private ExceptionRepository $exceptions
    ) {
    }

    /** @return array<int, array<string, mixed>> */
    public function list(array $user): array
    {
        return array_map(
            static fn (Plan $plan): array => $plan->toArray(),
            $this->plans->allForUser((int) $user['id'])
        );
    }

    public function create(array $user, array $data): array
    {
        $validated = Validator::make($data)->validate([
            'hora_dormir' => 'required|time',
            'hora_acordar' => 'required|time',
            'dias' => 'required|array|min:1',
            'valido_desde' => 'nullable|date',
            'valido_ate' => 'nullable|date',
        ]);

        $days = array_values(array_unique(array_map('intval', (array) $validated['dias'])));
        sort($days);
        if ($days === [] || array_diff($days, range(1, 7)) !== []) {
            throw new AppException('Selecione ao menos um dia válido.', 422, ['dias' => 'Dias inválidos.']);
        }

        $timezone = user_timezone($user);
        $from = isset($validated['valido_desde']) && $validated['valido_desde'] !== null
            ? (string) $validated['valido_desde']
            : (new \DateTimeImmutable('today', $timezone))->format('Y-m-d');
        $to = isset($validated['valido_ate']) && $validated['valido_ate'] !== null
            ? (string) $validated['valido_ate']
            : null;

        if ($to !== null && $to < $from) {
            throw new AppException('A data final deve ser maior ou igual à inicial.', 422, ['valido_ate' => 'Período inválido.']);
        }

        $bed = normalize_time((string) $validated['hora_dormir']);
        $wake = normalize_time((string) $validated['hora_acordar']);
        if ($bed === null || $wake === null) {
            throw new AppException('Horários inválidos.', 422, ['hora_dormir' => 'Horário inválido.']);
        }

        $id = $this->plans->create((int) $user['id'], $bed, $wake, $days, $from, $to);
        $plan = $this->plans->findById((int) $user['id'], $id);
        if ($plan === null) {
            throw new \RuntimeException('Planejamento não encontrado após a criação.');
        }
        return $plan->toArray();
    }

    public function delete(array $user, int $id): void
    {
        if (!$this->plans->delete((int) $user['id'], $id)) {
            throw new AppException('Planejamento não encontrado.', 404);
        }
    }

    public function agenda(array $user, ?string $week): array
    {
        $timezone = user_timezone($user);
        $today = new \DateTimeImmutable('today', $timezone);

        if ($week !== null && $week !== '') {
            $base = \DateTimeImmutable::createFromFormat('!Y-m-d', $week, $timezone);
            if (!$base instanceof \DateTimeImmutable || $base->format('Y-m-d') !== $week) {
                throw new AppException('Semana inválida.', 422, ['week' => 'Use AAAA-MM-DD.']);
            }
        } else {
            $base = $today;
        }

        $monday = $base->modify('monday this week');
        $days = [];

        for ($i = 0; $i < 7; $i++) {
            $date = $monday->modify("+{$i} days");
            $dateString = $date->format('Y-m-d');
            $weekday = (int) $date->format('N');
            $exception = $this->exceptions->forDate((int) $user['id'], $dateString);

            $plan = null;
            $cancelled = false;
            $isException = false;

            if ($exception !== null) {
                $isException = true;
                if ((int) $exception['cancelada'] === 1) {
                    $cancelled = true;
                } else {
                    $plan = [
                        'hora_dormir' => substr((string) $exception['hora_dormir'], 0, 5),
                        'hora_acordar' => substr((string) $exception['hora_acordar'], 0, 5),
                    ];
                }
            } else {
                $row = $this->plans->forDate((int) $user['id'], $dateString, $weekday);
                if ($row !== null) {
                    $plan = [
                        'hora_dormir' => substr((string) $row['hora_dormir'], 0, 5),
                        'hora_acordar' => substr((string) $row['hora_acordar'], 0, 5),
                    ];
                }
            }

            $days[] = [
                'data' => $dateString,
                'dia_semana' => $weekday,
                'planejado' => $plan,
                'cancelado' => $cancelled,
                'excecao' => $isException,
            ];
        }

        return [
            'semana_inicio' => $monday->format('Y-m-d'),
            'semana_fim' => $monday->modify('+6 days')->format('Y-m-d'),
            'dias' => $days,
            'planejamentos' => $this->list($user),
        ];
    }

    public function saveException(array $user, string $date, array $data): array
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            throw new AppException('Data inválida.', 422, ['date' => 'Use AAAA-MM-DD.']);
        }
        [$year, $month, $day] = array_map('intval', explode('-', $date));
        if (!checkdate($month, $day, $year)) {
            throw new AppException('Data inválida.', 422, ['date' => 'Data inexistente.']);
        }

        $cancel = filter_var($data['cancelar'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($cancel) {
            $bed = null;
            $wake = null;
        } else {
            $validated = Validator::make($data)->validate([
                'hora_dormir' => 'required|time',
                'hora_acordar' => 'required|time',
            ]);
            $bed = normalize_time((string) $validated['hora_dormir']);
            $wake = normalize_time((string) $validated['hora_acordar']);
            if ($bed === null || $wake === null) {
                throw new AppException('Horários inválidos.', 422, ['hora_dormir' => 'Horário inválido.']);
            }
        }

        $this->exceptions->save((int) $user['id'], $date, $cancel, $bed, $wake);

        return [
            'data' => $date,
            'cancelada' => $cancel,
            'hora_dormir' => $bed !== null ? substr($bed, 0, 5) : null,
            'hora_acordar' => $wake !== null ? substr($wake, 0, 5) : null,
        ];
    }

    public function deleteException(array $user, string $date): void
    {
        if (!$this->exceptions->delete((int) $user['id'], $date)) {
            throw new AppException('Exceção não encontrada.', 404);
        }
    }
}
