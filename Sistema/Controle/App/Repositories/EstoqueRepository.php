<?php

namespace Sistema\Controle\App\Repositories;

use PDO;
use Sistema\Controle\App\Core\BaseModel;

class EstoqueRepository extends BaseModel
{
    public function __construct(?PDO $connection = null)
    {
        parent::__construct($connection);
        $this->ensureMovimentacaoTable();
    }

    /**
     * @param array<string,mixed> $dados
     */
    public function createProduto(array $dados): int
    {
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

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array<string,mixed> $dados
     */
    public function updateProduto(int $produtoId, array $dados): void
    {
        $stmt = $this->db->prepare(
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

        $stmt->execute([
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
    }

    /**
     * @param array<string,mixed> $filtros
     * @return array<int,array<string,mixed>>
     */
    public function listarProdutos(array $filtros): array
    {
        $sql = [
            'SELECT p.*,',
            '       COALESCE(SUM(CASE WHEN m.MOV_QUANTIDADE > 0 THEN m.MOV_QUANTIDADE ELSE 0 END), 0) AS totalEntradas,',
            '       COALESCE(SUM(CASE WHEN m.MOV_QUANTIDADE < 0 THEN ABS(m.MOV_QUANTIDADE) ELSE 0 END), 0) AS totalSaidas',
            '  FROM produto p',
            '  LEFT JOIN produto_movimentacao m ON m.PROD_ID = p.PROD_ID',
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

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function atualizarEstoque(int $produtoId, int $estoque): void
    {
        $stmt = $this->db->prepare('UPDATE produto SET PROD_Estoque = :estoque WHERE PROD_ID = :id');
        $stmt->execute([
            ':estoque' => $estoque,
            ':id' => $produtoId,
        ]);
    }

    public function registrarMovimentacao(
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

    /**
     * @param array<string,mixed> $filtros
     * @return array<int,array<string,mixed>>
     */
    public function listarMovimentacoes(array $filtros): array
    {
        $sql = [
            'SELECT m.*, p.PROD_Nome',
            '  FROM produto_movimentacao m',
            '  INNER JOIN produto p ON p.PROD_ID = m.PROD_ID',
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

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * @return array<string,mixed>|null
     */
    public function buscarProduto(int $produtoId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM produto WHERE PROD_ID = :produto LIMIT 1');
        $stmt->execute([':produto' => $produtoId]);
        $registro = $stmt->fetch(PDO::FETCH_ASSOC);

        return $registro ?: null;
    }

    private function ensureMovimentacaoTable(): void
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
}
