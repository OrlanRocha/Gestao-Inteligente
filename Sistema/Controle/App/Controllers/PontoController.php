<?php

namespace Sistema\Controle\App\Controllers;

use Sistema\Controle\App\Core\BaseController;
use Sistema\Controle\App\Repositories\PontoRepository;
use Sistema\Controle\App\Services\PontoService;

class PontoController extends BaseController
{
    private PontoService $service;

    public function __construct(?PontoService $service = null)
    {
        $this->service = $service ?? new PontoService(new PontoRepository());
    }

    public function fs_RegistrarPonto(object $payload): void
    {
        $this->execute(
            fn () => $this->service->registrarPonto($payload),
            'Não foi possível registrar o ponto.'
        );
    }

    public function fs_FinalizarPonto(object $payload): void
    {
        $this->execute(
            fn () => $this->service->finalizarPonto($payload),
            'Não foi possível finalizar o ponto.'
        );
    }

    public function fs_ListarPontos(object $payload): void
    {
        $this->execute(
            fn () => $this->service->listarPontos($payload),
            'Não foi possível recuperar os pontos.'
        );
    }

    public function fs_StatusAtual(object $payload): void
    {
        $this->execute(
            fn () => $this->service->statusAtual($payload),
            'Não foi possível verificar o status do ponto.'
        );
    }
}
