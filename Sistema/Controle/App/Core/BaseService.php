<?php

namespace Sistema\Controle\App\Core;

abstract class BaseService
{
    protected function success(string $message, array $data = []): array
    {
        return array_merge([
            'tipo' => 'success',
            'msg' => $message,
        ], $data);
    }

    protected function error(string $message, array $data = []): array
    {
        return array_merge([
            'tipo' => 'erro',
            'msg' => $message,
        ], $data);
    }
}
