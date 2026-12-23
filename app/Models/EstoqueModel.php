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
                'SELECT id, sku, descricao, categoria, unidade, quantidade, quantidade - COALESCE((SELECT SUM(l.quantidade) FROM uo_estoque_lotes l WHERE l.produto_id=uo_estoque.id AND l.validade<CURDATE()),0) AS disponivel, estoque_minimo, custo_medio, preco_venda, venda_direta, ativo, updated_at
                 FROM uo_estoque
                 WHERE sku LIKE :term1 OR descricao LIKE :term2 OR categoria LIKE :term3
                 ORDER BY descricao ASC'
            );
            $stmt->bindValue(':term1', $term);
            $stmt->bindValue(':term2', $term);
            $stmt->bindValue(':term3', $term);
            $stmt->execute();
            return $stmt->fetchAll();
        }

        $sql = 'SELECT id, sku, descricao, categoria, unidade, quantidade, quantidade - COALESCE((SELECT SUM(l.quantidade) FROM uo_estoque_lotes l WHERE l.produto_id=uo_estoque.id AND l.validade<CURDATE()),0) AS disponivel, estoque_minimo, custo_medio, preco_venda, venda_direta, ativo, updated_at
                FROM uo_estoque
                ORDER BY descricao ASC';
        return $this->db->query($sql)->fetchAll();
    }

    public function disponiveisParaVenda(): array
    {
        $sql = 'SELECT id, sku, descricao, categoria, unidade, quantidade - COALESCE((SELECT SUM(l.quantidade) FROM uo_estoque_lotes l WHERE l.produto_id=uo_estoque.id AND l.validade<CURDATE()),0) AS saldo, preco_venda
                FROM uo_estoque
                WHERE ativo = 1 AND quantidade > 0 AND preco_venda > 0 AND venda_direta = 1
                  AND LOWER(TRIM(categoria)) NOT IN (\'insumo\', \'insumos\')
                HAVING saldo >= 1 ORDER BY descricao ASC';
        $itens = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        foreach ($itens as &$item) {
            $item['quantidade'] = $item['saldo'];
        }
        return $itens;
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, sku, descricao, categoria, unidade, quantidade, quantidade - COALESCE((SELECT SUM(l.quantidade) FROM uo_estoque_lotes l WHERE l.produto_id=uo_estoque.id AND l.validade<CURDATE()),0) AS disponivel, estoque_minimo, custo_medio, preco_venda, venda_direta, ativo, updated_at
             FROM uo_estoque
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function cadastrarUnidade(array $dados, int $usuarioId): int
    {
        $nome = trim((string) ($dados['nome'] ?? ''));
        $preco = str_replace(',', '.', trim((string) ($dados['preco'] ?? '')));
        $quantidade = trim((string) ($dados['quantidade'] ?? ''));
        $codigo = (string) ($dados['codigo'] ?? '');
        if ($nome === '' || mb_strlen($nome) > 100) {
            throw new DomainException('Escreva o nome do produto com até 100 caracteres.');
        }
        if (!preg_match('/^[0-9]{1,7}([.][0-9]{1,2})?$/D', $preco) || (float) $preco <= 0) {
            throw new DomainException('Informe o preço de uma unidade em reais. Por exemplo, 8,50.');
        }
        if (!preg_match('/^[1-9][0-9]{0,5}$/D', $quantidade)) {
            throw new DomainException('Informe quantas unidades você tem, de 1 a 999999.');
        }
        if (!preg_match('/^[A-F0-9]{12}$/D', $codigo)) {
            throw new DomainException('Atualize o painel e tente novamente.');
        }
        return $this->gravarItem([
            'sku'=>'UN-'.$codigo, 'descricao'=>$nome, 'categoria'=>'Geral',
            'quantidade'=>$quantidade, 'preco_venda'=>$preco, 'custo_medio'=>0,
            'estoque_minimo'=>0, 'venda_direta'=>1,
        ], $usuarioId, true);
    }

    public function create(array $data, ?int $usuarioId = null): int
    {
        return $this->gravarItem($data, $usuarioId, false);
    }

    private function gravarItem(array $data, ?int $usuarioId, bool $publicar): int
    {
        $unidade = strtolower(trim((string) ($data['unidade'] ?? 'un')));
        if (!in_array($unidade, LoteModel::UNIDADES, true)) {
            throw new DomainException('Unidade de estoque inválida.');
        }
        $quantidade = LoteModel::decimal($data['quantidade'] ?? 0);
        $sql = 'INSERT INTO uo_estoque (sku, descricao, categoria, unidade, quantidade, estoque_minimo, custo_medio, preco_venda, venda_direta, ativo, created_at, updated_at)
                VALUES (:sku, :descricao, :categoria, :unidade, :quantidade, :estoque_minimo, :custo_medio, :preco_venda, :direta, 1, NOW(), NOW())';

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':sku', strtoupper(trim((string) $data['sku'])));
            $stmt->bindValue(':descricao', trim((string) $data['descricao']));
            $stmt->bindValue(':categoria', trim((string) ($data['categoria'] ?? 'Geral')) ?: 'Geral');
            $stmt->bindValue(':unidade', $unidade);
            $stmt->bindValue(':quantidade', 0);
            $stmt->bindValue(':estoque_minimo', LoteModel::decimal($data['estoque_minimo'] ?? 5));
            $stmt->bindValue(':custo_medio', (float) $data['custo_medio']);
            $stmt->bindValue(':direta', (int) ($data['venda_direta'] ?? 1), PDO::PARAM_INT);
            $stmt->bindValue(':preco_venda', (float) ($data['preco_venda'] ?? $data['custo_medio']));
            $stmt->execute();

            $id = (int) $this->db->lastInsertId();
            if ($quantidade > 0) {
                (new LoteModel($this->db))->movimentar($id, 'entrada', $quantidade, (float) $data['custo_medio'],
                    'Cadastro inicial', $usuarioId, null, (string) ($data['lote'] ?? ''), $data['validade'] ?? null);
            }
            if ($publicar) {
                (new ProdutoModel($this->db))->create([
                    'sku'=>$data['sku'], 'nome'=>$data['descricao'], 'categoria'=>$data['categoria'],
                    'preco_venda'=>$data['preco_venda'], 'estoque_id'=>$id,
                ]);
            }
            $this->db->commit();
            return $id;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ((int) $exception->getCode() === 23000) {
                throw new DomainException($publicar ? 'Este código já foi usado. Confira o estoque antes de cadastrar de novo.'
                    : 'Já existe um produto cadastrado com este SKU.', 422, $exception);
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

        // A edição cadastral nunca sobrescreve o saldo ou o custo de uma entrada concorrente.
        $this->db->beginTransaction();
        try {
            $sql = 'UPDATE uo_estoque
                    SET sku = :sku,
                        descricao = :descricao,
                        categoria = :categoria,
                        estoque_minimo = :estoque_minimo,
                        preco_venda = :preco_venda,
                        venda_direta = :direta,
                        updated_at = NOW()
                    WHERE id = :id';
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':sku', strtoupper(trim((string) ($data['sku'] ?? $existing['sku']))));
            $stmt->bindValue(':descricao', trim((string) ($data['descricao'] ?? $existing['descricao'])));
            $stmt->bindValue(':categoria', trim((string) ($data['categoria'] ?? $existing['categoria'])) ?: 'Geral');
            $stmt->bindValue(':estoque_minimo', LoteModel::decimal($data['estoque_minimo'] ?? $existing['estoque_minimo']));
            $stmt->bindValue(':direta', (int) ($data['venda_direta'] ?? $existing['venda_direta'] ?? 1), PDO::PARAM_INT);
            $stmt->bindValue(':preco_venda', (float) ($data['preco_venda'] ?? $existing['preco_venda']));
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            $this->db->commit();
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ((int) $exception->getCode() === 23000) {
                throw new DomainException('SKU já utilizado por outro produto.', 422, $exception);
            }
            throw $exception;
        }
    }

    public function movimentar(int $produtoId, string $tipo, float $quantidade, float $valorUnitario,
        string $observacao, ?int $usuarioId = null, ?int $fornecedorId = null, string $lote = '', ?string $validade = null, ?string $chave = null): void
    {
        $this->db->beginTransaction();
        try {
            if ($chave !== null) {
                (new RecebimentoModel($this->db))->reservarOperacao($chave);
            }
            (new LoteModel($this->db))->movimentar($produtoId, $tipo, $quantidade, $valorUnitario, $observacao,
                $usuarioId, $fornecedorId, $lote, $validade);
            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare(
            'DELETE FROM uo_estoque WHERE id=? AND quantidade=0
             AND NOT EXISTS (SELECT 1 FROM uo_estoque_movimentacoes WHERE produto_id=?)
             AND NOT EXISTS (SELECT 1 FROM uo_compra_itens WHERE produto_id=?)'
        );
        $stmt->execute([$id, $id, $id]);
        if (!$stmt->rowCount()) {
            throw new DomainException('Somente itens sem saldo, compras ou movimentações podem ser excluídos.');
        }
    }

    public function movimentacoesRecentes(int $limit = 15): array
    {
        try {
            $sql = 'SELECT m.id, m.produto_id, e.sku, e.descricao AS produto_descricao,
                           m.fornecedor_id, COALESCE(f.nome_fantasia, f.razao_social) AS fornecedor_nome,
                           e.unidade, l.codigo AS lote, m.saldo_anterior, m.saldo_final, m.tipo, m.quantidade, m.valor_unitario, m.observacao, m.created_at
                    FROM uo_estoque_movimentacoes m
                    LEFT JOIN uo_estoque e ON e.id = m.produto_id
                    LEFT JOIN uo_estoque_lotes l ON l.id=m.lote_id
                    LEFT JOIN uo_fornecedores f ON f.id = m.fornecedor_id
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
}
