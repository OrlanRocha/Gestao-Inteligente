<?php

namespace App\Models;

use App\Core\Model;
use PDO;

class EstoqueModel extends Model
{
    public function all(): array
    {
        $sql = 'SELECT id, sku, descricao, quantidade, custo_medio, updated_at FROM estoque ORDER BY descricao';
        return $this->db->query($sql)->fetchAll();
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO estoque (sku, descricao, quantidade, custo_medio, created_at, updated_at)
                VALUES (:sku, :descricao, :quantidade, :custo_medio, NOW(), NOW())';
        $statement = $this->db->prepare($sql);
        $statement->bindValue(':sku', $data['sku']);
        $statement->bindValue(':descricao', $data['descricao']);
        $statement->bindValue(':quantidade', $data['quantidade'], PDO::PARAM_INT);
        $statement->bindValue(':custo_medio', $data['custo_medio']);
        $statement->execute();

        $id = (int) $this->db->lastInsertId();
        $this->registrarMovimentacao($id, 'entrada', $data['quantidade'], $data['custo_medio'], 'Cadastro inicial');
        return $id;
    }

    public function update(int $id, array $data): void
    {
        $sql = <<<SQL
            UPDATE estoque
            SET descricao = :descricao,
                quantidade = :quantidade,
                custo_medio = :custo_medio,
                updated_at = NOW()
            WHERE id = :id
        SQL;
        $statement = $this->db->prepare($sql);
        $statement->bindValue(':descricao', $data['descricao']);
        $statement->bindValue(':quantidade', $data['quantidade'], PDO::PARAM_INT);
        $statement->bindValue(':custo_medio', $data['custo_medio']);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
    }

    public function registrarMovimentacao(int $produtoId, string $tipo, int $quantidade, float $valor, string $observacao): void
    {
        $sql = 'INSERT INTO estoque_movimentacoes (produto_id, tipo, quantidade, valor_unitario, observacao, created_at)
                VALUES (:produto_id, :tipo, :quantidade, :valor_unitario, :observacao, NOW())';
        $statement = $this->db->prepare($sql);
        $statement->bindValue(':produto_id', $produtoId, PDO::PARAM_INT);
        $statement->bindValue(':tipo', $tipo);
        $statement->bindValue(':quantidade', $quantidade, PDO::PARAM_INT);
        $statement->bindValue(':valor_unitario', $valor);
        $statement->bindValue(':observacao', $observacao);
        $statement->execute();
    }
}
