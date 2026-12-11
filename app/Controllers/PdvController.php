<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\ClienteModel;
use App\Models\EstoqueModel;
use App\Models\PdvModel;
use InvalidArgumentException;

class PdvController extends Controller
{
    public function __construct(
        private readonly PdvModel $pdv = new PdvModel(),
        private readonly EstoqueModel $estoque = new EstoqueModel(),
        private readonly ClienteModel $clientes = new ClienteModel()
    ) {
    }

    public function index(): void
    {
        $abertas = $this->pdv->vendasAbertas();
        $historico = $this->pdv->historico();
        $totais = $this->pdv->totaisDoDia();

        if ($this->wantsJson()) {
            $this->json([
                'data' => [
                    'totais' => $totais,
                    'abertas' => $abertas,
                    'historico' => $historico,
                ],
            ]);
            return;
        }

        $this->render('pdv/index', [
            'title' => 'POS — Ponto de Venda',
            'abertas' => $abertas,
            'historico' => $historico,
            'totais' => $totais,
            'produtos' => $this->estoque->disponiveisParaVenda(),
            'clientes' => $this->clientes->all(),
        ]);
    }

    public function store(): void
    {
        $input = $this->input();

        $itens = [];
        if (isset($input['itens']) && is_array($input['itens'])) {
            $itens = $input['itens'];
        } elseif (!empty($input['produto_id']) && is_array($input['produto_id'])) {
            $quantidades = is_array($input['quantidade'] ?? null) ? $input['quantidade'] : [];
            foreach ($input['produto_id'] as $idx => $prodId) {
                $pid = (int) $prodId;
                $qtd = (int) ($quantidades[$idx] ?? 0);
                if ($pid > 0 && $qtd > 0) {
                    $itens[] = ['produto_id' => $pid, 'quantidade' => $qtd];
                }
            }
        } elseif (!empty($input['produto_id'])) {
            $itens[] = [
                'produto_id' => (int) $input['produto_id'],
                'quantidade' => (int) ($input['quantidade'] ?? 1),
            ];
        }

        if (empty($itens)) {
            throw new InvalidArgumentException('Selecione ao menos um produto e quantidade para registrar o pedido.');
        }

        $id = $this->pdv->criarVenda($input, $itens, Auth::id());

        if ($this->wantsJson()) {
            $this->json([
                'message' => 'Pedido registrado com sucesso.',
                'id' => $id,
                'pedido' => $this->pdv->findWithItems($id),
            ], 201);
            return;
        }

        $this->redirect('/pos', 'success', 'Pedido registrado e estoque atualizado com sucesso!');
    }

    public function updateStatus(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Pedido inválido.');
        }

        $input = $this->input();
        $status = trim((string) ($input['status'] ?? ''));
        if ($status === '') {
            throw new InvalidArgumentException('Informe o novo status do pedido.');
        }

        $this->pdv->atualizarStatus($id, $status, Auth::id());

        if ($this->wantsJson()) {
            $this->json(['message' => 'Status do pedido atualizado.', 'status' => $status]);
            return;
        }

        $this->redirect('/pos', 'success', 'Status do pedido atualizado com sucesso!');
    }
}
