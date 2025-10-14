<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\ClienteModel;
use App\Models\UserModel;
use InvalidArgumentException;

class AuthController extends Controller
{
    public function __construct(
        private readonly UserModel $users = new UserModel(),
        private readonly ClienteModel $clientes = new ClienteModel()
    ) {
    }

    public function forgot(array $params = []): void
    {
        $this->render('auth/forgot', [
            'title' => 'Recuperar acesso',
            'message' => $params['message'] ?? null,
        ], 'layouts/main');
    }

    public function sendResetLink(array $params = []): void
    {
        $email = trim($_POST['email'] ?? '');

        if ($email === '') {
            throw new InvalidArgumentException('Informe um e-mail para recuperação.');
        }

        $payload = [
            'message' => 'Se o e-mail estiver cadastrado enviaremos as instruções de recuperação em instantes.',
            'email' => $email,
        ];

        if ($this->wantsJson()) {
            $this->json($payload);
            return;
        }

        $this->render('auth/forgot', [
            'title' => 'Recuperar acesso',
            'message' => $payload['message'],
        ], 'layouts/main');
        return;
    }

    public function showRegister(array $params = []): void
    {
        $this->render('auth/register', [
            'title' => 'Criar conta',
            'message' => $params['message'] ?? null,
        ], 'layouts/main');
    }

    public function register(array $params = []): void
    {
        $tipo = strtolower($_POST['tipo_pessoa'] ?? '');

        if ($tipo === 'pf') {
            $nome = trim($_POST['nome'] ?? '');
            $cpf = preg_replace('/\D+/', '', $_POST['cpf'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $senha = $_POST['senha'] ?? '';

            if ($nome === '' || $cpf === '' || $email === '' || $senha === '') {
                throw new InvalidArgumentException('Preencha nome, CPF, e-mail e senha.');
            }

            $id = $this->users->create([
                'nome' => $nome,
                'email' => $email,
                'senha' => $senha,
            ]);

            $payload = [
                'message' => 'Cadastro de pessoa física realizado com sucesso.',
                'usuario_id' => $id,
                'documento' => $cpf,
            ];

            if ($this->wantsJson()) {
                $this->json($payload, 201);
                return;
            }

            $this->render('auth/register', [
                'title' => 'Criar conta',
                'message' => $payload['message'],
            ], 'layouts/main');
            return;
        }

        if ($tipo === 'pj') {
            $razao = trim($_POST['razao_social'] ?? '');
            $cnpj = preg_replace('/\D+/', '', $_POST['cnpj'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $telefone = trim($_POST['telefone'] ?? '');

            if ($razao === '' || $cnpj === '' || $email === '') {
                throw new InvalidArgumentException('Preencha razão social, CNPJ e e-mail.');
            }

            $id = $this->clientes->create([
                'razao_social' => $razao,
                'documento' => $cnpj,
                'email' => $email,
                'telefone' => $telefone,
            ]);

            $payload = [
                'message' => 'Cadastro de empresa realizado com sucesso.',
                'cliente_id' => $id,
            ];

            if ($this->wantsJson()) {
                $this->json($payload, 201);
                return;
            }

            $this->render('auth/register', [
                'title' => 'Criar conta',
                'message' => $payload['message'],
            ], 'layouts/main');
            return;
        }

        throw new InvalidArgumentException('Tipo de pessoa inválido.');
    }
}
