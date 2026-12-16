<?php
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');
set_exception_handler(static function (Throwable $error): void {
    error_log((string) $error);
    http_response_code(500);
    echo 'Произошла ошибка. Попробуйте позже.';
});

session_start([
    'use_strict_mode' => 1,
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);

header('Cache-Control: no-store');
header('Content-Type: text/html; charset=UTF-8');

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

$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function field(string $name, bool $trim = true): string
{
    $value = $_POST[$name] ?? '';
    if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
        return '';
    }
    return $trim ? trim($value) : $value;
}

function redirect(string $page): never
{
    header('Location: /?page=' . rawurlencode($page), true, 303);
    exit;
}

function csrfInput(): string
{
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}

function url(string $page, array $parameters = []): string
{
    return '/?' . http_build_query(['page' => $page] + $parameters);
}

function fail(int $status, string $message): never
{
    http_response_code($status);
    exit($message);
}

function inputId(mixed $value): int
{
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        fail(404, 'Запись не найдена.');
    }
    return $id;
}
