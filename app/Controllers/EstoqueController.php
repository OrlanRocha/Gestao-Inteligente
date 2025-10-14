<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\EstoqueModel;
use InvalidArgumentException;

class EstoqueController extends Controller
{
    public function __construct(private readonly EstoqueModel $estoque = new EstoqueModel())
    {
    }

    public function index(array $params = []): void
    {
        $itens = $this->estoque->all();

        if ($this->wantsJson()) {
            $this->json(['data' => $itens]);
            return;
        }

        $this->render('estoque/index', [
            'title' => 'Estoque',
            'itens' => $itens,
            'movimentacoes' => $this->estoque->movimentacoesRecentes(),
        ], 'layouts/main');
    }

    public function store(array $params = []): void
    {
        $payload = $this->validate();
        $id = $this->estoque->create($payload);

        $this->json([
            'message' => 'Produto cadastrado com sucesso',
            'id' => $id,
        ], 201);
    }

    public function update(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Produto inválido');
        }

        $payload = $this->validate();
        $this->estoque->update($id, $payload);
        $this->json(['message' => 'Produto atualizado']);
    }

    private function validate(): array
    {
        $input = $_POST;
        $raw = file_get_contents('php://input') ?: '';

        if (empty($input) && $raw !== '') {
            $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
            if (str_contains($contentType, 'application/json')) {
                try {
                    $input = json_decode($raw, true, flags: JSON_THROW_ON_ERROR);
                } catch (\JsonException $exception) {
                    throw new InvalidArgumentException('JSON inválido: ' . $exception->getMessage(), 0, $exception);
                }

                if (!is_array($input)) {
                    throw new InvalidArgumentException('Estrutura JSON inválida.');
                }
            } else {
                parse_str($raw, $parsed);
                $input = $parsed;
            }
        }

        $sku = trim($input['sku'] ?? '');
        $descricao = trim($input['descricao'] ?? '');
        $quantidade = (int) ($input['quantidade'] ?? 0);
        $custoMedio = (float) ($input['custo_medio'] ?? 0);

        if ($sku === '' || $descricao === '') {
            throw new InvalidArgumentException('SKU e descrição são obrigatórios');
        }

        if ($quantidade < 0) {
            throw new InvalidArgumentException('Quantidade não pode ser negativa');
        }

        if ($custoMedio < 0) {
            throw new InvalidArgumentException('Custo médio não pode ser negativo');
        }

        return [
            'sku' => $sku,
            'descricao' => $descricao,
            'quantidade' => $quantidade,
            'custo_medio' => $custoMedio,
        ];
    }
}
