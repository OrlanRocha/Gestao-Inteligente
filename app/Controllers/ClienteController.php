<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\ClienteModel;
use InvalidArgumentException;

class ClienteController extends Controller
{
    public function __construct(private readonly ClienteModel $clientes = new ClienteModel())
    {
    }

    public function index(array $params = []): void
    {
        $clientes = $this->clientes->all();

        if ($this->wantsJson()) {
            $this->json(['data' => $clientes]);
            return;
        }

        $this->render('clientes/index', [
            'title' => 'Clientes',
            'clientes' => $clientes,
        ], 'layouts/main');
    }

    public function store(array $params = []): void
    {
        $dados = $this->validar();
        $id = $this->clientes->create($dados);

        $this->json([
            'message' => 'Cliente cadastrado com sucesso',
            'id' => $id,
        ], 201);
    }

    private function validar(): array
    {
        $razao = trim($_POST['razao_social'] ?? '');
        $documento = preg_replace('/\D+/', '', $_POST['documento'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $telefone = trim($_POST['telefone'] ?? '');

        if ($razao === '' || $documento === '') {
            throw new InvalidArgumentException('Razão social e documento são obrigatórios');
        }

        return [
            'razao_social' => $razao,
            'documento' => $documento,
            'email' => $email,
            'telefone' => $telefone,
        ];
    }
}
