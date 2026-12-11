<?php

declare(strict_types=1);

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
