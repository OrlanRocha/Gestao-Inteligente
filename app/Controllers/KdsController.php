<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\MeuPlanoModel;
use App\Models\PdvModel;
use App\Services\NotificacaoService;
use InvalidArgumentException;

class KdsController extends Controller
{
    public function __construct(
        private readonly PdvModel $pdv = new PdvModel(),
        private readonly NotificacaoService $notificacoes = new NotificacaoService(),
        private readonly MeuPlanoModel $empresa = new MeuPlanoModel()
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

        $emp = $this->empresa->empresa();
        $this->render('kds/index', [
            'title' => 'KDS — Monitor de Cozinha',
            'grupos' => $grupos,
            'totalFila' => count($pedidos),
            'kdsAlertaAmarelo' => max(1, (int) ($emp['kds_alerta_amarelo_min'] ?? 15)),
            'kdsAlertaVermelho' => max(2, (int) ($emp['kds_alerta_vermelho_min'] ?? 30)),
            'kdsAutoRefreshSeg' => max(5, (int) ($emp['kds_auto_refresh_seg'] ?? 15)),
        ]);
    }

    public function updateStatus(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Pedido inválido.');
        }

        $input = $this->input();
        if (!\App\Core\Session::verifyCsrf($input['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
            throw new InvalidArgumentException('Atualize a tela da cozinha.');
        }
        $kdsStatus = trim((string) ($input['kds_status'] ?? ''));
        if ($kdsStatus === '') {
            throw new InvalidArgumentException('Informe o novo status do KDS.');
        }

        $mudou = $this->pdv->atualizarKdsStatus($id, $kdsStatus);
        if ($mudou && in_array($kdsStatus, ['em_preparo','pronto'], true)) {
            $pedido = $this->pdv->findWithItems($id);
            if ($pedido !== null) {
                $this->notificacoes->dispararEventoPedido($kdsStatus === 'pronto' ? 'pedido_pronto' : 'em_preparo', $pedido);
            }
        }

        if ($this->wantsJson()) {
            $this->json(['message' => 'Status KDS atualizado.', 'kds_status' => $kdsStatus]);
            return;
        }

        $this->redirect('/kds', 'success', 'Status da cozinha atualizado!');
    }
}
