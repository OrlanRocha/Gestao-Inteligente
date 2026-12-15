<?php

declare(strict_types=1);

$envFile = dirname(__DIR__, 2) . '/.env';
if (is_file($envFile) && is_readable($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $trimmed, 2);
        $key = trim($key);
        $value = trim($value, " \t\n\r\0\x0B\"'");
        if ($key !== '' && getenv($key) === false) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
        }
    }
}

$localDbFile = __DIR__ . '/db.local.php';
$localDb = is_file($localDbFile) ? (require $localDbFile) : [];
if (!is_array($localDb)) {
    $localDb = [];
}

return [
    'app' => [
        'name' => getenv('APP_NAME') ?: 'Gestão Inteligente',
        'env' => getenv('APP_ENV') ?: 'local',
        'debug' => filter_var(getenv('APP_DEBUG') ?: 'true', FILTER_VALIDATE_BOOLEAN),
        'timezone' => getenv('APP_TIMEZONE') ?: 'America/Sao_Paulo',
    ],
    'database' => [
        'driver' => 'mysql',
        'host' => (string) ($localDb['host'] ?? (getenv('DB_HOST') ?: '127.0.0.1')),
        'port' => (string) ($localDb['port'] ?? (getenv('DB_PORT') ?: '3306')),
        'database' => (string) ($localDb['database'] ?? (getenv('DB_NAME') ?: 'gestao_inteligente')),
        'username' => (string) ($localDb['username'] ?? (getenv('DB_USER') ?: 'root')),
        'password' => (string) ($localDb['password'] ?? (getenv('DB_PASS') !== false ? getenv('DB_PASS') : '')),
        'charset' => 'utf8mb4',
        'options' => [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ],
    ],
];
