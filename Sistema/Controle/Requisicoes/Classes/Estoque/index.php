<?php

use Sistema\Controle\Conexao;

class Estoque
{
    private \PDO $db;

    public function __construct()
    {
        $this->db = Conexao::conectar();
        $this->db->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        $this->garantirEstrutura();
    }

    public function fs_CriarProduto(object $payload): void
    {
        try {
            $dados = $this->normalizarProduto($payload);
            $this->validarProduto($dados);

            $stmt = $this->db->prepare(
                'INSERT INTO produto (
                    PROD_Nome,
                    PROD_Volume,
                    PROD_Tipo,
                    PROD_Validade,
                    PROD_Descricao,
                    PROD_Estoque,
                    PROD_ValorVenda,
                    PROD_ValorCompra,
                    PROD_Marca,
                    PROD_ID_Fornecedor,
                    PROD_QtdPorCaixa,
                    PROD_ID_Loja,
                    PROD_CodigoProduto,
                    PROD_Navegador
                ) VALUES (
                    :nome,
                    :volume,
                    :tipo,
                    :validade,
                    :descricao,
                    :estoque,
                    :valorVenda,
                    :valorCompra,
                    :marca,
                    :fornecedor,
                    :qtdCaixa,
                    :loja,
                    :codigo,
                    :navegador
                )'
            );

            $stmt->execute([
                ':nome' => $dados['PROD_Nome'],
                ':volume' => $dados['PROD_Volume'],
                ':tipo' => $dados['PROD_Tipo'],
                ':validade' => $dados['PROD_Validade'],
                ':descricao' => $dados['PROD_Descricao'],
                ':estoque' => $dados['PROD_Estoque'],
                ':valorVenda' => $dados['PROD_ValorVenda'],
                ':valorCompra' => $dados['PROD_ValorCompra'],
                ':marca' => $dados['PROD_Marca'],
                ':fornecedor' => $dados['PROD_ID_Fornecedor'],
                ':qtdCaixa' => $dados['PROD_QtdPorCaixa'],
                ':loja' => $dados['PROD_ID_Loja'],
                ':codigo' => $dados['PROD_CodigoProduto'],
                ':navegador' => $dados['PROD_Navegador'],
            ]);

            $produtoId = (int) $this->db->lastInsertId();

            if ($dados['PROD_Estoque'] > 0) {
                $this->registrarMovimentacao(
                    $produtoId,
                    'inicial',
                    $dados['PROD_Estoque'],
                    $dados['PROD_Estoque'],
                    $dados['usuario'],
                    'Estoque inicial informado no cadastro.'
                );
            }

            $this->responder('success', 'Produto cadastrado com sucesso.', [
                'produtoId' => $produtoId,
            ]);
        } catch (\Throwable $exception) {
            $this->tratarErro($exception, 'Não foi possível cadastrar o produto.');
        }
    }

    public function fs_ListarProdutos(object $payload): void
    {
        try {
            $filtros = $this->normalizarFiltrosListagem($payload);

            $sql = [
                'SELECT p.*,',
                '       COALESCE(SUM(CASE WHEN m.MOV_QUANTIDADE > 0 THEN m.MOV_QUANTIDADE ELSE 0 END), 0) AS totalEntradas,',
                '       COALESCE(SUM(CASE WHEN m.MOV_QUANTIDADE < 0 THEN ABS(m.MOV_QUANTIDADE) ELSE 0 END), 0) AS totalSaidas',
                '  FROM produto p',
                '  LEFT JOIN produto_movimentacao m ON m.PROD_ID = p.PROD_ID'
            ];

            $where = [];
            $params = [];

            if ($filtros['loja'] !== null) {
                $where[] = 'p.PROD_ID_Loja = :loja';
                $params[':loja'] = $filtros['loja'];
            }

            if ($filtros['busca'] !== null) {
                $where[] = '(p.PROD_Nome LIKE :busca OR p.PROD_CodigoProduto LIKE :busca)';
                $params[':busca'] = '%' . $filtros['busca'] . '%';
            }

            if ($where) {
                $sql[] = ' WHERE ' . implode(' AND ', $where);
            }

            $sql[] = ' GROUP BY p.PROD_ID';
            $sql[] = ' ORDER BY p.PROD_Nome ASC';

            $stmt = $this->db->prepare(implode(PHP_EOL, $sql));
            $stmt->execute($params);
            $produtos = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            $this->responder('success', 'Produtos recuperados com sucesso.', [
                'dados' => $produtos,
            ]);
        } catch (\Throwable $exception) {
            $this->tratarErro($exception, 'Não foi possível consultar os produtos.');
        }
    }

    public function fs_RegistrarMovimentacao(object $payload): void
    {
        try {
            $dados = $this->normalizarMovimentacao($payload);
            $this->validarMovimentacao($dados);

            $produto = $this->carregarProduto($dados['produto']);
            if (!$produto) {
                $this->responder('erro', 'Produto informado não foi encontrado.');
            }

            $estoqueAtual = (int) $produto['PROD_Estoque'];
            $novoEstoque = $estoqueAtual;
            $delta = 0;

            switch ($dados['tipo']) {
                case 'entrada':
                    $delta = $dados['quantidade'];
                    $novoEstoque = $estoqueAtual + $delta;
                    break;
                case 'saida':
                    if ($dados['quantidade'] > $estoqueAtual) {
                        $this->responder('erro', 'Quantidade solicitada maior do que o estoque disponível.', [
                            'estoqueAtual' => $estoqueAtual,
                        ]);
                    }
                    $delta = -$dados['quantidade'];
                    $novoEstoque = $estoqueAtual + $delta;
                    break;
                case 'ajuste':
                    $delta = $dados['quantidade'] - $estoqueAtual;
                    $novoEstoque = $dados['quantidade'];
                    break;
                default:
                    $this->responder('erro', 'Tipo de movimentação inválido.');
            }

            $update = $this->db->prepare('UPDATE produto SET PROD_Estoque = :estoque WHERE PROD_ID = :id');
            $update->execute([
                ':estoque' => $novoEstoque,
                ':id' => $dados['produto'],
            ]);

            $this->registrarMovimentacao(
                $dados['produto'],
                $dados['tipo'],
                $delta,
                $novoEstoque,
                $dados['usuario'],
                $dados['observacao']
            );

            $this->responder('success', 'Movimentação registrada com sucesso.', [
                'estoqueAtualizado' => $novoEstoque,
            ]);
        } catch (\Throwable $exception) {
            $this->tratarErro($exception, 'Não foi possível registrar a movimentação.');
        }
    }

    public function fs_ListarMovimentacoes(object $payload): void
    {
        try {
            $filtros = $this->normalizarFiltrosMovimentacao($payload);

            $sql = [
                'SELECT m.*, p.PROD_Nome',
                '  FROM produto_movimentacao m',
                '  INNER JOIN produto p ON p.PROD_ID = m.PROD_ID'
            ];

            $where = [];
            $params = [];

            if ($filtros['produto'] !== null) {
                $where[] = 'm.PROD_ID = :produto';
                $params[':produto'] = $filtros['produto'];
            }

            if ($filtros['usuario'] !== null) {
                $where[] = 'm.MOV_USUARIO_ID = :usuario';
                $params[':usuario'] = $filtros['usuario'];
            }

            if ($filtros['loja'] !== null) {
                $where[] = 'p.PROD_ID_Loja = :loja';
                $params[':loja'] = $filtros['loja'];
            }

            if ($filtros['dataInicial'] !== null) {
                $where[] = 'm.MOV_DATAHORA >= :dataInicial';
                $params[':dataInicial'] = $filtros['dataInicial'] . ' 00:00:00';
            }

            if ($filtros['dataFinal'] !== null) {
                $where[] = 'm.MOV_DATAHORA <= :dataFinal';
                $params[':dataFinal'] = $filtros['dataFinal'] . ' 23:59:59';
            }

            if ($where) {
                $sql[] = ' WHERE ' . implode(' AND ', $where);
            }

            $sql[] = ' ORDER BY m.MOV_DATAHORA DESC';

            $stmt = $this->db->prepare(implode(PHP_EOL, $sql));
            $stmt->execute($params);
            $movimentacoes = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            $this->responder('success', 'Movimentações recuperadas com sucesso.', [
                'dados' => $movimentacoes,
            ]);
        } catch (\Throwable $exception) {
            $this->tratarErro($exception, 'Não foi possível recuperar as movimentações.');
        }
    }

    public function fs_AtualizarProduto(object $payload): void
    {
        try {
            $dados = $this->normalizarProduto($payload);
            if (empty($payload->produtoId)) {
                $this->responder('erro', 'Identificador do produto não informado.');
            }

            $produtoId = (int) $payload->produtoId;
            $produtoAtual = $this->carregarProduto($produtoId);
            if (!$produtoAtual) {
                $this->responder('erro', 'Produto informado não foi encontrado.');
            }

            if ($dados['PROD_ID_Loja'] === null) {
                $dados['PROD_ID_Loja'] = (int) $produtoAtual['PROD_ID_Loja'];
            }

            $this->validarProduto($dados, true);

            $update = $this->db->prepare(
                'UPDATE produto SET
                    PROD_Nome = :nome,
                    PROD_Volume = :volume,
                    PROD_Tipo = :tipo,
                    PROD_Validade = :validade,
                    PROD_Descricao = :descricao,
                    PROD_ValorVenda = :valorVenda,
                    PROD_ValorCompra = :valorCompra,
                    PROD_Marca = :marca,
                    PROD_ID_Fornecedor = :fornecedor,
                    PROD_QtdPorCaixa = :qtdCaixa,
                    PROD_ID_Loja = :loja,
                    PROD_CodigoProduto = :codigo,
                    PROD_Navegador = :navegador
                 WHERE PROD_ID = :produto'
            );

            $update->execute([
                ':nome' => $dados['PROD_Nome'],
                ':volume' => $dados['PROD_Volume'],
                ':tipo' => $dados['PROD_Tipo'],
                ':validade' => $dados['PROD_Validade'],
                ':descricao' => $dados['PROD_Descricao'],
                ':valorVenda' => $dados['PROD_ValorVenda'],
                ':valorCompra' => $dados['PROD_ValorCompra'],
                ':marca' => $dados['PROD_Marca'],
                ':fornecedor' => $dados['PROD_ID_Fornecedor'],
                ':qtdCaixa' => $dados['PROD_QtdPorCaixa'],
                ':loja' => $dados['PROD_ID_Loja'],
                ':codigo' => $dados['PROD_CodigoProduto'],
                ':navegador' => $dados['PROD_Navegador'],
                ':produto' => $produtoId,
            ]);

            $this->responder('success', 'Produto atualizado com sucesso.', [
                'produtoId' => $produtoId,
            ]);
        } catch (\Throwable $exception) {
            $this->tratarErro($exception, 'Não foi possível atualizar o produto.');
        }
    }

    private function garantirEstrutura(): void
    {
        $sql = 'CREATE TABLE IF NOT EXISTS produto_movimentacao (
            MOV_ID INT AUTO_INCREMENT PRIMARY KEY,
            PROD_ID INT NOT NULL,
            MOV_TIPO VARCHAR(20) NOT NULL,
            MOV_QUANTIDADE INT NOT NULL,
            MOV_SALDO INT NOT NULL,
            MOV_USUARIO_ID INT NULL,
            MOV_OBSERVACAO VARCHAR(255) NULL,
            MOV_DATAHORA DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT FK_MOV_PRODUTO FOREIGN KEY (PROD_ID) REFERENCES produto (PROD_ID) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';

        $this->db->exec($sql);
    }

    private function registrarMovimentacao(
        int $produtoId,
        string $tipo,
        int $delta,
        int $saldo,
        ?int $usuarioId,
        ?string $observacao
    ): void {
        $stmt = $this->db->prepare(
            'INSERT INTO produto_movimentacao (
                PROD_ID,
                MOV_TIPO,
                MOV_QUANTIDADE,
                MOV_SALDO,
                MOV_USUARIO_ID,
                MOV_OBSERVACAO
            ) VALUES (
                :produto,
                :tipo,
                :quantidade,
                :saldo,
                :usuario,
                :observacao
            )'
        );

        $stmt->execute([
            ':produto' => $produtoId,
            ':tipo' => $tipo,
            ':quantidade' => $delta,
            ':saldo' => $saldo,
            ':usuario' => $usuarioId,
            ':observacao' => $observacao,
        ]);
    }

    private function normalizarProduto(object $payload): array
    {
        $nome = isset($payload->nome) ? trim((string) $payload->nome) : '';
        $volume = isset($payload->volume) ? trim((string) $payload->volume) : null;
        $tipo = isset($payload->tipo) ? trim((string) $payload->tipo) : null;
        $validade = isset($payload->validade) ? trim((string) $payload->validade) : null;
        $descricao = isset($payload->descricao) ? trim((string) $payload->descricao) : null;
        $estoque = isset($payload->estoque) ? max(0, (int) $payload->estoque) : 0;
        $valorVenda = $this->normalizarValor($payload->valorVenda ?? 0);
        $valorCompra = $this->normalizarValor($payload->valorCompra ?? 0);
        $marca = isset($payload->marca) ? trim((string) $payload->marca) : null;
        $fornecedor = isset($payload->fornecedorId) ? (int) $payload->fornecedorId : null;
        $qtdCaixa = isset($payload->quantidadeCaixa) ? (int) $payload->quantidadeCaixa : null;
        $loja = isset($payload->lojaId) ? (int) $payload->lojaId : null;
        $codigo = isset($payload->codigo) ? trim((string) $payload->codigo) : null;
        $navegador = isset($payload->navegador) ? trim((string) $payload->navegador) : 'API';
        $usuario = isset($payload->usuarioId) ? (int) $payload->usuarioId : null;

        return [
            'PROD_Nome' => $nome,
            'PROD_Volume' => $volume ?: null,
            'PROD_Tipo' => $tipo ?: null,
            'PROD_Validade' => $validade ?: null,
            'PROD_Descricao' => $descricao ?: null,
            'PROD_Estoque' => $estoque,
            'PROD_ValorVenda' => $valorVenda,
            'PROD_ValorCompra' => $valorCompra,
            'PROD_Marca' => $marca ?: null,
            'PROD_ID_Fornecedor' => $fornecedor ?: null,
            'PROD_QtdPorCaixa' => $qtdCaixa ?: null,
            'PROD_ID_Loja' => $loja,
            'PROD_CodigoProduto' => $codigo ?: null,
            'PROD_Navegador' => $this->limitarTamanho($navegador, 100),
            'usuario' => $usuario,
        ];
    }

    private function normalizarMovimentacao(object $payload): array
    {
        return [
            'produto' => isset($payload->produtoId) ? (int) $payload->produtoId : null,
            'tipo' => isset($payload->tipo) ? strtolower(trim((string) $payload->tipo)) : null,
            'quantidade' => isset($payload->quantidade) ? max(0, (int) $payload->quantidade) : 0,
            'observacao' => isset($payload->observacao) ? $this->normalizarObservacao($payload->observacao) : null,
            'usuario' => isset($payload->usuarioId) ? (int) $payload->usuarioId : null,
        ];
    }

    private function normalizarFiltrosListagem(object $payload): array
    {
        return [
            'loja' => isset($payload->lojaId) ? (int) $payload->lojaId : null,
            'busca' => isset($payload->busca) ? trim((string) $payload->busca) : null,
        ];
    }

    private function normalizarFiltrosMovimentacao(object $payload): array
    {
        return [
            'produto' => isset($payload->produtoId) ? (int) $payload->produtoId : null,
            'usuario' => isset($payload->usuarioId) ? (int) $payload->usuarioId : null,
            'loja' => isset($payload->lojaId) ? (int) $payload->lojaId : null,
            'dataInicial' => isset($payload->dataInicial) ? trim((string) $payload->dataInicial) : null,
            'dataFinal' => isset($payload->dataFinal) ? trim((string) $payload->dataFinal) : null,
        ];
    }

    private function validarProduto(array $dados, bool $atualizacao = false): void
    {
        if ($dados['PROD_Nome'] === '') {
            $this->responder('erro', 'Informe o nome do produto.');
        }

        if ($dados['PROD_ValorVenda'] < 0) {
            $this->responder('erro', 'O valor de venda não pode ser negativo.');
        }

        if ($dados['PROD_ValorCompra'] < 0) {
            $this->responder('erro', 'O valor de compra não pode ser negativo.');
        }

        if (!$atualizacao && $dados['PROD_ID_Loja'] === null) {
            $this->responder('erro', 'Informe a loja responsável pelo produto.');
        }

        if ($dados['PROD_ID_Loja'] !== null && $dados['PROD_ID_Loja'] <= 0) {
            $this->responder('erro', 'Identificador da loja inválido.');
        }
    }

    private function validarMovimentacao(array $dados): void
    {
        if ($dados['produto'] === null || $dados['produto'] <= 0) {
            $this->responder('erro', 'Produto inválido para movimentação.');
        }

        if (!in_array($dados['tipo'], ['entrada', 'saida', 'ajuste'], true)) {
            $this->responder('erro', 'Tipo de movimentação inválido.');
        }

        if ($dados['tipo'] === 'ajuste' && $dados['quantidade'] < 0) {
            $this->responder('erro', 'Informe a quantidade final desejada para o ajuste de estoque.');
        }

        if ($dados['tipo'] !== 'ajuste' && $dados['quantidade'] <= 0) {
            $this->responder('erro', 'Informe uma quantidade maior que zero para a movimentação.');
        }
    }

    private function carregarProduto(int $produtoId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM produto WHERE PROD_ID = :produto LIMIT 1');
        $stmt->execute([':produto' => $produtoId]);
        $registro = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $registro ?: null;
    }

    private function normalizarValor($valor): float
    {
        if (is_string($valor)) {
            $valor = str_replace(['.', ','], ['', '.'], $valor);
        }

        return (float) $valor;
    }

    private function normalizarObservacao($observacao): ?string
    {
        $texto = trim((string) $observacao);
        return $texto !== '' ? $texto : null;
    }

    private function limitarTamanho(string $texto, int $limite): string
    {
        if ($limite <= 0) {
            return '';
        }

        if (function_exists('mb_substr')) {
            return mb_substr($texto, 0, $limite);
        }

        return substr($texto, 0, $limite);
    }

    private function tratarErro(\Throwable $exception, string $mensagemPadrao): void
    {
        if ($exception instanceof \Exception && $this->isJson($exception->getMessage())) {
            throw $exception;
        }

        $this->responder('erro', $mensagemPadrao, [
            'detalhe' => $exception->getMessage(),
        ]);
    }

    private function responder(string $tipo, string $mensagem, array $dados = []): void
    {
        $payload = array_merge([
            'tipo' => $tipo,
            'msg' => $mensagem,
        ], $dados);

        throw new \Exception(json_encode($payload, JSON_UNESCAPED_UNICODE));
    }

    private function isJson(string $mensagem): bool
    {
        json_decode($mensagem);
        return json_last_error() === JSON_ERROR_NONE;
    }
}
