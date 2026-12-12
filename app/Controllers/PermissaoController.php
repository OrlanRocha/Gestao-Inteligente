<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Models\PerfilModel;
use InvalidArgumentException;

class PermissaoController extends Controller
{
    public function __construct(private readonly PerfilModel $perfis = new PerfilModel())
    {
    }

    public function index(): void
    {
        $lista = $this->perfis->all();

        if ($this->wantsJson()) {
            $this->json([
                'data' => $lista,
                'catalogo' => PerfilModel::CATALOGO_PERMISSOES,
            ]);
            return;
        }

        $this->render('perfis/index', [
            'title' => 'Perfis, Hierarquia e Permissões',
            'perfis' => $lista,
            'catalogo' => PerfilModel::CATALOGO_PERMISSOES,
        ]);
    }

    public function store(): void
    {
        $input = $this->input();
        $codigo = trim((string) ($input['codigo'] ?? ''));
        $nome = trim((string) ($input['nome'] ?? ''));
        $descricao = trim((string) ($input['descricao'] ?? ''));
        $nivel = (int) ($input['nivel'] ?? 25);
        $atribuivel = !empty($input['atribuivel_lojista']);

        $this->perfis->criarPerfil($codigo, $nome, $descricao, $nivel, $atribuivel);
        Audit::log('perfis', 'criar_perfil', "Criou novo perfil '{$codigo}' ({$nome}, nível {$nivel})");

        if ($this->wantsJson()) {
            $this->json(['message' => 'Perfil criado com sucesso.'], 201);
            return;
        }

        $this->redirect('/perfis', 'success', "Perfil \"{$nome}\" criado com sucesso! Configure as permissões dele na aba correspondente.");
    }

    public function update(array $params = []): void
    {
        $codigo = trim((string) ($params['codigo'] ?? ''));
        if ($codigo === '') {
            throw new InvalidArgumentException('Perfil inválido.');
        }

        $input = $this->input();
        $permissoes = isset($input['permissoes']) && is_array($input['permissoes'])
            ? $input['permissoes']
            : [];
        $atribuivel = !empty($input['atribuivel_lojista']);

        $this->perfis->atualizarPermissoes($codigo, $permissoes, $atribuivel);
        Audit::log('perfis', 'atualizar_permissoes', "Permissões do perfil '{$codigo}' atualizadas");

        if ($this->wantsJson()) {
            $this->json(['message' => 'Permissões do perfil atualizadas com sucesso.']);
            return;
        }

        $this->redirect('/perfis', 'success', "Permissões do perfil \"{$codigo}\" salvas com sucesso!");
    }
}
