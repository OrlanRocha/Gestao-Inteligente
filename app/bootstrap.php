<?php

use App\Core\App;
use App\Core\Router;

require __DIR__ . '/autoload.php';

$router = new Router();
($routes = require __DIR__ . '/routes.php')($router);

$app = new App($router);
$app->run();
