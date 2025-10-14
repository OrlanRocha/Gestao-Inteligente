<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\PontoModel;
use InvalidArgumentException;

class PontoController extends Controller
{
    public function __construct(private readonly PontoModel $ponto = new PontoModel())
    {
    }

    public function index(array $params = []): void
    {
        $registros = $this->ponto->todos();

        if ($this->wantsJson()) {
            $this->json(['data' => $registros]);
            return;
        }

        $this->render('ponto/index', [
            'title' => 'Marcação de ponto',
            'registros' => $registros,
            'abertos' => $this->ponto->abertos(),
        ], 'layouts/main');
    }

    public function abrir(array $params = []): void
    {
        $colaborador = (int) ($_POST['colaborador_id'] ?? 0);
        $inicio = $_POST['inicio'] ?? date('Y-m-d H:i:s');

        if ($colaborador <= 0) {
            throw new InvalidArgumentException('Colaborador inválido');
        }

        $id = $this->ponto->abrir([
            'colaborador_id' => $colaborador,
            'inicio' => $inicio,
        ]);

        $this->json([
            'message' => 'Ponto aberto com sucesso',
            'id' => $id,
        ], 201);
    }

    public function encerrar(array $params = []): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Registro inválido');
        }

        $fim = $_POST['fim'] ?? null;
        if ($fim === null) {
            $raw = file_get_contents('php://input') ?: '';
            if ($raw !== '') {
                $parsed = [];
                $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
                if (str_contains($contentType, 'application/json')) {
                    try {
                        $parsed = json_decode($raw, true, flags: JSON_THROW_ON_ERROR);
                    } catch (\JsonException $exception) {
                        throw new InvalidArgumentException('JSON inválido: ' . $exception->getMessage(), 0, $exception);
                    }

                    if (!is_array($parsed)) {
                        throw new InvalidArgumentException('Estrutura JSON inválida.');
                    }
                } else {
                    parse_str($raw, $parsed);
                }

                $fim = $parsed['fim'] ?? null;
            }
        }

        $fim = $fim ?: date('Y-m-d H:i:s');
        $this->ponto->encerrar($id, $fim);

        $this->json(['message' => 'Ponto encerrado']);
    }
}
