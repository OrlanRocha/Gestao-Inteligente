<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\MeuPlanoModel;
use App\Models\UserModel;
use DomainException;
use InvalidArgumentException;

class UserController extends Controller
{
    public function __construct(
        private readonly UserModel $users = new UserModel(),
        private readonly MeuPlanoModel $meuPlano = new MeuPlanoModel()
    ) {
    }

    public function index(): void
    {
        $allUsers = $this->users->all();
        // Dono do comércio visualiza apenas os funcionários e a si mesmo (não os administradores da plataforma)
        $users = Auth::isAdmin()
            ? $allUsers
            : array_values(array_filter($allUsers, static fn(array $u): bool => ($u['perfil'] ?? '') !== 'admin'));

        $licencas = $this->meuPlano->resumoLicencas();

        if ($this->wantsJson()) {
            $this->json(['data' => $users, 'licencas' => $licencas]);
            return;
        }

        $this->render('users/list', [
            'title' => Auth::isAdmin() ? 'Usuários da Plataforma' : 'Licenças de Funcionários',
            'users' => $users,
            'licencas' => $licencas,
            'isAdmin' => Auth::isAdmin(),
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

        // Dono do comércio não pode criar administrador da plataforma
        if (!Auth::isAdmin() && $perfil === 'admin') {
            $perfil = 'operador';
        }

        // Valida limite de licenças do plano para funcionários
        if ($perfil !== 'admin') {
            $licencas = $this->meuPlano->resumoLicencas();
            if (!$licencas['ilimitado'] && $licencas['usadas'] >= $licencas['limite']) {
                throw new DomainException(
                    sprintf(
                        'Limite de %d licenças do plano %s atingido. Faça upgrade em Meu Plano para adicionar mais funcionários.',
                        $licencas['limite'],
                        $licencas['plano']
                    )
                );
            }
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

        $this->redirect('/usuarios', 'success', 'Licença de funcionário cadastrada com sucesso!');
    }

    public function update(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Usuário inválido.');
        }

        $input = $this->input();
        if (!Auth::isAdmin() && (($input['perfil'] ?? '') === 'admin')) {
            $input['perfil'] = 'operador';
        }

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
