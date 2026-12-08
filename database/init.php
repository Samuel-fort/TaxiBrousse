<?php
$databasePath = __DIR__ . '/app.sqlite';
$schemaPath = __DIR__ . '/schema.sql';
$seedPath = __DIR__ . '/seed.sql';

if (is_file($databasePath) && !unlink($databasePath)) {
    throw new RuntimeException('Impossible de supprimer la base de données existante.');
}

$pdo = new PDO('sqlite:' . $databasePath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->exec('PRAGMA foreign_keys = ON');

foreach (array($schemaPath, $seedPath) as $scriptPath) {
    $script = file_get_contents($scriptPath);
    if ($script === false) {
        throw new RuntimeException('Impossible de lire le fichier ' . basename($scriptPath) . '.');
    }

    $pdo->exec($script);
}

echo "Base de données créée : " . $databasePath . PHP_EOL;
