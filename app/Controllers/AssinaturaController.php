<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\AssinaturaModel;
use InvalidArgumentException;

class AssinaturaController extends Controller
{
    public function __construct(private readonly AssinaturaModel $assinaturas = new AssinaturaModel())
    {
    }

    public function index(array $params = []): void
    {
        $this->json(['data' => $this->assinaturas->all()]);
    }

    public function store(array $params = []): void
    {
        $dados = $this->validar();
        $id = $this->assinaturas->create($dados);

        $this->json([
            'message' => 'Assinatura criada com sucesso',
            'id' => $id,
        ], 201);
    }

    private function validar(): array
    {
        $clienteId = (int) ($_POST['cliente_id'] ?? 0);
        $plano = trim($_POST['plano'] ?? '');
        $status = $_POST['status'] ?? 'ativa';
        $inicio = $_POST['inicio_vigencia'] ?? date('Y-m-d');
        $fim = $_POST['fim_vigencia'] ?? null;

        if ($clienteId <= 0 || $plano === '') {
            throw new InvalidArgumentException('Cliente e plano são obrigatórios');
        }

        return [
            'cliente_id' => $clienteId,
            'plano' => $plano,
            'status' => $status,
            'inicio_vigencia' => $inicio,
            'fim_vigencia' => $fim,
        ];
    }
}
