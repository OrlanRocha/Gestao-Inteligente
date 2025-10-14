<?php

namespace Sistema\Controle\App\Core;

use Sistema\Controle\App\Exceptions\ApplicationException;
use Sistema\Controle\App\Exceptions\ValidationException;
use Throwable;

abstract class BaseController
{
    protected function execute(callable $callback, string $errorMessage): void
    {
        try {
            $response = $callback();
            $this->output($response);
        } catch (ValidationException $exception) {
            $this->output([
                'tipo' => 'erro',
                'msg' => $exception->getMessage(),
            ] + $exception->getData());
        } catch (ApplicationException $exception) {
            $this->output([
                'tipo' => 'erro',
                'msg' => $exception->getMessage(),
            ] + $exception->getData());
        } catch (Throwable $exception) {
            $this->output([
                'tipo' => 'erro',
                'msg' => $errorMessage,
                'detalhe' => $exception->getMessage(),
            ]);
        }
    }

    protected function output(array $response): void
    {
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
    }
}
