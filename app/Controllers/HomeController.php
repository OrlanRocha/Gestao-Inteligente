<?php

namespace App\Controllers;

use App\Core\Controller;

class HomeController extends Controller
{
    public function index(): void
    {
        $this->render('users/list', [
            'title' => 'Gestão Inteligente',
            'users' => [],
        ]);
    }
}
