<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\PdvModel;
use App\Services\NotificacaoService;
use InvalidArgumentException;

class KdsController extends Controller
{
    public function __construct(
        private readonly PdvModel $pdv = new PdvModel(),
        private readonly NotificacaoService $notificacoes = new NotificacaoService()
    ) {
    }

    public function index(): void
    {
        $pedidos = $this->pdv->pedidosKds();

        if ($this->wantsJson()) {
            $this->json(['data' => $pedidos]);
            return;
        }

        $grupos = [
            'pendente' => [],
            'em_preparo' => [],
            'pronto' => [],
        ];

        foreach ($pedidos as $pedido) {
            $st = (string) ($pedido['kds_status'] ?? 'pendente');
            if (isset($grupos[$st])) {
                $grupos[$st][] = $pedido;
            }
        }

        $this->render('kds/index', [
            'title' => 'KDS — Monitor de Cozinha',
            'grupos' => $grupos,
            'totalFila' => count($pedidos),
        ]);
    }

    public function updateStatus(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Pedido inválido.');
        }

        $input = $this->input();
        $kdsStatus = trim((string) ($input['kds_status'] ?? ''));
        if ($kdsStatus === '') {
            throw new InvalidArgumentException('Informe o novo status do KDS.');
        }

        $this->pdv->atualizarKdsStatus($id, $kdsStatus);
        if ($kdsStatus === 'pronto') {
            $pedido = $this->pdv->findWithItems($id);
            if ($pedido !== null) {
                $this->notificacoes->dispararEventoPedido('pedido_pronto', $pedido);
            }
        }

        if ($this->wantsJson()) {
            $this->json(['message' => 'Status KDS atualizado.', 'kds_status' => $kdsStatus]);
            return;
        }

        $this->redirect('/kds', 'success', 'Status da cozinha atualizado!');
    }
}
