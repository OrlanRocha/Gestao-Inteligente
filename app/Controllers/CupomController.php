<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Logger;
use App\Models\CupomModel;
use InvalidArgumentException;

class CupomController extends Controller
{
    public function __construct(private readonly CupomModel $cupons = new CupomModel())
    {
    }

    public function index(): void
    {
        $lista = $this->cupons->all();
        if ($this->wantsJson()) {
            $this->json(['data' => $lista]);
            return;
        }

        $this->render('cupons/index', [
            'title' => 'Cupons de Desconto',
            'cupons' => $lista,
        ]);
    }

    public function store(): void
    {
        $input = $this->input();
        $id = $this->cupons->create($input);
        Logger::info('cupons', 'criou_cupom', "Criou cupom #{$id} (" . strtoupper(trim((string) ($input['codigo'] ?? ''))) . ')');
        $this->redirect('/cupons', 'success', 'Cupom criado com sucesso!');
    }

    public function update(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Cupom inválido.');
        }
        $input = $this->input();
        $this->cupons->update($id, $input);
        Logger::info('cupons', 'editou_cupom', "Atualizou cupom #{$id}");
        $this->redirect('/cupons', 'success', 'Cupom atualizado com sucesso!');
    }

    public function toggle(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Cupom inválido.');
        }
        $this->cupons->toggleAtivo($id);
        $this->redirect('/cupons', 'success', 'Status do cupom atualizado!');
    }

    public function destroy(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Cupom inválido.');
        }
        $this->cupons->delete($id);
        Logger::info('cupons', 'excluiu_cupom', "Excluiu cupom #{$id}");
        $this->redirect('/cupons', 'success', 'Cupom removido com sucesso!');
    }
}
