<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\ClienteModel;
use InvalidArgumentException;

class ClienteController extends Controller
{
    public function __construct(private readonly ClienteModel $clientes = new ClienteModel())
    {
    }

    public function index(): void
    {
        $search = isset($_GET['q']) ? trim((string) $_GET['q']) : null;
        $clientes = $this->clientes->all($search);

        if ($this->wantsJson()) {
            $this->json(['data' => $clientes]);
            return;
        }

        $this->render('clientes/index', [
            'title' => 'Gestão de Clientes',
            'clientes' => $clientes,
            'search' => $search ?? '',
        ]);
    }

    public function store(): void
    {
        $dados = $this->validar($this->input());
        $id = $this->clientes->create($dados);

        if ($this->wantsJson()) {
            $this->json([
                'message' => 'Cliente cadastrado com sucesso.',
                'id' => $id,
            ], 201);
            return;
        }

        $this->redirect('/clientes', 'success', 'Cliente cadastrado com sucesso!');
    }

    public function update(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Cliente inválido.');
        }

        $dados = $this->validar($this->input());
        $this->clientes->update($id, $dados);

        if ($this->wantsJson()) {
            $this->json(['message' => 'Cliente atualizado com sucesso.']);
            return;
        }

        $this->redirect('/clientes', 'success', 'Cliente atualizado com sucesso!');
    }

    public function destroy(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Cliente inválido.');
        }

        $this->clientes->delete($id);

        if ($this->wantsJson()) {
            $this->json(['message' => 'Cliente removido com sucesso.']);
            return;
        }

        $this->redirect('/clientes', 'success', 'Cliente removido com sucesso.');
    }

    private function validar(array $input): array
    {
        $razao = trim((string) ($input['razao_social'] ?? ''));
        $documento = preg_replace('/\D+/', '', (string) ($input['documento'] ?? ''));
        $email = trim((string) ($input['email'] ?? ''));
        $telefone = trim((string) ($input['telefone'] ?? ''));
        $endereco = trim((string) ($input['endereco'] ?? ''));

        if ($razao === '' || $documento === '') {
            throw new InvalidArgumentException('Razão social/nome e CPF/CNPJ são obrigatórios.');
        }

        return [
            'razao_social' => $razao,
            'documento' => $documento,
            'email' => $email,
            'telefone' => $telefone,
            'endereco' => $endereco,
        ];
    }
}
