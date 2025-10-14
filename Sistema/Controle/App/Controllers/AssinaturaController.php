<?php

namespace Sistema\Controle\App\Controllers;

use Sistema\Controle\App\Core\BaseController;
use Sistema\Controle\App\Repositories\AssinaturaRepository;
use Sistema\Controle\App\Repositories\ClienteRepository;
use Sistema\Controle\App\Services\AssinaturaService;

class AssinaturaController extends BaseController
{
    private AssinaturaService $service;

    public function __construct(?AssinaturaService $service = null)
    {
        $this->service = $service ?? new AssinaturaService(
            new AssinaturaRepository(),
            new ClienteRepository()
        );
    }

    public function fs_CriarAssinatura(object $payload): void
    {
        $this->execute(
            fn () => $this->service->criarAssinatura($payload),
            'Não foi possível cadastrar a assinatura.'
        );
    }

    public function fs_AtualizarAssinatura(object $payload): void
    {
        $this->execute(
            fn () => $this->service->atualizarAssinatura($payload),
            'Não foi possível atualizar a assinatura.'
        );
    }

    public function fs_AtualizarStatus(object $payload): void
    {
        $this->execute(
            fn () => $this->service->atualizarStatus($payload),
            'Não foi possível atualizar o status da assinatura.'
        );
    }

    public function fs_ListarAssinaturas(object $payload): void
    {
        $this->execute(
            fn () => $this->service->listarAssinaturas($payload),
            'Não foi possível consultar as assinaturas.'
        );
    }

    public function fs_DetalharAssinatura(object $payload): void
    {
        $this->execute(
            fn () => $this->service->detalharAssinatura($payload),
            'Não foi possível recuperar os dados da assinatura.'
        );
    }
}
