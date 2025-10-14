<?php

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');

try {
    $bootstrap = __DIR__ . '/app/bootstrap.php';

    if (!is_file($bootstrap)) {
        throw new RuntimeException('Bootstrap da aplicação não encontrado.');
    }

    require_once $bootstrap;
} catch (Throwable $exception) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'erro' => 'Falha ao inicializar a aplicação',
        'detalhes' => $exception->getMessage(),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

return 0;