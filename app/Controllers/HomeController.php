<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\DashboardModel;
use App\Models\PlanoModel;
use App\Models\SiteConfigModel;

class HomeController extends Controller
{
    public function __construct(
        private readonly DashboardModel $dashboard = new DashboardModel(),
        private readonly PlanoModel $planos = new PlanoModel(),
        private readonly SiteConfigModel $siteConfig = new SiteConfigModel()
    ) {
    }

    public function index(): void
    {
        $cfg = $this->siteConfig->all();

        $this->render('home/index', [
            'title' => trim(($cfg['hero_titulo'] ?? 'Gestão Inteligente') . ' — ' . ($cfg['hero_subtitulo'] ?? '')),
            'metrics' => $this->dashboard->overview(),
            'planos' => $this->planos->all(),
            'siteConfig' => $cfg,
        ], 'layouts/site');
    }
}
