<?php

namespace Sistema\Controle\App\Controllers;

use Sistema\Controle\App\Core\BaseController;
use Sistema\Controle\App\Repositories\EstoqueRepository;
use Sistema\Controle\App\Services\EstoqueService;

class EstoqueController extends BaseController
{
    private EstoqueService $service;

    public function __construct(?EstoqueService $service = null)
    {
        $this->service = $service ?? new EstoqueService(new EstoqueRepository());
    }

    public function fs_CriarProduto(object $payload): void
    {
        $this->execute(
            fn () => $this->service->criarProduto($payload),
            'Não foi possível cadastrar o produto.'
        );
    }

    public function fs_ListarProdutos(object $payload): void
    {
        $this->execute(
            fn () => $this->service->listarProdutos($payload),
            'Não foi possível consultar os produtos.'
        );
    }

    public function fs_RegistrarMovimentacao(object $payload): void
    {
        $this->execute(
            fn () => $this->service->registrarMovimentacao($payload),
            'Não foi possível registrar a movimentação.'
        );
    }

    public function fs_ListarMovimentacoes(object $payload): void
    {
        $this->execute(
            fn () => $this->service->listarMovimentacoes($payload),
            'Não foi possível recuperar as movimentações.'
        );
    }

    public function fs_AtualizarProduto(object $payload): void
    {
        $this->execute(
            fn () => $this->service->atualizarProduto($payload),
            'Não foi possível atualizar o produto.'
        );
    }
}
