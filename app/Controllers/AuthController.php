<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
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

    public function showLogin(): void
    {
        if (Auth::check()) {
            $this->redirect('/dashboard');
            return;
        }

        $this->render('auth/login', [
            'title' => 'Entrar — Gestão Inteligente',
        ], 'layouts/auth');
    }

    public function login(): void
    {
        $input = $this->input();
        $email = trim((string) ($input['email'] ?? ''));
        $senha = (string) ($input['senha'] ?? '');

        if ($email === '' || $senha === '') {
            throw new InvalidArgumentException('Informe e-mail e senha para entrar.');
        }

        $user = $this->users->authenticate($email, $senha);
        if ($user === null) {
            if ($this->wantsJson()) {
                $this->json(['erro' => 'Credenciais inválidas ou usuário inativo.'], 401);
                return;
            }
            $this->redirect('/login', 'error', 'Credenciais inválidas ou usuário inativo.');
            return;
        }

        Auth::login($user);
        Audit::log('autenticacao', 'login', 'Acesso realizado por ' . ($user['email'] ?? ''));

        if ($this->wantsJson()) {
            $this->json([
                'message' => 'Login realizado com sucesso.',
                'user' => Auth::user(),
            ]);
            return;
        }

        $destino = match ((string) ($user['perfil'] ?? '')) {
            'entregador' => '/minhas-entregas',
            'cozinha' => '/kds',
            default => '/dashboard',
        };
        $this->redirect($destino, 'success', 'Bem-vindo(a), ' . $user['nome'] . '!');
    }

    public function logout(): void
    {
        Auth::logout();

        if ($this->wantsJson()) {
            $this->json(['message' => 'Sessão encerrada com sucesso.']);
            return;
        }

        $this->redirect('/login', 'success', 'Você saiu do sistema com segurança.');
    }

    public function forgot(): void
    {
        $this->render('auth/forgot', [
            'title' => 'Recuperar acesso — Gestão Inteligente',
            'resetLink' => null,
        ], 'layouts/auth');
    }

    public function sendResetLink(): void
    {
        $input = $this->input();
        $email = trim((string) ($input['email'] ?? ''));

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Informe um e-mail válido para recuperação.');
        }

        $token = $this->users->createPasswordReset($email);
        $resetLink = $token ? '/redefinir-senha?token=' . urlencode($token) : null;

        $payload = [
            'message' => 'Se o e-mail estiver cadastrado, um link de redefinição foi gerado.',
            'email' => $email,
            'reset_link' => $resetLink,
        ];

        if ($this->wantsJson()) {
            $this->json($payload);
            return;
        }

        $this->render('auth/forgot', [
            'title' => 'Recuperar acesso — Gestão Inteligente',
            'message' => $payload['message'],
            'resetLink' => $resetLink,
        ], 'layouts/auth');
    }

    public function showReset(): void
    {
        $token = trim((string) ($_GET['token'] ?? ''));
        $this->render('auth/reset', [
            'title' => 'Redefinir senha — Gestão Inteligente',
            'token' => $token,
        ], 'layouts/auth');
    }

    public function resetPassword(): void
    {
        $input = $this->input();
        $token = trim((string) ($input['token'] ?? ''));
        $senha = (string) ($input['senha'] ?? '');

        if ($token === '' || strlen($senha) < 6) {
            throw new InvalidArgumentException('Informe um token válido e uma nova senha com pelo menos 6 caracteres.');
        }

        $ok = $this->users->resetPasswordByToken($token, $senha);
        if (!$ok) {
            throw new InvalidArgumentException('Token de recuperação inválido ou expirado.');
        }

        if ($this->wantsJson()) {
            $this->json(['message' => 'Senha redefinida com sucesso.']);
            return;
        }

        $this->redirect('/login', 'success', 'Senha redefinida com sucesso! Faça login com sua nova senha.');
    }

    public function showRegister(): void
    {
        $this->render('auth/register', [
            'title' => 'Criar conta — Gestão Inteligente',
        ], 'layouts/auth');
    }

    public function register(): void
    {
        $input = $this->input();
        $tipo = strtolower(trim((string) ($input['tipo_pessoa'] ?? 'pf')));

        if ($tipo === 'pf') {
            $nome = trim((string) ($input['nome'] ?? ''));
            $cpf = preg_replace('/\D+/', '', (string) ($input['cpf'] ?? ''));
            $email = trim((string) ($input['email'] ?? ''));
            $senha = (string) ($input['senha'] ?? '');

            if ($nome === '' || $cpf === '' || $email === '' || strlen($senha) < 6) {
                throw new InvalidArgumentException('Preencha nome, CPF, e-mail válido e senha (mínimo 6 caracteres).');
            }

            $id = $this->users->create([
                'nome' => $nome,
                'cpf' => $cpf,
                'email' => $email,
                'senha' => $senha,
                'perfil' => 'operador',
            ]);

            $user = $this->users->find($id);
            if ($user !== null) {
                Auth::login($user);
        Audit::log('autenticacao', 'login', 'Acesso realizado por ' . ($user['email'] ?? ''));
            }

            $payload = [
                'message' => 'Cadastro de pessoa física realizado com sucesso.',
                'usuario_id' => $id,
            ];

            if ($this->wantsJson()) {
                $this->json($payload, 201);
                return;
            }

            $this->redirect('/dashboard', 'success', $payload['message']);
            return;
        }

        if ($tipo === 'pj') {
            $razao = trim((string) ($input['razao_social'] ?? ''));
            $cnpj = preg_replace('/\D+/', '', (string) ($input['cnpj'] ?? ''));
            $email = trim((string) ($input['email'] ?? ''));
            $telefone = trim((string) ($input['telefone'] ?? ''));
            $endereco = trim((string) ($input['endereco'] ?? ''));

            if ($razao === '' || $cnpj === '' || $email === '') {
                throw new InvalidArgumentException('Preencha razão social, CNPJ e e-mail.');
            }

            $id = $this->clientes->create([
                'razao_social' => $razao,
                'documento' => $cnpj,
                'email' => $email,
                'telefone' => $telefone,
                'endereco' => $endereco,
            ]);

            $payload = [
                'message' => 'Cadastro de empresa realizado com sucesso.',
                'cliente_id' => $id,
            ];

            if ($this->wantsJson()) {
                $this->json($payload, 201);
                return;
            }

            $this->redirect('/login', 'success', $payload['message']);
            return;
        }

        throw new InvalidArgumentException('Tipo de pessoa inválido.');
    }
}
