<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth,Controller,Session};
use App\Models\GuiaModel;
use App\Models\DashboardModel;
use App\Models\EstoqueModel;
use App\Models\PdvModel;
use App\Models\PontoModel;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardModel $dashboard = new DashboardModel(),
        private readonly EstoqueModel $estoque = new EstoqueModel(),
        private readonly PontoModel $ponto = new PontoModel(),
        private readonly PdvModel $pdv = new PdvModel()
    ) {
    }

    public function salvarGuia(): void
    {
        $d = $this->input();
        if (!Session::verifyCsrf($d['csrf'] ?? null) || (string)($d['_uo'] ?? '') !== (string)Auth::unidade()) {
            $this->json(['erro'=>'Atualize a página antes de continuar.'],403);
            return;
        }
        $alteracoes = is_array($d['alteracoes'] ?? null) ? $d['alteracoes'] : [];
        $estado = (new GuiaModel())->salvar(Auth::id(), $alteracoes, ($d['importar'] ?? false) === true);
        $this->json(['estado'=>$estado]);
    }

    public function index(): void
    {
        if (\App\Core\Auth::plataforma()) {
            $this->redirect('/plataforma');
            return;
        }
        $data = [
            'title' => 'Visão geral',
            'metrics' => $this->dashboard->overview(),
            'recentUsers' => $this->dashboard->latestUsers(5),
            'recentClients' => $this->dashboard->latestClients(5),
            'lowStock' => $this->dashboard->lowStockProducts(5),
            'recentStock' => $this->estoque->movimentacoesRecentes(6),
            'openShifts' => $this->ponto->abertos(),
            'openOrders' => $this->pdv->vendasAbertas(5),
            'chart7Days' => $this->dashboard->faturamentoUltimos7Dias(),
            'chartCanais' => $this->dashboard->vendasPorCanal(),
        ];

        header('Cache-Control: private, no-store');
        foreach (['usuarios'=>'usuarios','clientes'=>'clientes','produtos'=>'estoque','estoqueBaixo'=>'estoque',
            'mensagensNaoLidas'=>'mensagens','pedidosAbertos'=>'pos','assinaturasAtivas'=>'meu_plano'] as $campo=>$modulo) {
            if (!Auth::can($modulo)) $data['metrics'][$campo]=0;
        }
        if (!\App\Core\Auth::can('financeiro') && !\App\Core\Auth::can('relatorios') && !\App\Core\Auth::isDono()) {
            $data['metrics']['faturamentoDia']=0;
            $data['chart7Days']=$data['chartCanais']=[];
        }
        foreach (['usuarios'=>'recentUsers','clientes'=>'recentClients','estoque'=>'lowStock','ponto'=>'openShifts','pos'=>'openOrders'] as $perm=>$key) {
            if (!\App\Core\Auth::can($perm)) $data[$key]=[];
        }
        if (!\App\Core\Auth::can('estoque')) $data['recentStock']=[];
        if (Auth::isDono()) {
            header('Cache-Control: no-store');
            $data['progresso']=(new GuiaModel())->carregar(Auth::id());
        }
        if ($this->wantsJson()) {
            $this->json(['data' => $data]);
            return;
        }

        $this->render('dashboard/index', $data);
    }
}
