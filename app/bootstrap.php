<?php

declare(strict_types=1);

use App\Core\App;
use App\Core\Router;

$composerAutoload = dirname(__DIR__) . '/vendor/autoload.php';
if (is_file($composerAutoload)) {
    require_once $composerAutoload;
} else {
    require_once __DIR__ . '/autoload.php';
}

$router = new Router();
$registerRoutes = require __DIR__ . '/Routes/web.php';
$registerRoutes($router);

$app = new App($router);
$app->run();
