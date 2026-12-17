<?php
declare(strict_types=1);

/**
 * Testes unitários leves (sem framework) para helpers, Validator e Models.
 *
 * Uso:
 *   php tests/unit.php           # saída legível
 *   php tests/unit.php --json    # saída JSON para o runner de integração
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/core/bootstrap.php';

use App\Core\AppException;
use App\Core\Config;
use App\Core\Validator;
use App\Models\Plan;
use App\Models\SleepRecord;

$results = [];
$failures = [];

/**
 * @param callable(): void $callback
 */
function check(string $suite, string $name, callable $callback): void
{
    global $results, $failures;
    try {
        $callback();
        $results[] = ['suite' => $suite, 'name' => $name, 'status' => 'pass'];
    } catch (Throwable $exception) {
        $results[] = ['suite' => $suite, 'name' => $name, 'status' => 'fail'];
        $failures[] = [
            'suite' => $suite,
            'name' => $name,
            'message' => $exception->getMessage(),
        ];
    }
}

function expect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function expectValidationError(array $data, array $rules, string $field): void
{
    try {
        Validator::make($data)->validate($rules);
    } catch (AppException $exception) {
        expect($exception->status() === 422, 'Esperava HTTP 422, obtive ' . $exception->status());
        expect(isset($exception->errors()[$field]), 'Esperava erro no campo ' . $field);
        return;
    }
    throw new RuntimeException('Esperava erro de validação para ' . $field);
}

check('Validator', 'payload de cadastro válido', static function (): void {
    $result = Validator::make([
        'nome' => 'Maria Souza',
        'email' => 'maria@example.com',
        'password' => 'SenhaForte123',
        'fuso_horario' => 'America/Sao_Paulo',
    ])->validate([
        'nome' => 'required|string|min:2|max:120',
        'email' => 'required|email|max:190',
        'password' => 'required|string|min:10|max:200',
        'fuso_horario' => 'required|timezone',
    ]);

    expect($result['email'] === 'maria@example.com', 'E-mail deveria ser preservado.');
});

check('Validator', 'campo obrigatório ausente', static function (): void {
    expectValidationError([], ['nome' => 'required|string'], 'nome');
});

check('Validator', 'e-mail inválido', static function (): void {
    expectValidationError(['email' => 'invalido'], ['email' => 'required|email'], 'email');
});

check('Validator', 'senha curta', static function (): void {
    expectValidationError(['password' => '123'], ['password' => 'required|string|min:10'], 'password');
});

check('Validator', 'horário inválido', static function (): void {
    expectValidationError(['hora' => '25:99'], ['hora' => 'required|time'], 'hora');
});

check('Validator', 'data inexistente', static function (): void {
    expectValidationError(['data' => '2026-02-30'], ['data' => 'required|date'], 'data');
});

check('Validator', 'fuso horário inválido', static function (): void {
    expectValidationError(['fuso' => 'Marte/Olympus'], ['fuso' => 'required|timezone'], 'fuso');
});

check('Helpers', 'normalize_time', static function (): void {
    expect(normalize_time('07:05') === '07:05:00', '07:05 deveria virar 07:05:00.');
    expect(normalize_time('23:59:59') === '23:59:59', '23:59:59 deveria ser aceito.');
    expect(normalize_time('7:05') === null, '7:05 deveria ser rejeitado.');
    expect(normalize_time('24:00') === null, '24:00 deveria ser rejeitado.');
});

check('Helpers', 'duration_minutes', static function (): void {
    expect(duration_minutes('2026-01-01 23:00:00', '2026-01-02 07:00:00') === 480, 'Duração deveria ser 480 minutos.');
});

