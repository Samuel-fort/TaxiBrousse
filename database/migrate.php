<?php
$databasePath = __DIR__ . '/app.sqlite';
$migrationsPath = __DIR__ . '/migrations';

if (!is_file($databasePath)) {
    throw new RuntimeException('La base de données est introuvable. Initialisez-la avant d’appliquer les migrations.');
}

$pdo = new PDO('sqlite:' . $databasePath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->exec('PRAGMA foreign_keys = ON');

$migrationFiles = glob($migrationsPath . '/*.sql');
if ($migrationFiles === false) {
    throw new RuntimeException('Impossible de lire les migrations de la base de données.');
}

sort($migrationFiles, SORT_STRING);
foreach ($migrationFiles as $migrationFile) {
    $script = file_get_contents($migrationFile);
    if ($script === false) {
        throw new RuntimeException('Impossible de lire ' . basename($migrationFile) . '.');
    }

    $pdo->exec($script);
}

echo "Migrations appliquées." . PHP_EOL;
