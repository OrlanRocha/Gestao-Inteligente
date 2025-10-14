<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\PlanoModel;

class PlanoController extends Controller
{
    public function __construct(private readonly PlanoModel $planos = new PlanoModel())
    {
    }

    public function index(array $params = []): void
    {
        $this->render('planos/index', [
            'title' => 'Planos',
            'planos' => $this->planos->all(),
        ], 'layouts/main');
    }
}
