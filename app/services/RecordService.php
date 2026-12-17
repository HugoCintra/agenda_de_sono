<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Core\Validator;
use App\Models\SleepRecord;
use App\Repositories\RecordRepository;

final class RecordService
{
    public function __construct(private RecordRepository $records)
    {
    }

    public function list(array $user, array $query): array
    {
        $timezone = user_timezone($user);
        $today = new \DateTimeImmutable('today', $timezone);

        $fromDate = $this->validDate($query['from'] ?? null) ?? $today->modify('-29 days')->format('Y-m-d');
        $toDate = $this->validDate($query['to'] ?? null) ?? $today->format('Y-m-d');

        if ($toDate < $fromDate) {
            throw new AppException('Período inválido.', 422, ['from' => 'Data inicial maior que a final.']);
        }

        $fromUtc = to_utc(new \DateTimeImmutable($fromDate . ' 00:00:00', $timezone));
        $toUtc = to_utc((new \DateTimeImmutable($toDate . ' 00:00:00', $timezone))->modify('+1 day'));

        $page = max(1, (int) ($query['page'] ?? 1));
        $perPage = (int) ($query['per_page'] ?? 20);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        $items = $this->records->list((int) $user['id'], $fromUtc, $toUtc, $perPage, $offset);
        $total = $this->records->count((int) $user['id'], $fromUtc, $toUtc);

        return [
            'items' => array_map(
                static fn (SleepRecord $record): array => $record->toArray($timezone),
                $items
            ),
            'meta' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => $total > 0 ? (int) ceil($total / $perPage) : 0,
                'from' => $fromDate,
                'to' => $toDate,
            ],
        ];
    }

    public function create(array $user, array $data): array
    {
        [$startUtc, $endUtc, $quality, $note] = $this->validatePayload($user, $data);
        $id = $this->records->create((int) $user['id'], $startUtc, $endUtc, $quality, $note);
        $record = $this->records->find((int) $user['id'], $id);
        if ($record === null) {
            throw new \RuntimeException('Registro não encontrado após a criação.');
        }
        return $record->toArray(user_timezone($user));
    }

    public function update(array $user, int $id, array $data): array
    {
        $record = $this->records->find((int) $user['id'], $id);
        if ($record === null) {
            throw new AppException('Registro não encontrado.', 404);
        }

        [$startUtc, $endUtc, $quality, $note] = $this->validatePayload($user, $data);
        $this->records->update((int) $user['id'], $id, $startUtc, $endUtc, $quality, $note);

        $fresh = $this->records->find((int) $user['id'], $id);
        if ($fresh === null) {
            throw new \RuntimeException('Registro não encontrado após a atualização.');
        }
        return $fresh->toArray(user_timezone($user));
    }

    public function delete(array $user, int $id): void
    {
        $record = $this->records->find((int) $user['id'], $id);
        if ($record === null) {
            throw new AppException('Registro não encontrado.', 404);
        }
        $this->records->delete((int) $user['id'], $id);
    }

    /** @return array{0:string,1:string,2:?int,3:?string} */
    private function validatePayload(array $user, array $data): array
    {
        $validated = Validator::make($data)->validate([
            'inicio_em' => 'required|string|max:40',
            'fim_em' => 'required|string|max:40',
            'qualidade' => 'nullable|integer|min:1|max:5',
            'observacao' => 'nullable|string|max:2000',
        ]);

        $timezone = user_timezone($user);
        $start = parse_local_datetime((string) $validated['inicio_em'], $timezone);
        $end = parse_local_datetime((string) $validated['fim_em'], $timezone);

        if ($start === null) {
            throw new AppException('Data/hora inicial inválida.', 422, ['inicio_em' => 'Informe data e hora válidas.']);
        }
        if ($end === null) {
            throw new AppException('Data/hora final inválida.', 422, ['fim_em' => 'Informe data e hora válidas.']);
        }

        $seconds = $end->getTimestamp() - $start->getTimestamp();
        if ($seconds <= 0) {
            throw new AppException('O fim deve ser posterior ao início.', 422, ['fim_em' => 'Fim deve ser maior que o início.']);
        }
        if ($seconds > 86400) {
            throw new AppException('O período não pode ultrapassar 24 horas.', 422, ['fim_em' => 'Máximo de 24 horas.']);
        }

        $quality = isset($validated['qualidade']) && $validated['qualidade'] !== null
            ? (int) $validated['qualidade']
            : null;
        $note = isset($validated['observacao']) && trim((string) $validated['observacao']) !== ''
            ? trim((string) $validated['observacao'])
            : null;

        return [to_utc($start), to_utc($end), $quality, $note];
    }

    private function validDate(mixed $value): ?string
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        [$year, $month, $day] = array_map('intval', explode('-', $value));
        return checkdate($month, $day, $year) ? $value : null;
    }
}
