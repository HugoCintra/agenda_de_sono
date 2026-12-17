<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\ExceptionRepository;
use App\Repositories\PlanRepository;
use App\Repositories\RecommendationRepository;
use App\Repositories\RecordRepository;

final class DashboardService
{
    public function __construct(
        private PlanRepository $plans,
        private ExceptionRepository $exceptions,
        private RecordRepository $records,
        private RecommendationRepository $recommendations
    ) {
    }

    public function build(array $user): array
    {
        $timezone = user_timezone($user);
        $today = new \DateTimeImmutable('today', $timezone);
        $userId = (int) $user['id'];

        $exception = $this->exceptions->forDate($userId, $today->format('Y-m-d'));
        $plan = null;
        $cancelled = false;

        if ($exception !== null) {
            if ((int) $exception['cancelada'] === 1) {
                $cancelled = true;
            } else {
                $plan = [
                    'hora_dormir' => substr((string) $exception['hora_dormir'], 0, 5),
                    'hora_acordar' => substr((string) $exception['hora_acordar'], 0, 5),
                    'excecao' => true,
                ];
            }
        } else {
            $row = $this->plans->forDate($userId, $today->format('Y-m-d'), (int) $today->format('N'));
            if ($row !== null) {
                $plan = [
                    'hora_dormir' => substr((string) $row['hora_dormir'], 0, 5),
                    'hora_acordar' => substr((string) $row['hora_acordar'], 0, 5),
                    'excecao' => false,
                ];
            }
        }

        $last = $this->records->last($userId);
        $since = to_utc($today->modify('-29 days'));
        $average = $this->records->averageSince($userId, $since);

        return [
            'hoje' => $today->format('Y-m-d'),
            'planejamento' => $plan,
            'cancelado' => $cancelled,
            'ultimo_registro' => $last !== null ? $last->toArray($timezone) : null,
            'media' => [
                'quantidade' => $average['count'],
                'minutos' => $average['average_minutes'] !== null ? (int) round($average['average_minutes']) : null,
                'exibir' => $average['count'] >= 3,
            ],
            'recomendacoes' => array_map(
                static fn ($recommendation): array => $recommendation->toArray(),
                $this->recommendations->all()
            ),
        ];
    }
}
