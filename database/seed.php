<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/core/bootstrap.php';

use App\Core\Database;

$database = Database::connection();

$adminEmail = getenv('SEED_ADMIN_EMAIL') ?: 'admin@agenda.test';
$adminPassword = getenv('SEED_ADMIN_PASSWORD') ?: 'Admin@12345';
$adminName = getenv('SEED_ADMIN_NAME') ?: 'Administrador';

$statement = $database->prepare('SELECT id FROM usuarios WHERE email = ? LIMIT 1');
$statement->execute([$adminEmail]);
$adminId = $statement->fetchColumn();

if ($adminId === false) {
    $insert = $database->prepare(
        'INSERT INTO usuarios (nome, email, senha_hash, perfil, ativo, fuso_horario)
         VALUES (?, ?, ?, ?, 1, ?)'
    );
    $insert->execute([
        $adminName,
        strtolower($adminEmail),
        password_hash($adminPassword, PASSWORD_DEFAULT),
        'admin',
        'America/Sao_Paulo',
    ]);
    echo "Admin criado: {$adminEmail}\n";
} else {
    echo "Admin já existe: {$adminEmail}\n";
}

$total = (int) $database->query('SELECT COUNT(*) FROM recomendacoes')->fetchColumn();
if ($total === 0) {
    $recommendations = [
        ['Mantenha um horário regular', 'Deite e acorde no mesmo horário todos os dias, inclusive nos fins de semana, para fortalecer o ritmo circadiano.'],
        ['Evite telas antes de dormir', 'Reduza a exposição a telas e luzes intensas pelo menos 60 minutos antes de deitar.'],
        ['Crie um ambiente propício', 'Mantenha o quarto escuro, silencioso e com temperatura agradável. Evite cafeína e refeições pesadas à noite.'],
    ];
    $insert = $database->prepare('INSERT INTO recomendacoes (titulo, conteudo) VALUES (?, ?)');
    foreach ($recommendations as [$title, $body]) {
        $insert->execute([$title, $body]);
    }
    echo "Recomendações iniciais criadas.\n";
} else {
    echo "Recomendações já existem ({$total}).\n";
}

echo "Seed concluído.\n";
