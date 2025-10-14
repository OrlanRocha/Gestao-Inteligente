<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\UserModel;
use InvalidArgumentException;

class UserController extends Controller
{
    private UserModel $users;

    public function __construct()
    {
        $this->users = new UserModel();
    }

    public function index(): void
    {
        $this->render('users/list', [
            'title' => 'Usuários',
            'users' => $this->users->all(),
        ]);
    }

    public function show(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $user = $this->users->find($id);

        if (!$user) {
            $this->json(['message' => 'Usuário não encontrado'], 404);
            return;
        }

        $this->json(['data' => $user]);
    }

    public function store(): void
    {
        $nome = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $senha = $_POST['senha'] ?? '';

        if ($nome === '' || $email === '' || $senha === '') {
            throw new InvalidArgumentException('Nome, e-mail e senha são obrigatórios');
        }

        $id = $this->users->create([
            'nome' => $nome,
            'email' => $email,
            'senha' => $senha,
        ]);

        $this->json([
            'message' => 'Usuário cadastrado com sucesso',
            'id' => $id,
        ], 201);
    }
}
