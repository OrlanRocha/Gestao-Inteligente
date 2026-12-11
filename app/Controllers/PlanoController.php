<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\PlanoModel;

class PlanoController extends Controller
{
    public function __construct(private readonly PlanoModel $planos = new PlanoModel())
    {
    }

    public function index(): void
    {
        $planos = $this->planos->all();

        if ($this->wantsJson()) {
            $this->json(['data' => $planos]);
            return;
        }

        $this->render('planos/index', [
            'title' => 'Planos — Gestão Inteligente',
            'planos' => $planos,
        ], 'layouts/auth');
    }
}
