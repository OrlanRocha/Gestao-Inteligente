<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\{PlanoModel,RecursosModel};
use App\Core\Session;

class PlanoController extends Controller
{
    public function __construct(private readonly PlanoModel $planos = new PlanoModel())
    {
    }

    private function dados(): array
    {
        $d=$this->input();
        if (!Session::verifyCsrf($d['csrf'] ?? null)) throw new \DomainException('Atualize a página e tente novamente.');
        return $d;
    }

    public function recursos(): void
    {
        $this->render('planos/recursos',['title'=>'Recursos por plano','opcoes'=>(new RecursosModel())->planos()]);
    }

    public function salvar(): void
    {
        $d=$this->dados();
        (new RecursosModel())->configurar((int)($d['id'] ?? 0),$d);
        $this->redirect('/planos/recursos','success','Recursos do plano atualizados.');
    }

    public function filial(): void
    {
        $d=$this->dados();
        $m=new RecursosModel();
        if (isset($d['remover'])) $m->remover((int)$d['remover']);
        else $m->filial((string)($d['nome'] ?? ''),(string)($d['endereco'] ?? ''));
        $this->redirect('/meu-plano','success','Lista de filiais atualizada.');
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
