<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/core/bootstrap.php';

use App\Core\Database;

$database = Database::connection();
$database->exec(
    'CREATE TABLE IF NOT EXISTS migracoes (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        arquivo VARCHAR(255) NOT NULL UNIQUE,
        executado_em TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
);

$applied = $database->query('SELECT arquivo FROM migracoes')->fetchAll(PDO::FETCH_COLUMN);
$files = glob(database_path('migrations/*.sql')) ?: [];
sort($files);

$count = 0;
foreach ($files as $file) {
    $name = basename($file);
    if (in_array($name, $applied, true)) {
        continue;
    }

    $sql = file_get_contents($file);
    if ($sql === false) {
        throw new RuntimeException('Não foi possível ler ' . $name);
    }

    $statements = preg_split('/;\s*\n/', $sql) ?: [];
    foreach ($statements as $statement) {
        $statement = trim($statement);
        if ($statement === '') {
            continue;
        }
        $database->exec($statement);
    }

    $insert = $database->prepare('INSERT INTO migracoes (arquivo) VALUES (?)');
    $insert->execute([$name]);
    $count++;
    echo "Aplicada: {$name}\n";
}

echo $count > 0
    ? "Migrações concluídas: {$count}.\n"
    : "Nenhuma migração pendente.\n";
