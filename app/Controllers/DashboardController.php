<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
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

        if (!\App\Core\Auth::can('financeiro') && !\App\Core\Auth::can('relatorios') && !\App\Core\Auth::isDono()) {
            $data['metrics']['faturamentoDia']=0;
            $data['chart7Days']=$data['chartCanais']=[];
        }
        foreach (['usuarios'=>'recentUsers','clientes'=>'recentClients','estoque'=>'lowStock','ponto'=>'openShifts','pos'=>'openOrders'] as $perm=>$key) {
            if (!\App\Core\Auth::can($perm)) $data[$key]=[];
        }
        if (!\App\Core\Auth::can('estoque')) $data['recentStock']=[];
        if ($this->wantsJson()) {
            $this->json(['data' => $data]);
            return;
        }

        if (\App\Core\Auth::isDono()) {
            $data['passos']=$this->dashboard->primeirosPassos(\App\Core\Auth::id());
        }
        $this->render('dashboard/index', $data);
    }
}
