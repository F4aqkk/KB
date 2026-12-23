<?php
declare(strict_types=1);

function getPdo(): PDO
{
    $database = getenv('KB_DB_PATH') ?: dirname(__DIR__) . '/var/kb.sqlite';
    $directory = dirname($database);
    if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Не удалось создать папку для базы данных.');
    }

    $pdo = new PDO('sqlite:' . $database, options: [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA busy_timeout = 5000');
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec(file_get_contents(dirname(__DIR__) . '/database/schema.sql'));
    return $pdo;
}
