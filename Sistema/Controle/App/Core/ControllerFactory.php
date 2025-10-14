<?php

namespace Sistema\Controle\App\Core;

class ControllerFactory
{
    public function make(string $token): ?object
    {
        if ($token === '') {
            return null;
        }

        $className = 'Sistema\\Controle\\App\\Controllers\\' . $token . 'Controller';
        $file = __DIR__ . '/../Controllers/' . $token . 'Controller.php';

        if (!is_file($file)) {
            return null;
        }

        if (!class_exists($className, false)) {
            require_once $file;
        }

        if (!class_exists($className)) {
            return null;
        }

        return new $className();
    }
}
