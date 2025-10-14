<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\DashboardModel;

class HomeController extends Controller
{
    public function __construct(private readonly DashboardModel $dashboard = new DashboardModel())
    {
    }

    public function index(array $params = []): void
    {
        $this->render('home/index', [
            'title' => 'Gestão Inteligente',
            'metrics' => $this->dashboard->overview(),
            'latestUsers' => $this->dashboard->latestUsers(),
            'latestClients' => $this->dashboard->latestClients(),
        ], 'layouts/main');
    }
}
