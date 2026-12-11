<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\DashboardModel;
use App\Models\PlanoModel;

class HomeController extends Controller
{
    public function __construct(
        private readonly DashboardModel $dashboard = new DashboardModel(),
        private readonly PlanoModel $planos = new PlanoModel()
    ) {
    }

    public function index(): void
    {
        $this->render('home/index', [
            'title' => 'Gestão Inteligente — Cuidando do seu negócio',
            'metrics' => $this->dashboard->overview(),
            'planos' => $this->planos->all(),
        ], 'layouts/site');
    }
}
