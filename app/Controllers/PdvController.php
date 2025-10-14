<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\PdvModel;

class PdvController extends Controller
{
    public function __construct(private readonly PdvModel $pdv = new PdvModel())
    {
    }

    public function index(array $params = []): void
    {
        $this->render('pdv/index', [
            'title' => 'PDV',
            'abertas' => $this->pdv->vendasAbertas(),
            'historico' => $this->pdv->historico(),
            'totais' => $this->pdv->totaisDoDia(),
        ], 'layouts/main');
    }
}
