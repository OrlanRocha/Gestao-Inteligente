<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Models\UserModel;
use InvalidArgumentException;

class PerfilController extends Controller
{
    public function __construct(private readonly UserModel $users = new UserModel())
    {
    }

    public function index(): void
    {
        $id = Auth::id() ?? 0;
        $user = $this->users->find($id);

        if ($this->wantsJson()) {
            $this->json(['data' => $user]);
            return;
        }

        $this->render('perfil/index', [
            'title' => 'Meu Perfil e Segurança',
            'usuario' => $user,
        ]);
    }

    public function updateDados(): void
    {
        $id = Auth::id() ?? 0;
        $input = $this->input();
        $nome = trim((string) ($input['nome'] ?? ''));
        $email = trim((string) ($input['email'] ?? ''));
        $cpf = trim((string) ($input['cpf'] ?? ''));

        if ($nome === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Informe nome completo e e-mail válido.');
        }

        $this->users->update($id, [
            'nome' => $nome,
            'email' => $email,
            'cpf' => $cpf,
        ]);

        $atualizado = $this->users->find($id);
        if ($atualizado !== null) {
            Auth::login($atualizado);
        }

        Audit::log('perfil', 'atualizar_dados', 'Dados pessoais atualizados');

        if ($this->wantsJson()) {
            $this->json(['message' => 'Dados do perfil atualizados.', 'data' => $atualizado]);
            return;
        }

        $this->redirect('/perfil', 'success', 'Seus dados de perfil foram atualizados!');
    }

    public function updateSenha(): void
    {
        $id = Auth::id() ?? 0;
        $user = Auth::user();
        $input = $this->input();

        $senhaAtual = (string) ($input['senha_atual'] ?? '');
        $novaSenha = (string) ($input['nova_senha'] ?? '');
        $confirmacao = (string) ($input['confirmar_senha'] ?? '');

        if ($senhaAtual === '' || strlen($novaSenha) < 6) {
            throw new InvalidArgumentException('Informe a senha atual e uma nova senha com pelo menos 6 caracteres.');
        }

        if ($novaSenha !== $confirmacao) {
            throw new InvalidArgumentException('A confirmação de senha não confere.');
        }

        $verificado = $this->users->authenticate((string) ($user['email'] ?? ''), $senhaAtual);
        if ($verificado === null) {
            throw new InvalidArgumentException('Senha atual incorreta.');
        }

        $this->users->updatePassword($id, $novaSenha);
        Audit::log('seguranca', 'alterar_senha', 'Senha de acesso alterada pelo próprio usuário');

        if ($this->wantsJson()) {
            $this->json(['message' => 'Senha alterada com sucesso.']);
            return;
        }

        $this->redirect('/perfil', 'success', 'Sua senha foi alterada com segurança!');
    }
}
