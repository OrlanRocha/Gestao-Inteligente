<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DomainException;
use PDO;
use PDOException;

class EstoqueModel extends Model
{
    public function all(?string $search = null): array
    {
        if ($search !== null && trim($search) !== '') {
            $term = '%' . trim($search) . '%';
            $stmt = $this->db->prepare(
                'SELECT id, sku, descricao, categoria, quantidade, estoque_minimo, custo_medio, preco_venda, venda_direta, ativo, updated_at
                 FROM estoque
                 WHERE sku LIKE :term1 OR descricao LIKE :term2 OR categoria LIKE :term3
                 ORDER BY descricao ASC'
            );
            $stmt->bindValue(':term1', $term);
            $stmt->bindValue(':term2', $term);
            $stmt->bindValue(':term3', $term);
            $stmt->execute();
            return $stmt->fetchAll();
        }

        $sql = 'SELECT id, sku, descricao, categoria, quantidade, estoque_minimo, custo_medio, preco_venda, venda_direta, ativo, updated_at
                FROM estoque
                ORDER BY descricao ASC';
        return $this->db->query($sql)->fetchAll();
    }

    public function disponiveisParaVenda(): array
    {
        $sql = 'SELECT id, sku, descricao, categoria, quantidade, preco_venda
                FROM estoque
                WHERE ativo = 1 AND quantidade > 0 AND preco_venda > 0 AND venda_direta = 1
                  AND LOWER(TRIM(categoria)) NOT IN (\'insumo\', \'insumos\')
                ORDER BY descricao ASC';
        return $this->db->query($sql)->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, sku, descricao, categoria, quantidade, estoque_minimo, custo_medio, preco_venda, venda_direta, ativo, updated_at
             FROM estoque
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data, ?int $usuarioId = null): int
    {
        $sql = 'INSERT INTO estoque (sku, descricao, categoria, quantidade, estoque_minimo, custo_medio, preco_venda, venda_direta, ativo, created_at, updated_at)
                VALUES (:sku, :descricao, :categoria, :quantidade, :estoque_minimo, :custo_medio, :preco_venda, :direta, 1, NOW(), NOW())';

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':sku', strtoupper(trim((string) $data['sku'])));
            $stmt->bindValue(':descricao', trim((string) $data['descricao']));
            $stmt->bindValue(':categoria', trim((string) ($data['categoria'] ?? 'Geral')) ?: 'Geral');
            $stmt->bindValue(':quantidade', (int) $data['quantidade'], PDO::PARAM_INT);
            $stmt->bindValue(':estoque_minimo', (int) ($data['estoque_minimo'] ?? 5), PDO::PARAM_INT);
            $stmt->bindValue(':custo_medio', (float) $data['custo_medio']);
            $stmt->bindValue(':direta', (int) ($data['venda_direta'] ?? 1), PDO::PARAM_INT);
            $stmt->bindValue(':preco_venda', (float) ($data['preco_venda'] ?? $data['custo_medio']));
            $stmt->execute();

            $id = (int) $this->db->lastInsertId();
            if ((int) $data['quantidade'] > 0) {
                $this->registrarMovimentacao(
                    $id,
                    'entrada',
                    (int) $data['quantidade'],
                    (float) $data['custo_medio'],
                    'Cadastro inicial',
                    $usuarioId
                );
            }

            $this->db->commit();
            return $id;
        } catch (PDOException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ((int) $exception->getCode() === 23000) {
                throw new DomainException('Já existe um produto cadastrado com este SKU.', 422, $exception);
            }
            throw $exception;
        }
    }

    public function update(int $id, array $data, ?int $usuarioId = null): void
    {
        $existing = $this->find($id);
        if ($existing === null) {
            throw new DomainException('Produto não encontrado.');
        }

        $novaQuantidade = (int) ($data['quantidade'] ?? $existing['quantidade']);
        $diferenca = $novaQuantidade - (int) $existing['quantidade'];

        $this->db->beginTransaction();
        try {
            $sql = 'UPDATE estoque
                    SET sku = :sku,
                        descricao = :descricao,
                        categoria = :categoria,
                        quantidade = :quantidade,
                        estoque_minimo = :estoque_minimo,
                        custo_medio = :custo_medio,
                        preco_venda = :preco_venda,
                        venda_direta = :direta,
                        updated_at = NOW()
                    WHERE id = :id';
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':sku', strtoupper(trim((string) ($data['sku'] ?? $existing['sku']))));
            $stmt->bindValue(':descricao', trim((string) ($data['descricao'] ?? $existing['descricao'])));
            $stmt->bindValue(':categoria', trim((string) ($data['categoria'] ?? $existing['categoria'])) ?: 'Geral');
            $stmt->bindValue(':quantidade', $novaQuantidade, PDO::PARAM_INT);
            $stmt->bindValue(':estoque_minimo', (int) ($data['estoque_minimo'] ?? $existing['estoque_minimo']), PDO::PARAM_INT);
            $stmt->bindValue(':custo_medio', (float) ($data['custo_medio'] ?? $existing['custo_medio']));
            $stmt->bindValue(':direta', (int) ($data['venda_direta'] ?? $existing['venda_direta'] ?? 1), PDO::PARAM_INT);
            $stmt->bindValue(':preco_venda', (float) ($data['preco_venda'] ?? $existing['preco_venda']));
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            if ($diferenca !== 0) {
                $this->registrarMovimentacao(
                    $id,
                    'ajuste',
                    abs($diferenca),
                    (float) ($data['custo_medio'] ?? $existing['custo_medio']),
                    sprintf('Ajuste de cadastro (%+d)', $diferenca),
                    $usuarioId
                );
            }

            $this->db->commit();
        } catch (PDOException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ((int) $exception->getCode() === 23000) {
                throw new DomainException('SKU já utilizado por outro produto.', 422, $exception);
            }
            throw $exception;
        }
    }

    public function movimentar(
        int $produtoId,
        string $tipo,
        int $quantidade,
        float $valorUnitario,
        string $observacao,
        ?int $usuarioId = null,
        ?int $fornecedorId = null
    ): void {
        if (!in_array($tipo, ['entrada', 'saida', 'ajuste'], true)) {
            throw new DomainException('Tipo de movimentação inválido.');
        }

        if ($quantidade <= 0) {
            throw new DomainException('A quantidade movimentada deve ser maior que zero.');
        }

        $produto = $this->find($produtoId);
        if ($produto === null) {
            throw new DomainException('Produto não encontrado.');
        }

        $atual = (int) $produto['quantidade'];
        $novoSaldo = match ($tipo) {
            'entrada' => $atual + $quantidade,
            'saida' => $atual - $quantidade,
            'ajuste' => $quantidade,
        };

        if ($novoSaldo < 0) {
            throw new DomainException(
                sprintf('Estoque insuficiente para %s (disponível: %d).', $produto['descricao'], $atual)
            );
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('UPDATE estoque SET quantidade = :quantidade, updated_at = NOW() WHERE id = :id');
            $stmt->bindValue(':quantidade', $novoSaldo, PDO::PARAM_INT);
            $stmt->bindValue(':id', $produtoId, PDO::PARAM_INT);
            $stmt->execute();

            $this->registrarMovimentacao($produtoId, $tipo, $quantidade, $valorUnitario, $observacao, $usuarioId, $fornecedorId);
            $this->db->commit();
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM estoque WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function movimentacoesRecentes(int $limit = 15): array
    {
        try {
            $sql = 'SELECT m.id, m.produto_id, e.sku, e.descricao AS produto_descricao,
                           m.fornecedor_id, COALESCE(f.nome_fantasia, f.razao_social) AS fornecedor_nome,
                           m.tipo, m.quantidade, m.valor_unitario, m.observacao, m.created_at
                    FROM estoque_movimentacoes m
                    LEFT JOIN estoque e ON e.id = m.produto_id
                    LEFT JOIN fornecedores f ON f.id = m.fornecedor_id
                    ORDER BY m.created_at DESC, m.id DESC
                    LIMIT :limit';
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException) {
            return [];
        }
    }

    public function registrarMovimentacao(
        int $produtoId,
        string $tipo,
        int $quantidade,
        float $valor,
        string $observacao,
        ?int $usuarioId = null,
        ?int $fornecedorId = null
    ): void {
        $sql = 'INSERT INTO estoque_movimentacoes (produto_id, usuario_id, fornecedor_id, tipo, quantidade, valor_unitario, observacao, created_at)
                VALUES (:produto_id, :usuario_id, :fornecedor_id, :tipo, :quantidade, :valor_unitario, :observacao, NOW())';
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':produto_id', $produtoId, PDO::PARAM_INT);
        $stmt->bindValue(':usuario_id', $usuarioId, $usuarioId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':fornecedor_id', $fornecedorId && $fornecedorId > 0 ? $fornecedorId : null, $fornecedorId && $fornecedorId > 0 ? PDO::PARAM_INT : PDO::PARAM_NULL);
        $stmt->bindValue(':tipo', $tipo);
        $stmt->bindValue(':quantidade', $quantidade, PDO::PARAM_INT);
        $stmt->bindValue(':valor_unitario', $valor);
        $stmt->bindValue(':observacao', $observacao);
        $stmt->execute();
    }
}
