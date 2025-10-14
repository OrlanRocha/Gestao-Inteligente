<?php

namespace App\Core;

class App
{
    public function __construct(private Router $router)
    {
        $config = require __DIR__ . '/../Config/config.php';
        date_default_timezone_set($config['app']['timezone']);
    }

    public function run(): void
    {
        $this->router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
    }
}
