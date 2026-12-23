<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\PontoModel;
use App\Models\UserModel;
use InvalidArgumentException;

class PontoController extends Controller
{
    public function __construct(
        private readonly PontoModel $ponto = new PontoModel(),
        private readonly UserModel $users = new UserModel()
    ) {
    }

    public function index(): void
    {
        $registros = $this->ponto->todos();
        $abertos = $this->ponto->abertos();

        if ($this->wantsJson()) {
            $this->json([
                'data' => $registros,
                'abertos' => $abertos,
            ]);
            return;
        }

        $this->render('ponto/index', [
            'title' => 'Marcação de Ponto',
            'registros' => $registros,
            'abertos' => $abertos,
            'colaboradores' => $this->users->ativos(),
        ]);
    }

    public function abrir(): void
    {
        $input = $this->input();
        $colaborador = (int) ($input['colaborador_id'] ?? Auth::id() ?? 0);
        $inicio = trim((string) ($input['inicio'] ?? '')) ?: date('Y-m-d H:i:s');
        $observacao = trim((string) ($input['observacao'] ?? ''));

        if ($colaborador <= 0 || !in_array($colaborador,array_map('intval',array_column($this->users->ativos(),'id')),true)) {
            throw new InvalidArgumentException('Selecione um colaborador válido.');
        }

        $id = $this->ponto->abrir([
            'colaborador_id' => $colaborador,
            'inicio' => str_replace('T', ' ', $inicio),
            'observacao' => $observacao,
        ]);

        if ($this->wantsJson()) {
            $this->json([
                'message' => 'Ponto aberto com sucesso.',
                'id' => $id,
            ], 201);
            return;
        }

        $this->redirect('/ponto', 'success', 'Turno iniciado com sucesso!');
    }

    public function encerrar(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Registro de ponto inválido.');
        }

        $input = $this->input();
        $fim = trim((string) ($input['fim'] ?? '')) ?: date('Y-m-d H:i:s');
        $this->ponto->encerrar($id, str_replace('T', ' ', $fim));

        if ($this->wantsJson()) {
            $this->json(['message' => 'Ponto encerrado com sucesso.']);
            return;
        }

        $this->redirect('/ponto', 'success', 'Turno encerrado com sucesso!');
    }
}
