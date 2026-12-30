<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Models\MotoboyModel;
use InvalidArgumentException;

class MotoboyController extends Controller
{
    public function __construct(
        private readonly MotoboyModel $motoboys = new MotoboyModel()
    ) {
    }

    public function index(): void
    {
        $search = isset($_GET['q']) ? trim((string) $_GET['q']) : null;
        $lista = $this->motoboys->all($search);

        if ($this->wantsJson()) {
            $this->json(['data' => $lista]);
            return;
        }

        $this->render('motoboys/index', [
            'title' => 'Gestão de Motoboys / Entregadores',
            'motoboys' => $lista,
            'equipe'=>(new \App\Models\UserModel())->ativos(),
            'veiculos' => MotoboyModel::VEICULOS,
            'disponibilidades' => MotoboyModel::DISPONIBILIDADE,
            'search' => $search ?? '',
        ]);
    }

    public function store(): void
    {
        $input = $this->input();
        $id = $this->motoboys->create($input);
        Audit::log('motoboys', 'criar_motoboy', sprintf('Cadastrou motoboy #%d (%s)', $id, (string) ($input['nome'] ?? '')));

        if ($this->wantsJson()) {
            $this->json(['message' => 'Motoboy cadastrado com sucesso.', 'id' => $id], 201);
            return;
        }

        $this->redirect('/motoboys', 'success', 'Motoboy cadastrado com sucesso!');
    }

    public function update(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Motoboy inválido.');
        }

        $this->motoboys->update($id, $this->input());
        Audit::log('motoboys', 'editar_motoboy', sprintf('Atualizou motoboy #%d', $id));

        if ($this->wantsJson()) {
            $this->json(['message' => 'Motoboy atualizado com sucesso.']);
            return;
        }

        $this->redirect('/motoboys', 'success', 'Dados do motoboy atualizados!');
    }

    public function destroy(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Motoboy inválido.');
        }

        $this->motoboys->delete($id);
        Audit::log('motoboys', 'excluir_motoboy', sprintf('Removeu motoboy #%d', $id));

        if ($this->wantsJson()) {
            $this->json(['message' => 'Motoboy removido com sucesso.']);
            return;
        }

        $this->redirect('/motoboys', 'success', 'Motoboy removido com sucesso.');
    }
}
