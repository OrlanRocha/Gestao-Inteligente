<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\AssinaturaModel;
use App\Models\ClienteModel;
use App\Models\PlanoModel;
use InvalidArgumentException;

class AssinaturaController extends Controller
{
    public function __construct(
        private readonly AssinaturaModel $assinaturas = new AssinaturaModel(),
        private readonly ClienteModel $clientes = new ClienteModel(),
        private readonly PlanoModel $planos = new PlanoModel()
    ) {
    }

    public function index(): void
    {
        $assinaturas = $this->assinaturas->all();

        if ($this->wantsJson()) {
            $this->json(['data' => $assinaturas]);
            return;
        }

        $this->render('assinaturas/index', [
            'title' => 'Gestão de Assinaturas',
            'assinaturas' => $assinaturas,
            'clientes' => $this->clientes->all(),
            'planos' => $this->planos->all(),
        ]);
    }

    public function store(): void
    {
        $dados = $this->validar($this->input());
        $id = $this->assinaturas->create($dados);

        if ($this->wantsJson()) {
            $this->json([
                'message' => 'Assinatura criada com sucesso.',
                'id' => $id,
            ], 201);
            return;
        }

        $this->redirect('/assinaturas', 'success', 'Assinatura criada com sucesso!');
    }

    public function updateStatus(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Assinatura inválida.');
        }

        $input = $this->input();
        $status = trim((string) ($input['status'] ?? ''));
        $this->assinaturas->atualizarStatus($id, $status);

        if ($this->wantsJson()) {
            $this->json(['message' => 'Status da assinatura atualizado.', 'status' => $status]);
            return;
        }

        $this->redirect('/assinaturas', 'success', 'Status da assinatura atualizado!');
    }

    public function destroy(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Assinatura inválida.');
        }

        $this->assinaturas->delete($id);

        if ($this->wantsJson()) {
            $this->json(['message' => 'Assinatura removida com sucesso.']);
            return;
        }

        $this->redirect('/assinaturas', 'success', 'Assinatura removida.');
    }

    private function validar(array $input): array
    {
        $clienteId = (int) ($input['cliente_id'] ?? 0);
        $planoId = !empty($input['plano_id']) ? (int) $input['plano_id'] : null;
        $plano = trim((string) ($input['plano'] ?? ''));
        $valorMensal = (float) str_replace(',', '.', (string) ($input['valor_mensal'] ?? 0));
        $status = (string) ($input['status'] ?? 'ativa');
        $inicio = trim((string) ($input['inicio_vigencia'] ?? '')) ?: date('Y-m-d');
        $fim = trim((string) ($input['fim_vigencia'] ?? '')) ?: null;

        if ($clienteId <= 0 || ($planoId === null && $plano === '')) {
            throw new InvalidArgumentException('Selecione um cliente e um plano válidos.');
        }

        return [
            'cliente_id' => $clienteId,
            'plano_id' => $planoId,
            'plano' => $plano,
            'valor_mensal' => $valorMensal,
            'status' => $status,
            'inicio_vigencia' => $inicio,
            'fim_vigencia' => $fim,
        ];
    }
}
