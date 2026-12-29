<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Audit;
use App\Core\Session;
use App\Models\CompraModel;
use App\Models\LoteModel;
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
        $operacoes = [
            'lotes' => (new LoteModel())->listar(),
            'compras' => (new CompraModel())->listar(),
            'produtosAtivos' => $search ? $this->estoque->all() : $itens,
        ];
        $movimentacoes = $this->estoque->movimentacoesRecentes();

        if ($this->wantsJson()) {
            $this->json([
                'data' => $itens,
                'movimentacoes' => $movimentacoes, ...$operacoes,
            ]);
            return;
        }

        $this->render('estoque/index', [
            'title' => 'Controle de Estoque',
            'itens' => $itens,
            'movimentacoes' => $movimentacoes, ...$operacoes,
            'fornecedores' => $this->fornecedores->ativos(),
            'search' => $search ?? '',
        ]);
    }

    public function rapido(): void
    {
        $d = $this->input();
        if (!Session::verifyCsrf($d['csrf'] ?? null) || (string)($d['_uo'] ?? '') !== (string)Auth::unidade()
            || !Auth::can('loja')) {
            $this->json(['erro'=>'Confira a unidade e atualize o painel.'],403);
            return;
        }
        $id = $this->estoque->cadastrarUnidade($d, Auth::id());
        Audit::log('estoque','cadastro_rapido','Item de estoque e cardápio #'.$id);
        if ($this->wantsJson()) {
            $this->concluirRascunho();
            $this->json(['id'=>$id],201);
            return;
        }
        $this->redirect('/dashboard#primeiros-passos','success','Produto cadastrado no estoque e no cardápio.');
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
        $quantidade = LoteModel::decimal($input['quantidade'] ?? '');
        $valorUnitario = LoteModel::decimal($input['valor_unitario'] ?? 0);
        $observacao = trim((string) ($input['observacao'] ?? ''));
        $fornecedorId = (int) ($input['fornecedor_id'] ?? 0);

        $this->estoque->movimentar(
            $id,
            $tipo,
            $quantidade,
            $valorUnitario,
            $observacao,
            Auth::id(),
            $fornecedorId > 0 ? $fornecedorId : null,
            trim((string) ($input['lote'] ?? '')),
            ($input['validade'] ?? '') ?: null,
            $this->chaveOperacao($input)
        );

        if ($this->wantsJson()) {
            $this->json(['message' => 'Movimentação registrada com sucesso.']);
            return;
        }

        $this->redirect('/estoque', 'success', 'Movimentação de estoque registrada!');
    }

    private function chaveOperacao(array $input): string
    {
        if (!Session::verifyCsrf($input['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            throw new \DomainException('Sessão inválida. Recarregue o estoque.');
        }
        return (string) ($input['operacao'] ?? '');
    }

    public function compra(array $params = []): void
    {
        $input = $this->input();
        $chave = $this->chaveOperacao($input);
        $compras = new CompraModel();
        $id = (int) ($params['id'] ?? 0);
        if (!isset($params['id'])) {
            $id = $compras->criar((int) ($input['fornecedor_id'] ?? 0), (array) ($input['itens'] ?? []), Auth::id(), $chave);
            $mensagem = "Compra #$id criada.";
        } elseif (isset($params['item'])) {
            $compras->receber($id, (int) $params['item'], LoteModel::decimal($input['quantidade'] ?? ''),
                trim((string) ($input['lote'] ?? '')), ($input['validade'] ?? '') ?: null, Auth::id(), $chave);
            $mensagem = "Recebimento da compra #$id registrado.";
        } else {
            $compras->cancelar($id);
            $mensagem = "Compra #$id cancelada.";
        }
        if ($this->wantsJson()) {
            $this->json(['message' => $mensagem, 'id' => $id]);
            return;
        }
        $this->redirect('/estoque?aba=compras', 'success', $mensagem);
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
        $quantidade = LoteModel::decimal($input['quantidade'] ?? 0);
        $estoqueMinimo = LoteModel::decimal($input['estoque_minimo'] ?? 5);
        $custoMedio = LoteModel::decimal($input['custo_medio'] ?? 0);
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
            'unidade' => $input['unidade'] ?? 'un',
            'lote' => trim((string) ($input['lote'] ?? '')),
            'validade' => ($input['validade'] ?? '') ?: null,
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
