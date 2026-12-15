<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Logger;
use App\Models\EstoqueModel;
use App\Models\MeuPlanoModel;
use App\Models\PdvModel;
use App\Services\NotificacaoService;
use InvalidArgumentException;

class LojaController extends Controller
{
    public function __construct(
        private readonly MeuPlanoModel $empresa = new MeuPlanoModel(),
        private readonly EstoqueModel $estoque = new EstoqueModel(),
        private readonly PdvModel $pdv = new PdvModel(),
        private readonly NotificacaoService $notificacoes = new NotificacaoService()
    ) {
    }

    public function index(): void
    {
        $empresa = $this->empresa->empresa();
        $produtos = $this->estoque->disponiveisParaVenda();

        $categorias = [];
        foreach ($produtos as $p) {
            $cat = trim((string) ($p['categoria'] ?? 'Geral')) ?: 'Geral';
            $categorias[$cat] = true;
        }

        $this->render('loja/index', [
            'title' => (string) ($empresa['nome_fantasia'] ?: 'Cardápio Online — Gestão Inteligente'),
            'empresa' => $empresa,
            'produtos' => $produtos,
            'categorias' => array_keys($categorias),
            'taxaEntrega' => 6.00,
        ], null);
    }

    public function pedir(): void
    {
        $input = $this->input();
        $clienteNome = trim((string) ($input['cliente_nome'] ?? ''));
        $clienteTelefone = trim((string) ($input['cliente_telefone'] ?? ''));
        $endereco = trim((string) ($input['endereco_entrega'] ?? ''));

        if ($clienteNome === '') {
            throw new InvalidArgumentException('Informe seu nome para continuar o pedido.');
        }
        if ($endereco === '') {
            throw new InvalidArgumentException('Informe o endereço completo para entrega.');
        }

        $itens = [];
        if (isset($input['itens']) && is_array($input['itens'])) {
            $itens = $input['itens'];
        } elseif (!empty($input['produto_id']) && is_array($input['produto_id'])) {
            $quantidades = is_array($input['quantidade'] ?? null) ? $input['quantidade'] : [];
            foreach ($input['produto_id'] as $idx => $pid) {
                $idProd = (int) $pid;
                $qtd = (int) ($quantidades[$idx] ?? 0);
                if ($idProd > 0 && $qtd > 0) {
                    $itens[] = [
                        'produto_id' => $idProd,
                        'quantidade' => $qtd,
                    ];
                }
            }
        }

        if (empty($itens)) {
            throw new InvalidArgumentException('Adicione pelo menos um item ao carrinho antes de finalizar.');
        }

        $obsUsuario = trim((string) ($input['observacao'] ?? ''));
        $obsFinal = '[Cardápio Online]';
        if ($clienteTelefone !== '') {
            $obsFinal .= ' Tel: ' . $clienteTelefone;
        }
        if ($obsUsuario !== '') {
            $obsFinal .= ' • ' . $obsUsuario;
        }

        $pedidoId = $this->pdv->criarVenda([
            'tipo' => 'delivery',
            'cliente_nome' => $clienteNome,
            'cliente_telefone' => $clienteTelefone,
            'endereco_entrega' => $endereco,
            'forma_pagamento' => (string) ($input['forma_pagamento'] ?? 'pix'),
            'taxa_entrega' => 6.00,
            'desconto' => 0.0,
            'observacao' => $obsFinal,
            'enviar_kds' => 1,
            'finalizar_agora' => 0,
            'origem' => 'loja_online',
        ], $itens, null);

        $pedido = $this->pdv->findWithItems($pedidoId);
        if ($pedido !== null) {
            $this->notificacoes->dispararEventoPedido('novo_pedido', $pedido, $clienteTelefone, null);
        }
        Logger::info('loja', 'novo_pedido_online', sprintf('Pedido online %s recebido de %s', (string) ($pedido['numero_pedido'] ?? '#' . $pedidoId), $clienteNome));

        if ($this->wantsJson()) {
            $this->json([
                'message' => 'Pedido recebido com sucesso! Já foi enviado para a cozinha e para o Delivery.',
                'id' => $pedidoId,
                'numero_pedido' => $pedido['numero_pedido'] ?? ('#' . $pedidoId),
                'total' => (float) ($pedido['total'] ?? 0),
            ], 201);
            return;
        }

        $this->redirect(
            '/loja?pedido=' . urlencode((string) ($pedido['numero_pedido'] ?? ('#' . $pedidoId))),
            'success',
            sprintf('Pedido %s recebido! Já está em preparo na cozinha.', (string) ($pedido['numero_pedido'] ?? ('#' . $pedidoId)))
        );
    }
}
