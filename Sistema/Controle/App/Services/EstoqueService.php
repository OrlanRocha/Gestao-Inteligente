<?php

namespace Sistema\Controle\App\Services;

use Sistema\Controle\App\Core\BaseService;
use Sistema\Controle\App\Exceptions\ValidationException;
use Sistema\Controle\App\Repositories\EstoqueRepository;

class EstoqueService extends BaseService
{
    public function __construct(private readonly EstoqueRepository $repository)
    {
    }

    public function criarProduto(object $payload): array
    {
        $dados = $this->normalizarProduto($payload);
        $this->validarProduto($dados, false);

        $produtoId = $this->repository->createProduto($dados);

        if ($dados['PROD_Estoque'] > 0) {
            $this->repository->registrarMovimentacao(
                $produtoId,
                'inicial',
                $dados['PROD_Estoque'],
                $dados['PROD_Estoque'],
                $dados['usuario'],
                'Estoque inicial informado no cadastro.'
            );
        }

        return $this->success('Produto cadastrado com sucesso.', [
            'produtoId' => $produtoId,
        ]);
    }

    public function listarProdutos(object $payload): array
    {
        $filtros = $this->normalizarFiltrosListagem($payload);
        $produtos = $this->repository->listarProdutos($filtros);

        return $this->success('Produtos recuperados com sucesso.', [
            'dados' => $produtos,
        ]);
    }

    public function registrarMovimentacao(object $payload): array
    {
        $dados = $this->normalizarMovimentacao($payload);
        $this->validarMovimentacao($dados);

        $produto = $this->repository->buscarProduto($dados['produto']);
        if (!$produto) {
            throw new ValidationException('Produto informado não foi encontrado.');
        }

        $estoqueAtual = (int) $produto['PROD_Estoque'];
        $novoEstoque = $estoqueAtual;
        $delta = 0;

        switch ($dados['tipo']) {
            case 'entrada':
                $delta = $dados['quantidade'];
                $novoEstoque = $estoqueAtual + $delta;
                break;
            case 'saida':
                if ($dados['quantidade'] > $estoqueAtual) {
                    throw new ValidationException(
                        'Quantidade solicitada maior do que o estoque disponível.',
                        ['estoqueAtual' => $estoqueAtual]
                    );
                }
                $delta = -$dados['quantidade'];
                $novoEstoque = $estoqueAtual + $delta;
                break;
            case 'ajuste':
                $delta = $dados['quantidade'] - $estoqueAtual;
                $novoEstoque = $dados['quantidade'];
                break;
            default:
                throw new ValidationException('Tipo de movimentação inválido.');
        }

        $this->repository->atualizarEstoque($dados['produto'], $novoEstoque);

        $this->repository->registrarMovimentacao(
            $dados['produto'],
            $dados['tipo'],
            $delta,
            $novoEstoque,
            $dados['usuario'],
            $dados['observacao']
        );

        return $this->success('Movimentação registrada com sucesso.', [
            'estoqueAtualizado' => $novoEstoque,
        ]);
    }

    public function listarMovimentacoes(object $payload): array
    {
        $filtros = $this->normalizarFiltrosMovimentacao($payload);
        $movimentacoes = $this->repository->listarMovimentacoes($filtros);

        return $this->success('Movimentações recuperadas com sucesso.', [
            'dados' => $movimentacoes,
        ]);
    }

    public function atualizarProduto(object $payload): array
    {
        if (empty($payload->produtoId)) {
            throw new ValidationException('Identificador do produto não informado.');
        }

        $produtoId = (int) $payload->produtoId;
        $produtoAtual = $this->repository->buscarProduto($produtoId);
        if (!$produtoAtual) {
            throw new ValidationException('Produto informado não foi encontrado.');
        }

        $dados = $this->normalizarProduto($payload);
        if ($dados['PROD_ID_Loja'] === null) {
            $dados['PROD_ID_Loja'] = (int) $produtoAtual['PROD_ID_Loja'];
        }

        $this->validarProduto($dados, true);

        $this->repository->updateProduto($produtoId, $dados);

        return $this->success('Produto atualizado com sucesso.', [
            'produtoId' => $produtoId,
        ]);
    }

