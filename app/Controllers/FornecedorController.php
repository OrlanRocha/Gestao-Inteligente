<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Logger;
use App\Models\FornecedorModel;
use InvalidArgumentException;

class FornecedorController extends Controller
{
    public function __construct(
        private readonly FornecedorModel $fornecedores = new FornecedorModel()
    ) {
    }

    public function index(): void
    {
        $search = isset($_GET['q']) ? trim((string) $_GET['q']) : null;
        $lista = $this->fornecedores->all($search);

        if ($this->wantsJson()) {
            $this->json(['data' => $lista]);
            return;
        }

        $this->render('fornecedores/index', [
            'title' => 'Gestão de Fornecedores',
            'fornecedores' => $lista,
            'search' => $search ?? '',
        ]);
    }

    public function store(): void
    {
        $input = $this->input();
        $id = $this->fornecedores->create($input);
        Logger::info('fornecedores', 'criou_fornecedor', sprintf('Cadastrou fornecedor #%d (%s)', $id, (string) ($input['razao_social'] ?? '')));

        if ($this->wantsJson()) {
            $this->json(['message' => 'Fornecedor cadastrado com sucesso.', 'id' => $id], 201);
            return;
        }

        $this->redirect('/fornecedores', 'success', 'Fornecedor cadastrado com sucesso!');
    }

    public function update(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Fornecedor inválido.');
        }

        $input = $this->input();
        $this->fornecedores->update($id, $input);
        Logger::info('fornecedores', 'editou_fornecedor', sprintf('Atualizou fornecedor #%d', $id));

        if ($this->wantsJson()) {
            $this->json(['message' => 'Fornecedor atualizado com sucesso.']);
            return;
        }

        $this->redirect('/fornecedores', 'success', 'Fornecedor atualizado com sucesso!');
    }

    public function destroy(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Fornecedor inválido.');
        }

        $this->fornecedores->delete($id);
        Logger::info('fornecedores', 'excluiu_fornecedor', sprintf('Removeu fornecedor #%d', $id));

        if ($this->wantsJson()) {
            $this->json(['message' => 'Fornecedor removido com sucesso.']);
            return;
        }

        $this->redirect('/fornecedores', 'success', 'Fornecedor removido com sucesso.');
    }
}
