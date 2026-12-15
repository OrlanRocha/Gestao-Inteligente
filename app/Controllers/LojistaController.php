<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Models\LojistaModel;
use App\Models\PlanoModel;
use InvalidArgumentException;

class LojistaController extends Controller
{
    public function __construct(
        private readonly LojistaModel $lojistas = new LojistaModel(),
        private readonly PlanoModel $planos = new PlanoModel()
    ) {
    }

    public function index(): void
    {
        $search = isset($_GET['q']) ? trim((string) $_GET['q']) : null;
        $lista = $this->lojistas->all($search);
        $resumo = $this->lojistas->resumoPorStatus();
        $planos = $this->planos->all();

        if ($this->wantsJson()) {
            $this->json(['data' => $lista, 'resumo' => $resumo]);
            return;
        }

        $this->render('lojistas/index', [
            'title' => 'Gestão de Lojistas (Comércios)',
            'lojistas' => $lista,
            'resumo' => $resumo,
            'planos' => $planos,
            'search' => $search ?? '',
        ]);
    }

    public function store(): void
    {
        $input = $this->input();
        $id = $this->lojistas->create($input);
        Audit::log('lojistas', 'criar_lojista', sprintf('Cadastrou lojista #%d (%s)', $id, (string) ($input['nome_fantasia'] ?? '')));

        if ($this->wantsJson()) {
            $this->json(['message' => 'Lojista cadastrado com sucesso.', 'id' => $id], 201);
            return;
        }

        $this->redirect('/lojistas', 'success', 'Lojista cadastrado com sucesso!');
    }

    public function update(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Lojista inválido.');
        }

        $this->lojistas->update($id, $this->input());
        Audit::log('lojistas', 'editar_lojista', sprintf('Atualizou lojista #%d', $id));

        if ($this->wantsJson()) {
            $this->json(['message' => 'Lojista atualizado com sucesso.']);
            return;
        }

        $this->redirect('/lojistas', 'success', 'Dados do lojista atualizados com sucesso!');
    }

    public function destroy(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Lojista inválido.');
        }

        $this->lojistas->delete($id);
        Audit::log('lojistas', 'excluir_lojista', sprintf('Removeu lojista #%d', $id));

        if ($this->wantsJson()) {
            $this->json(['message' => 'Lojista removido com sucesso.']);
            return;
        }

        $this->redirect('/lojistas', 'success', 'Lojista removido com sucesso.');
    }
}