    /**
     * @return array<string,mixed>
     */
    private function normalizarProduto(object $payload): array
    {
        $nome = isset($payload->nome) ? trim((string) $payload->nome) : '';
        $volume = isset($payload->volume) ? trim((string) $payload->volume) : null;
        $tipo = isset($payload->tipo) ? trim((string) $payload->tipo) : null;
        $validade = isset($payload->validade) ? trim((string) $payload->validade) : null;
        $descricao = isset($payload->descricao) ? trim((string) $payload->descricao) : null;
        $estoque = isset($payload->estoque) ? max(0, (int) $payload->estoque) : 0;
        $valorVenda = $this->normalizarValor($payload->valorVenda ?? 0);
        $valorCompra = $this->normalizarValor($payload->valorCompra ?? 0);
        $marca = isset($payload->marca) ? trim((string) $payload->marca) : null;
        $fornecedor = isset($payload->fornecedorId) ? (int) $payload->fornecedorId : null;
        $qtdCaixa = isset($payload->quantidadeCaixa) ? (int) $payload->quantidadeCaixa : null;
        $loja = isset($payload->lojaId) ? (int) $payload->lojaId : null;
        $codigo = isset($payload->codigo) ? trim((string) $payload->codigo) : null;
        $navegador = isset($payload->navegador) ? trim((string) $payload->navegador) : 'API';
        $usuario = isset($payload->usuarioId) ? (int) $payload->usuarioId : null;

        return [
            'PROD_Nome' => $nome,
            'PROD_Volume' => $volume ?: null,
            'PROD_Tipo' => $tipo ?: null,
            'PROD_Validade' => $validade ?: null,
            'PROD_Descricao' => $descricao ?: null,
            'PROD_Estoque' => $estoque,
            'PROD_ValorVenda' => $valorVenda,
            'PROD_ValorCompra' => $valorCompra,
            'PROD_Marca' => $marca ?: null,
            'PROD_ID_Fornecedor' => $fornecedor ?: null,
            'PROD_QtdPorCaixa' => $qtdCaixa ?: null,
            'PROD_ID_Loja' => $loja,
            'PROD_CodigoProduto' => $codigo ?: null,
            'PROD_Navegador' => $this->limitarTamanho($navegador, 100),
            'usuario' => $usuario,
        ];
    }

    /**
     * @return array<string,mixed>
     */
    private function normalizarMovimentacao(object $payload): array
    {
        return [
            'produto' => isset($payload->produtoId) ? (int) $payload->produtoId : null,
            'tipo' => isset($payload->tipo) ? strtolower(trim((string) $payload->tipo)) : null,
            'quantidade' => isset($payload->quantidade) ? max(0, (int) $payload->quantidade) : 0,
            'observacao' => isset($payload->observacao) ? $this->normalizarObservacao($payload->observacao) : null,
            'usuario' => isset($payload->usuarioId) ? (int) $payload->usuarioId : null,
        ];
    }

    /**
     * @return array<string,mixed>
     */
    private function normalizarFiltrosListagem(object $payload): array
    {
        return [
            'loja' => isset($payload->lojaId) ? (int) $payload->lojaId : null,
            'busca' => isset($payload->busca) ? trim((string) $payload->busca) : null,
        ];
    }

    /**
     * @return array<string,mixed>
     */
    private function normalizarFiltrosMovimentacao(object $payload): array
    {
        return [
            'produto' => isset($payload->produtoId) ? (int) $payload->produtoId : null,
            'usuario' => isset($payload->usuarioId) ? (int) $payload->usuarioId : null,
            'loja' => isset($payload->lojaId) ? (int) $payload->lojaId : null,
            'dataInicial' => isset($payload->dataInicial) ? trim((string) $payload->dataInicial) : null,
            'dataFinal' => isset($payload->dataFinal) ? trim((string) $payload->dataFinal) : null,
        ];
    }

    /**
     * @param array<string,mixed> $dados
     */
    private function validarProduto(array $dados, bool $atualizacao): void
    {
        if ($dados['PROD_Nome'] === '') {
            throw new ValidationException('Informe o nome do produto.');
        }

        if ($dados['PROD_ValorVenda'] < 0) {
            throw new ValidationException('O valor de venda não pode ser negativo.');
        }

        if ($dados['PROD_ValorCompra'] < 0) {
            throw new ValidationException('O valor de compra não pode ser negativo.');
        }

        if (!$atualizacao && $dados['PROD_ID_Loja'] === null) {
            throw new ValidationException('Informe a loja responsável pelo produto.');
        }

        if ($dados['PROD_ID_Loja'] !== null && $dados['PROD_ID_Loja'] <= 0) {
            throw new ValidationException('Identificador da loja inválido.');
        }
    }

    /**
     * @param array<string,mixed> $dados
     */
    private function validarMovimentacao(array $dados): void
    {
        if ($dados['produto'] === null || $dados['produto'] <= 0) {
            throw new ValidationException('Produto inválido para movimentação.');
        }

        if (!in_array($dados['tipo'], ['entrada', 'saida', 'ajuste'], true)) {
            throw new ValidationException('Tipo de movimentação inválido.');
        }

        if ($dados['tipo'] === 'ajuste' && $dados['quantidade'] < 0) {
            throw new ValidationException('Informe a quantidade final desejada para o ajuste de estoque.');
        }

        if ($dados['tipo'] !== 'ajuste' && $dados['quantidade'] <= 0) {
            throw new ValidationException('Informe uma quantidade maior que zero para a movimentação.');
        }
    }

    private function normalizarValor(mixed $valor): float
    {
        if (is_string($valor)) {
            $valor = str_replace(['.', ','], ['', '.'], $valor);
        }

        return (float) $valor;
    }

    private function normalizarObservacao(mixed $observacao): ?string
    {
        $texto = trim((string) $observacao);
        return $texto !== '' ? $texto : null;
    }

    private function limitarTamanho(string $texto, int $limite): string
    {
        if ($limite <= 0) {
            return '';
        }

        if (function_exists('mb_substr')) {
            return mb_substr($texto, 0, $limite);
        }

        return substr($texto, 0, $limite);
    }
}
