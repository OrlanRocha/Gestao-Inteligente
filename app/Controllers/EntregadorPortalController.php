<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\DeliveryModel;
use App\Models\MeuPlanoModel;
use App\Models\MotoboyModel;
use App\Services\NotificacaoService;
use InvalidArgumentException;

class EntregadorPortalController extends Controller
{
    public function __construct(
        private readonly MotoboyModel $motoboys = new MotoboyModel(),
        private readonly DeliveryModel $delivery = new DeliveryModel(),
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
        if (!Auth::can('rastreamento')) {
            foreach ($dados as &$grupo) foreach ($grupo as &$linha) {
                foreach (array_keys($linha) as $k) if (preg_match('/_(lat|lng)$/',$k)) unset($linha[$k]);
            }
            unset($grupo,$linha);
            foreach (array_keys($perfilMotoboy ?? []) as $k) if (preg_match('/_(lat|lng)$/',$k)) unset($perfilMotoboy[$k]);
        }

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
            'usuarioAtual' => $uid,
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

    public function posicao(array $params): void
    {
        if (!Auth::canEdit('rastreamento') || !\App\Core\Session::verifyCsrf($_POST['csrf'] ?? null)
            || (string)($_POST['_uo'] ?? '')!==(string)Auth::unidade()) throw new InvalidArgumentException('Confira o acesso e a filial.');
        $lat=$lng=null;
        if (empty($_POST['parar'])) {
            $lat=filter_var($_POST['lat'] ?? '',FILTER_VALIDATE_FLOAT);
            $lng=filter_var($_POST['lng'] ?? '',FILTER_VALIDATE_FLOAT);
            if ($lat===false || $lng===false) throw new InvalidArgumentException('Confira o GPS.');
        }
        $this->motoboys->posicao((int)$params['id'],Auth::id(),$lat,$lng);
        $this->json(['ok'=>true]);
    }

    public function aceitar(array $params = []): void
    {
        $pedidoId = (int) ($params['id'] ?? 0);
        $uid = (int) (Auth::id() ?? 0);
        if ($pedidoId <= 0 || $uid <= 0) {
            throw new InvalidArgumentException('Pedido inválido.');
        }

        $this->delivery->avancarEntrega($pedidoId, $uid, 'aceitar');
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

        if (!Auth::canEdit('rastreamento')) $lat=$lng=null;
        if (abs($lat ?? 0)>90 || abs($lng ?? 0)>180) throw new InvalidArgumentException('Localização inválida.');
        $this->delivery->avancarEntrega($pedidoId, $uid, 'iniciar');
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

        if (!Auth::canEdit('rastreamento')) $lat=$lng=null;
        if (abs($lat ?? 0)>90 || abs($lng ?? 0)>180) throw new InvalidArgumentException('Localização inválida.');
        $this->delivery->avancarEntrega($pedidoId, $uid, 'concluir');
        $this->motoboys->posicao($pedidoId,$uid,null,null);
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
