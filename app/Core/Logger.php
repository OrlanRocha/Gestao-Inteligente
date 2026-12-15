<?php

declare(strict_types=1);

namespace App\Core;

final class Logger
{
    public static function info(string $modulo, string $acao, ?string $detalhes = null): void
    {
        Audit::log($modulo, $acao, $detalhes);
    }

    public static function warning(string $modulo, string $acao, ?string $detalhes = null): void
    {
        Audit::log($modulo, $acao, $detalhes);
    }

    public static function error(string $modulo, string $acao, ?string $detalhes = null): void
    {
        Audit::log($modulo, $acao, $detalhes);
    }
}
