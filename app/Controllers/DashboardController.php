<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\DashboardModel;
use App\Models\EstoqueModel;
use App\Models\PontoModel;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardModel $dashboard = new DashboardModel(),
        private readonly EstoqueModel $estoque = new EstoqueModel(),
        private readonly PontoModel $ponto = new PontoModel()
    ) {
    }

    public function index(array $params = []): void
    {
        $this->render('dashboard/index', [
            'title' => 'Dashboard',
            'metrics' => $this->dashboard->overview(),
            'recentUsers' => $this->dashboard->latestUsers(),
            'recentClients' => $this->dashboard->latestClients(),
            'recentStock' => $this->estoque->movimentacoesRecentes(5),
            'openShifts' => $this->ponto->abertos(),
        ], 'layouts/main');
    }
}
