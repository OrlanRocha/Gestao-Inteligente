<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\DeliveryModel;
use App\Models\PdvModel;
use App\Services\NotificacaoService;
use InvalidArgumentException;

class DeliveryController extends Controller
{
    public function __construct(
        private readonly DeliveryModel $delivery = new DeliveryModel(),
        private readonly PdvModel $pdv = new PdvModel(),
        private readonly NotificacaoService $notificacoes = new NotificacaoService()
    ) {
    }

    public function index(): void
    {
        $pedidos = $this->delivery->pedidosDelivery();
        $motoboys = $this->delivery->motoboysDisponiveis();

        if ($this->wantsJson()) {
            $this->json([
                'data' => $pedidos,
                'motoboys' => $motoboys,
            ]);
            return;
        }

        $porStatus = [];
        foreach (array_keys(DeliveryModel::COLUNAS_KANBAN) as $statusKey) {
            $porStatus[$statusKey] = [];
        }
        foreach ($pedidos as $pedido) {
            $st = (string) ($pedido['status'] ?? 'aberto');
            if (!isset($porStatus[$st])) {
                $porStatus['aberto'][] = $pedido;
            } else {
                $porStatus[$st][] = $pedido;
            }
        }

        $this->render('delivery/index', [
            'title' => 'Delivery — Quadro Kanban',
            'pedidos' => $pedidos,
            'porStatus' => $porStatus,
            'colunas' => DeliveryModel::COLUNAS_KANBAN,
            'statusMotoboy' => DeliveryModel::STATUS_MOTOBOY,
            'motoboys' => $motoboys,
        ]);
    }

    public function show(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $pedido = $this->delivery->findDetailed($id);
        if ($pedido === null) {
            $this->json(['erro' => 'Pedido não encontrado.'], 404);
            return;
        }

        $this->json(['data' => $pedido]);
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
            throw new InvalidArgumentException('Informe o novo status.');
        }

        $this->pdv->atualizarStatus($id, $status, Auth::id());
        $atualizado = $this->delivery->findDetailed($id);
        if ($atualizado !== null) {
            $evento = $status === 'saiu_entrega' ? 'delivery_rota' : 'status_pedido';
            $this->notificacoes->dispararEventoPedido(
                $evento,
                $atualizado,
                (string) ($atualizado['cliente_telefone'] ?? ''),
                (string) ($atualizado['cliente_email'] ?? '')
            );
        }

        if ($this->wantsJson()) {
            $this->json([
                'message' => 'Status do pedido atualizado.',
                'data' => $atualizado,
            ]);
            return;
        }

        $this->redirect('/delivery', 'success', 'Status do pedido atualizado!');
    }

    public function updateMotoboy(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Pedido inválido.');
        }

        $input = $this->input();
        $motoboyRaw = $input['motoboy_id'] ?? null;
        $motoboyId = ($motoboyRaw !== null && $motoboyRaw !== '' && (int) $motoboyRaw > 0)
            ? (int) $motoboyRaw
            : null;
        $statusMotoboy = trim((string) ($input['status_motoboy'] ?? 'aguardando'));

        $this->delivery->atribuirMotoboy($id, $motoboyId, $statusMotoboy);
        $atualizado = $this->delivery->findDetailed($id);
        if ($atualizado !== null && in_array($statusMotoboy, ['a_caminho', 'em_rota'], true)) {
            $this->notificacoes->dispararEventoPedido(
                'delivery_rota',
                $atualizado,
                (string) ($atualizado['cliente_telefone'] ?? ''),
                (string) ($atualizado['cliente_email'] ?? '')
            );
        }

        if ($this->wantsJson()) {
            $this->json([
                'message' => 'Motoboy e status atualizados com sucesso.',
                'data' => $atualizado,
            ]);
            return;
        }

        $this->redirect('/delivery', 'success', 'Atribuição de motoboy atualizada!');
    }
}
