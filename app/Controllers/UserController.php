<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Models\MeuPlanoModel;
use App\Models\PerfilModel;
use App\Models\UserModel;
use DomainException;
use InvalidArgumentException;

class UserController extends Controller
{
    public function __construct(
        private readonly UserModel $users = new UserModel(),
        private readonly MeuPlanoModel $meuPlano = new MeuPlanoModel(),
        private readonly PerfilModel $perfis = new PerfilModel()
    ) {
    }

    public function index(): void
    {
        $allUsers = $this->users->all();
        $isSuperAdmin = Auth::isSuperAdmin();

        // Lojista vê apenas usuários de nível inferior (funcionários) e a si mesmo; nunca vê Super Admin
        $users = $isSuperAdmin
            ? $allUsers
            : array_values(array_filter($allUsers, static fn(array $u): bool => ($u['perfil'] ?? '') !== 'admin'));

        $perfisAtribuiveis = $isSuperAdmin
            ? $this->perfis->all()
            : $this->perfis->atribuiveisParaLojista();

        $licencas = $this->meuPlano->resumoLicencas();

        if ($this->wantsJson()) {
            $this->json([
                'data' => $users,
                'licencas' => $licencas,
                'perfis_atribuiveis' => $perfisAtribuiveis,
            ]);
            return;
        }

        $this->render('users/list', [
            'title' => $isSuperAdmin ? 'Usuários da Plataforma (Super Admin)' : 'Equipe e Licenças do Comércio',
            'users' => $users,
            'licencas' => $licencas,
            'perfisAtribuiveis' => $perfisAtribuiveis,
            'catalogoPermissoes' => PerfilModel::CATALOGO_PERMISSOES,
            'isAdmin' => $isSuperAdmin,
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

        // Valida hierarquia: Lojista só pode atribuir perfis pré-liberados pelo Super Admin (nível < 80)
        if (!Auth::isSuperAdmin()) {
            $permitidos = array_column($this->perfis->atribuiveisParaLojista(), 'codigo');
            if (!in_array($perfil, $permitidos, true)) {
                throw new DomainException('Você só pode atribuir perfis de nível inferior pré-configurados pelo Super Admin.');
            }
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

        Audit::log('usuarios', 'criar_usuario', "Usuário #{$id} ({$email}) criado com perfil '{$perfil}'");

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

        $alvo = $this->users->find($id);
        if ($alvo === null) {
            throw new DomainException('Usuário não encontrado.');
        }

        $input = $this->input();

        // Proteção de hierarquia: Lojista não pode editar Super Admin nem promover alguém acima do permitido
        if (!Auth::isSuperAdmin()) {
            $nivelAlvo = (int) (PerfilModel::getByCodigoCached((string) $alvo['perfil'])['nivel'] ?? 0);
            if ($nivelAlvo >= Auth::level() && $id !== Auth::id()) {
                throw new DomainException('Você não tem permissão hierárquica para alterar este usuário.');
            }

            if (isset($input['perfil']) && $id !== Auth::id()) {
                $permitidos = array_column($this->perfis->atribuiveisParaLojista(), 'codigo');
                if (!in_array((string) $input['perfil'], $permitidos, true)) {
                    throw new DomainException('Perfil não permitido para atribuição pelo Lojista.');
                }
            } else {
                unset($input['perfil']);
            }
        }

        $this->users->update($id, $input);
        Audit::log('usuarios', 'atualizar_usuario', "Usuário #{$id} atualizado");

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

        $alvo = $this->users->find($id);
        if ($alvo && !Auth::isSuperAdmin()) {
            $nivelAlvo = (int) (PerfilModel::getByCodigoCached((string) $alvo['perfil'])['nivel'] ?? 0);
            if ($nivelAlvo >= Auth::level()) {
                throw new DomainException('Você não tem permissão hierárquica para excluir este usuário.');
            }
        }

        $this->users->delete($id);
        Audit::log('usuarios', 'excluir_usuario', "Usuário #{$id} removido");

        if ($this->wantsJson()) {
            $this->json(['message' => 'Usuário removido com sucesso.']);
            return;
        }

        $this->redirect('/usuarios', 'success', 'Usuário removido com sucesso.');
    }
}
