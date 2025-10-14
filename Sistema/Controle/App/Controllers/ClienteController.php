<?php

namespace Sistema\Controle\App\Controllers;

use Sistema\Controle\App\Core\BaseController;
use Sistema\Controle\App\Repositories\ClienteRepository;
use Sistema\Controle\App\Services\ClienteService;

class ClienteController extends BaseController
{
    private ClienteService $service;

    public function __construct(?ClienteService $service = null)
    {
        $this->service = $service ?? new ClienteService(new ClienteRepository());
    }

    public function fs_CriarCliente(object $payload): void
    {
        $this->execute(
            fn () => $this->service->criarCliente($payload),
            'Não foi possível cadastrar o cliente.'
        );
    }

    public function fs_AtualizarCliente(object $payload): void
    {
        $this->execute(
            fn () => $this->service->atualizarCliente($payload),
            'Não foi possível atualizar o cliente.'
        );
    }

    public function fs_ListarClientes(object $payload): void
    {
        $this->execute(
            fn () => $this->service->listarClientes($payload),
            'Não foi possível consultar os clientes.'
        );
    }

    public function fs_DetalharCliente(object $payload): void
    {
        $this->execute(
            fn () => $this->service->detalharCliente($payload),
            'Não foi possível recuperar os dados do cliente.'
        );
    }
}
