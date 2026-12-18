<?php

declare(strict_types=1);

use App\Core\Database;

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

if (!is_file($root . '/.env')) {
    fwrite(STDERR, "Missing .env. Copy .env.example to .env first.\n");
    exit(1);
}

Dotenv\Dotenv::createImmutable($root)->load();
$config = require $root . '/config/app.php';
Database::configure($config['database']);

try {
    $pdo = Database::connection();
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS migrations (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL UNIQUE,
            ran_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $migrationFiles = glob(__DIR__ . '/migrations/*.sql') ?: [];
    sort($migrationFiles, SORT_STRING);

    $check = $pdo->prepare('SELECT 1 FROM migrations WHERE name = :name LIMIT 1');
    $record = $pdo->prepare('INSERT INTO migrations (name) VALUES (:name)');

    foreach ($migrationFiles as $file) {
        $name = basename($file);
        $check->execute(['name' => $name]);

        if ($check->fetchColumn()) {
            echo "[SKIP] {$name}\n";
            continue;
        }

        $sql = file_get_contents($file);

        if ($sql === false || trim($sql) === '') {
            throw new RuntimeException("Migration is empty or unreadable: {$name}");
        }

        // MySQL DDL statements (CREATE/ALTER/DROP) implicitly commit, so a
        // transaction cannot make this migration atomic. Keep each migration
        // small and idempotent; record it only after its SQL succeeds.
        try {
            $pdo->exec($sql);
            $record->execute(['name' => $name]);
            echo "[OK]   {$name}\n";
        } catch (Throwable $exception) {
            throw new RuntimeException("Migration failed: {$name}", 0, $exception);
        }
    }

    echo "Migrations complete.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, "Migration error: {$exception->getMessage()}\n");
    exit(1);
}