check('Helpers', 'conversão de fuso local para UTC', static function (): void {
    $timezone = new DateTimeZone('America/Sao_Paulo');
    $local = parse_local_datetime('2026-12-02T23:00', $timezone);
    expect($local instanceof DateTimeImmutable, 'Data local deveria ser interpretada.');
    expect(to_utc($local) === '2026-12-03 02:00:00', '23:00 em São Paulo deveria ser 02:00 UTC.');
    expect(iso_local('2026-12-03 02:00:00', $timezone) === '2026-12-02T23:00:00-03:00', 'Conversão de volta falhou.');
});

check('Model Plan', 'dias e horários', static function (): void {
    $plan = Plan::fromArray([
        'id' => 10,
        'usuario_id' => 1,
        'hora_dormir' => '23:00:00',
        'hora_acordar' => '07:00:00',
        'valido_desde' => '2026-12-01',
        'valido_ate' => null,
        'ativo' => 1,
        'dias' => '5,1,3',
    ]);
    expect($plan->dias === [1, 3, 5], 'Dias deveriam ser ordenados.');
    $array = $plan->toArray();
    expect($array['hora_dormir'] === '23:00', 'Hora de dormir deveria ser HH:MM.');
    expect($array['hora_acordar'] === '07:00', 'Hora de acordar deveria ser HH:MM.');
});

check('Model SleepRecord', 'duração e fuso', static function (): void {
    $record = SleepRecord::fromArray([
        'id' => 7,
        'usuario_id' => 1,
        'inicio_em' => '2026-12-03 02:00:00',
        'fim_em' => '2026-12-03 10:00:00',
        'qualidade' => 4,
        'observacao' => 'Teste',
    ]);
    expect($record->durationMinutes() === 480, 'Duração deveria ser 480 minutos.');
    $array = $record->toArray(new DateTimeZone('America/Sao_Paulo'));
    expect($array['inicio_local'] === '2026-12-02T23:00', 'Início local incorreto.');
    expect($array['fim_local'] === '2026-12-03T07:00', 'Fim local incorreto.');
});

check('Segurança', 'password_hash e password_verify', static function (): void {
    $hash = password_hash('SenhaForte123', PASSWORD_DEFAULT);
    expect(password_verify('SenhaForte123', $hash), 'A senha correta deveria ser verificada.');
    expect(!password_verify('SenhaErrada123', $hash), 'A senha errada não deveria passar.');
});

check('Configuração', 'limites de upload', static function (): void {
    expect((int) config('security.upload_max_bytes') === 5242880, 'Limite de upload deveria ser 5 MB.');
    $allowed = (array) config('security.upload_allowed');
    expect(isset($allowed['image/png'], $allowed['application/pdf']), 'PNG e PDF deveriam ser permitidos.');
    expect(!isset($allowed['text/html']), 'HTML não deveria ser permitido.');
});

$total = count($results);
$passed = count(array_filter($results, static fn (array $row): bool => $row['status'] === 'pass'));
$failed = $total - $passed;

if (in_array('--json', $argv ?? [], true)) {
    echo json_encode([
        'suite' => 'Unitários (PHP)',
        'total' => $total,
        'passed' => $passed,
        'failed' => $failed,
        'cases' => $results,
        'failures' => $failures,
    ], JSON_UNESCAPED_UNICODE) . PHP_EOL;
    exit($failed > 0 ? 1 : 0);
}

echo "Testes unitários\n";
echo str_repeat('-', 60) . "\n";
foreach ($results as $row) {
    echo ($row['status'] === 'pass' ? '[OK]  ' : '[FAIL]') . ' ' . $row['suite'] . ' :: ' . $row['name'] . "\n";
}
echo str_repeat('-', 60) . "\n";
echo "Total: {$total} | Sucesso: {$passed} | Falha: {$failed}\n";

if ($failures !== []) {
    echo "\nFalhas:\n";
    foreach ($failures as $failure) {
        echo '- ' . $failure['suite'] . ' :: ' . $failure['name'] . ' — ' . $failure['message'] . "\n";
    }
}

exit($failed > 0 ? 1 : 0);
