<?php

declare(strict_types=1);

require_once dirname(__DIR__).'/app/Core/Empresas.php';
use App\Core\Empresas;

ini_set('display_errors', '0');
$config = require dirname(__DIR__).'/app/Config/config.php';
try {
    $ok = Empresas::carregar(dirname(__DIR__).'/app/Config/empresas.local.json',
        $config['database']['database'], $_SERVER['HTTP_HOST'] ?? '');
} catch (Throwable) {
    http_response_code(503);
    exit('Revise o cadastro das empresas.');
}
if (!$ok) {
    http_response_code(404);
    exit('Domínio não cadastrado.');
}
$urlPath = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
if (preg_match('~^/assets/uploads/~i', $urlPath)) {
    Empresas::imagem($urlPath);
}

// Permite servir arquivos estáticos diretamente ao usar o servidor embutido do PHP (php -S -t public public/index.php)
if (PHP_SAPI === 'cli-server') {
    $urlPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    if ($urlPath && $urlPath !== '/') {
        $file = __DIR__ . $urlPath;
        if (is_file($file) && !str_ends_with(strtolower($file), '.php')) {
            return false;
        }
    }
}

error_reporting(E_ALL);
ini_set('display_errors', '0');

require_once dirname(__DIR__) . '/app/bootstrap.php';
