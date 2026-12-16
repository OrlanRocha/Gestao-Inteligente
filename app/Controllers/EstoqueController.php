<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\EstoqueModel;
use App\Models\FornecedorModel;
use InvalidArgumentException;

class EstoqueController extends Controller
{
    public function __construct(
        private readonly EstoqueModel $estoque = new EstoqueModel(),
        private readonly FornecedorModel $fornecedores = new FornecedorModel()
    ) {
    }

    public function index(): void
    {
        $search = isset($_GET['q']) ? trim((string) $_GET['q']) : null;
        $itens = $this->estoque->all($search);
        $movimentacoes = $this->estoque->movimentacoesRecentes();

        if ($this->wantsJson()) {
            $this->json([
                'data' => $itens,
                'movimentacoes' => $movimentacoes,
            ]);
            return;
        }

        $this->render('estoque/index', [
            'title' => 'Controle de Estoque',
            'itens' => $itens,
            'movimentacoes' => $movimentacoes,
            'fornecedores' => $this->fornecedores->ativos(),
            'search' => $search ?? '',
        ]);
    }

    public function store(): void
    {
        $payload = $this->validate($this->input());
        $id = $this->estoque->create($payload, Auth::id());

        if ($this->wantsJson()) {
            $this->json([
                'message' => 'Produto cadastrado com sucesso.',
                'id' => $id,
            ], 201);
            return;
        }

        $this->redirect('/estoque', 'success', 'Produto cadastrado com sucesso!');
    }

    public function update(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Produto inválido.');
        }

        $payload = $this->validate($this->input());
        $this->estoque->update($id, $payload, Auth::id());

        if ($this->wantsJson()) {
            $this->json(['message' => 'Produto atualizado com sucesso.']);
            return;
        }

        $this->redirect('/estoque', 'success', 'Produto atualizado com sucesso!');
    }

    public function movimentar(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Produto inválido.');
        }

        $input = $this->input();
        $tipo = trim((string) ($input['tipo'] ?? 'entrada'));
        $quantidade = (int) ($input['quantidade'] ?? 0);
        $valorUnitario = (float) ($input['valor_unitario'] ?? 0);
        $observacao = trim((string) ($input['observacao'] ?? 'Movimentação manual'));
        $fornecedorId = (int) ($input['fornecedor_id'] ?? 0);

        $this->estoque->movimentar(
            $id,
            $tipo,
            $quantidade,
            $valorUnitario,
            $observacao,
            Auth::id(),
            $fornecedorId > 0 ? $fornecedorId : null
        );

        if ($this->wantsJson()) {
            $this->json(['message' => 'Movimentação registrada com sucesso.']);
            return;
        }

        $this->redirect('/estoque', 'success', 'Movimentação de estoque registrada!');
    }

    public function destroy(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Produto inválido.');
        }

        $this->estoque->delete($id);

        if ($this->wantsJson()) {
            $this->json(['message' => 'Produto removido com sucesso.']);
            return;
        }

        $this->redirect('/estoque', 'success', 'Produto removido do estoque.');
    }

    private function validate(array $input): array
    {
        $sku = trim((string) ($input['sku'] ?? ''));
        $descricao = trim((string) ($input['descricao'] ?? ''));
        $categoria = trim((string) ($input['categoria'] ?? 'Geral')) ?: 'Geral';
        $quantidade = (int) ($input['quantidade'] ?? 0);
        $estoqueMinimo = (int) ($input['estoque_minimo'] ?? 5);
        $custoMedio = (float) str_replace(',', '.', (string) ($input['custo_medio'] ?? 0));
        $precoVenda = (float) str_replace(',', '.', (string) ($input['preco_venda'] ?? $custoMedio));

        if ($sku === '' || $descricao === '') {
            throw new InvalidArgumentException('SKU e descrição são obrigatórios.');
        }

        if ($quantidade < 0 || $estoqueMinimo < 0) {
            throw new InvalidArgumentException('Quantidade e estoque mínimo não podem ser negativos.');
        }

        if ($custoMedio < 0 || $precoVenda < 0) {
            throw new InvalidArgumentException('Custo médio e preço de venda não podem ser negativos.');
        }

        return [
            'sku' => $sku,
            'descricao' => $descricao,
            'categoria' => $categoria,
            'quantidade' => $quantidade,
            'estoque_minimo' => $estoqueMinimo,
            'custo_medio' => $custoMedio,
            'preco_venda' => $precoVenda,
            'venda_direta' => isset($input['venda_direta']) ? (int) (bool) $input['venda_direta'] : null,
        ];
    }
}
