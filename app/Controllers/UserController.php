<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\UserModel;
use InvalidArgumentException;

class UserController extends Controller
{
    public function __construct(private readonly UserModel $users = new UserModel())
    {
    }

    public function index(): void
    {
        $users = $this->users->all();

        if ($this->wantsJson()) {
            $this->json(['data' => $users]);
            return;
        }

        $this->render('users/list', [
            'title' => 'Gestão de Usuários',
            'users' => $users,
        ]);
    }

    public function show(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        $user = $this->users->find($id);

        if (!$user) {
            $this->json(['erro' => 'Usuário não encontrado.'], 404);
            return;
        }

        $this->json(['data' => $user]);
    }

    public function store(): void
    {
        $input = $this->input();
        $nome = trim((string) ($input['nome'] ?? ''));
        $email = trim((string) ($input['email'] ?? ''));
        $senha = (string) ($input['senha'] ?? '');
        $cpf = trim((string) ($input['cpf'] ?? ''));
        $perfil = trim((string) ($input['perfil'] ?? 'operador'));

        if ($nome === '' || $email === '' || strlen($senha) < 6) {
            throw new InvalidArgumentException('Nome, e-mail e senha (mínimo 6 caracteres) são obrigatórios.');
        }

        $id = $this->users->create([
            'nome' => $nome,
            'cpf' => $cpf,
            'email' => $email,
            'senha' => $senha,
            'perfil' => $perfil,
        ]);

        if ($this->wantsJson()) {
            $this->json([
                'message' => 'Usuário cadastrado com sucesso.',
                'id' => $id,
            ], 201);
            return;
        }

        $this->redirect('/usuarios', 'success', 'Usuário cadastrado com sucesso!');
    }

    public function update(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Usuário inválido.');
        }

        $input = $this->input();
        $this->users->update($id, $input);

        if ($this->wantsJson()) {
            $this->json(['message' => 'Usuário atualizado com sucesso.']);
            return;
        }

        $this->redirect('/usuarios', 'success', 'Usuário atualizado com sucesso!');
    }

    public function destroy(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Usuário inválido.');
        }

        if ($id === Auth::id()) {
            throw new InvalidArgumentException('Você não pode excluir o próprio usuário logado.');
        }

        $this->users->delete($id);

        if ($this->wantsJson()) {
            $this->json(['message' => 'Usuário removido com sucesso.']);
            return;
        }

        $this->redirect('/usuarios', 'success', 'Usuário removido com sucesso.');
    }
}
