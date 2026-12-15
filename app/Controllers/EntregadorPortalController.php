<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\DeliveryModel;
use App\Models\MeuPlanoModel;
use App\Models\MotoboyModel;
use App\Models\PdvModel;
use App\Services\NotificacaoService;
use InvalidArgumentException;

class EntregadorPortalController extends Controller
{
    public function __construct(
        private readonly MotoboyModel $motoboys = new MotoboyModel(),
        private readonly DeliveryModel $delivery = new DeliveryModel(),
        private readonly PdvModel $pdv = new PdvModel(),
        private readonly MeuPlanoModel $empresa = new MeuPlanoModel(),
        private readonly NotificacaoService $notificacoes = new NotificacaoService()
    ) {
    }

    public function index(): void
    {
        $uid = (int) (Auth::id() ?? 0);
        $isGestor = Auth::isSuperAdmin() || Auth::isLojista() || Auth::role() === 'gerente';
        $dados = $this->motoboys->entregasDoDiaParaUsuario($uid, $isGestor);
        $perfilMotoboy = $this->motoboys->findByUsuarioId($uid);
        $emp = $this->empresa->empresa();

        $totalTaxasHoje = 0.0;
        $totalEntregueHoje = 0.0;
        foreach ($dados['concluidas'] as $c) {
            $totalTaxasHoje += (float) ($c['taxa_entrega'] ?? 0);
            $totalEntregueHoje += (float) ($c['total'] ?? 0);
        }

        if ($this->wantsJson()) {
            $this->json([
                'data' => $dados,
                'motoboy' => $perfilMotoboy,
                'totais' => [
                    'taxas_hoje' => $totalTaxasHoje,
                    'entregue_hoje' => $totalEntregueHoje,
                ],
            ]);
            return;
        }

        $this->render('entregador/index', [
            'title' => 'Portal do Motoboy — Entregas & Rotas',
            'ativas' => $dados['ativas'],
            'disponiveis' => $dados['disponiveis'],
            'concluidas' => $dados['concluidas'],
            'perfilMotoboy' => $perfilMotoboy,
            'enderecoLoja' => (string) ($emp['endereco'] ?: 'Av. Paulista, 1000 - São Paulo/SP'),
            'nomeLoja' => (string) ($emp['nome_fantasia'] ?: ($emp['razao_social'] ?? 'Loja GEIN')),
            'totalTaxasHoje' => $totalTaxasHoje,
            'totalEntregueHoje' => $totalEntregueHoje,
            'isGestor' => $isGestor,
        ]);
    }

    public function aceitar(array $params = []): void
    {
        $pedidoId = (int) ($params['id'] ?? 0);
        $uid = (int) (Auth::id() ?? 0);
        if ($pedidoId <= 0 || $uid <= 0) {
            throw new InvalidArgumentException('Pedido inválido.');
        }

        $this->delivery->atribuirMotoboy($pedidoId, $uid, 'em_retirada');
        $this->pdv->atualizarStatus($pedidoId, 'em_retirada', $uid);
        $this->motoboys->atualizarDisponibilidadePorUsuario($uid, 'em_rota');

        $this->redirect('/minhas-entregas', 'success', 'Pedido aceito e atribuído à sua rota!');
    }

    public function iniciarRota(array $params = []): void
    {
        $pedidoId = (int) ($params['id'] ?? 0);
        $uid = (int) (Auth::id() ?? 0);
        if ($pedidoId <= 0) {
            throw new InvalidArgumentException('Pedido inválido.');
        }

        $input = $this->input();
        $lat = isset($input['lat']) && $input['lat'] !== '' ? (float) $input['lat'] : null;
        $lng = isset($input['lng']) && $input['lng'] !== '' ? (float) $input['lng'] : null;

        $this->delivery->atribuirMotoboy($pedidoId, $uid ?: null, 'a_caminho');
        $this->pdv->atualizarStatus($pedidoId, 'saiu_entrega', $uid ?: null);
        $this->motoboys->registrarLocalizacaoPedido($pedidoId, 'inicio', $lat, $lng, $uid ?: null);
        if ($uid > 0) {
            $this->motoboys->atualizarDisponibilidadePorUsuario($uid, 'em_rota');
        }

        $detalhe = $this->delivery->findDetailed($pedidoId);
        if ($detalhe !== null) {
            $this->notificacoes->dispararEventoPedido(
                'delivery_rota',
                $detalhe,
                (string) ($detalhe['cliente_telefone'] ?? ''),
                (string) ($detalhe['cliente_email'] ?? '')
            );
        }

        $gpsInfo = ($lat !== null && $lng !== null) ? ' (GPS de saída registrado!)' : '';
        $this->redirect('/minhas-entregas', 'success', 'Rota iniciada! O cliente foi notificado.' . $gpsInfo);
    }

    public function concluirEntrega(array $params = []): void
    {
        $pedidoId = (int) ($params['id'] ?? 0);
        $uid = (int) (Auth::id() ?? 0);
        if ($pedidoId <= 0) {
            throw new InvalidArgumentException('Pedido inválido.');
        }

        $input = $this->input();
        $lat = isset($input['lat']) && $input['lat'] !== '' ? (float) $input['lat'] : null;
        $lng = isset($input['lng']) && $input['lng'] !== '' ? (float) $input['lng'] : null;

        $this->delivery->atribuirMotoboy($pedidoId, $uid ?: null, 'entregue');
        $this->pdv->atualizarStatus($pedidoId, 'concluido', $uid ?: null);
        $this->motoboys->registrarLocalizacaoPedido($pedidoId, 'entrega', $lat, $lng, $uid ?: null);
        if ($uid > 0) {
            $this->motoboys->atualizarDisponibilidadePorUsuario($uid, 'disponivel');
        }

        $detalhe = $this->delivery->findDetailed($pedidoId);
        if ($detalhe !== null) {
            $this->notificacoes->dispararEventoPedido(
                'status_pedido',
                $detalhe,
                (string) ($detalhe['cliente_telefone'] ?? ''),
                (string) ($detalhe['cliente_email'] ?? '')
            );
        }

        $gpsInfo = ($lat !== null && $lng !== null) ? ' (GPS da entrega registrado!)' : '';
        $this->redirect('/minhas-entregas', 'success', 'Entrega concluída com sucesso!' . $gpsInfo);
    }

    public function disponibilidade(): void
    {
        $uid = (int) (Auth::id() ?? 0);
        $input = $this->input();
        $st = trim((string) ($input['status_disponibilidade'] ?? 'disponivel'));
        if ($uid > 0) {
            $this->motoboys->atualizarDisponibilidadePorUsuario($uid, $st);
        }
        $this->redirect('/minhas-entregas', 'success', 'Status de disponibilidade atualizado!');
    }
}
