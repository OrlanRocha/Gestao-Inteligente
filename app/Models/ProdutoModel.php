<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DomainException;
use PDO;
use PDOException;

class ProdutoModel extends Model
{
    public function all(?string $search = null, bool $apenasAtivos = false): array
    {
        try {
            $where = [];
            $params = [];
            if ($apenasAtivos) {
                $where[] = 'p.ativo = 1';
            }
            if ($search !== null && trim($search) !== '') {
                $where[] = '(p.nome LIKE :t1 OR p.sku LIKE :t2 OR p.categoria LIKE :t3)';
                $term = '%' . trim($search) . '%';
                $params[':t1'] = $term;
                $params[':t2'] = $term;
                $params[':t3'] = $term;
            }

            $sql = 'SELECT p.*, e.descricao AS estoque_nome, IF(e.ativo=1, e.quantidade - COALESCE((SELECT SUM(l.quantidade) FROM uo_estoque_lotes l WHERE l.produto_id=e.id AND l.validade<CURDATE()),0),0) AS estoque_saldo, e.custo_medio AS estoque_custo
                    FROM uo_produtos p
                    LEFT JOIN uo_estoque e ON e.id = p.estoque_id';
            if (!empty($where)) {
                $sql .= ' WHERE ' . implode(' AND ', $where);
            }
            $sql .= ' ORDER BY p.categoria ASC, p.nome ASC';

            $stmt = $this->db->prepare($sql);
            foreach ($params as $k => $v) {
                $stmt->bindValue($k, $v);
            }
            $stmt->execute();
            $produtos = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            return $this->anexarComponentes($produtos);
        } catch (PDOException) {
            return [];
        }
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM uo_produtos WHERE id = :id LIMIT 1');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }
        $lista = $this->anexarComponentes([$row]);
        return $lista[0] ?? null;
    }

    public function create(array $data): int
    {
        $sku = strtoupper(trim((string) ($data['sku'] ?? '')));
        $nome = trim((string) ($data['nome'] ?? ''));
        if ($sku === '' || $nome === '') {
            throw new DomainException('Informe SKU e nome do produto.');
        }

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO uo_produtos (sku, nome, descricao, categoria, preco_venda, imagem, permite_personalizar, estoque_id, ativo, created_at, updated_at)
                 VALUES (:sku, :nome, :desc, :cat, :preco, :img, :pers, :est_id, 1, NOW(), NOW())'
            );
            $estId = (int) ($data['estoque_id'] ?? 0);
            $stmt->bindValue(':sku', $sku);
            $stmt->bindValue(':nome', $nome);
            $stmt->bindValue(':desc', trim((string) ($data['descricao'] ?? '')) ?: null);
            $stmt->bindValue(':cat', trim((string) ($data['categoria'] ?? 'Lanches')) ?: 'Lanches');
            $stmt->bindValue(':preco', max(0.0, (float) str_replace(',', '.', (string) ($data['preco_venda'] ?? 0))));
            $stmt->bindValue(':img', trim((string) ($data['imagem'] ?? '')) ?: null);
            $stmt->bindValue(':pers', !empty($data['permite_personalizar']) ? 1 : 0, PDO::PARAM_INT);
            $stmt->bindValue(':est_id', $estId > 0 ? $estId : null, $estId > 0 ? PDO::PARAM_INT : PDO::PARAM_NULL);
            return (new RecursosModel($this->db))->reservar('produtos',function () use ($stmt) {
                $stmt->execute();
                return (int)$this->db->lastInsertId();
            });
        } catch (PDOException $e) {
            if ((int) $e->getCode() === 23000) {
                throw new DomainException('Já existe um produto cadastrado com este SKU.', 422, $e);
            }
            throw $e;
        }
    }

    public function update(int $id, array $data): void
    {
        $existing = $this->find($id);
        if ($existing === null) {
            throw new DomainException('Produto não encontrado.');
        }

        $sku = strtoupper(trim((string) ($data['sku'] ?? $existing['sku'])));
        $nome = trim((string) ($data['nome'] ?? $existing['nome']));
        if ($sku === '' || $nome === '') {
            throw new DomainException('SKU e nome são obrigatórios.');
        }

        try {
            $imgFinal = array_key_exists('imagem', $data)
                ? (trim((string) $data['imagem']) ?: null)
                : ($existing['imagem'] ?? null);

            $stmt = $this->db->prepare(
                'UPDATE uo_produtos
                 SET sku = :sku,
                     nome = :nome,
                     descricao = :desc,
                     categoria = :cat,
                     preco_venda = :preco,
                     imagem = :img,
                     permite_personalizar = :pers,
                     estoque_id = :est_id,
                     ativo = :ativo,
                     updated_at = NOW()
                 WHERE id = :id'
            );
            $estId = (int) ($data['estoque_id'] ?? 0);
            $stmt->bindValue(':sku', $sku);
            $stmt->bindValue(':nome', $nome);
            $stmt->bindValue(':desc', trim((string) ($data['descricao'] ?? '')) ?: null);
            $stmt->bindValue(':cat', trim((string) ($data['categoria'] ?? 'Lanches')) ?: 'Lanches');
            $stmt->bindValue(':preco', max(0.0, (float) str_replace(',', '.', (string) ($data['preco_venda'] ?? $existing['preco_venda']))));
            $stmt->bindValue(':img', $imgFinal);
            $stmt->bindValue(':pers', !empty($data['permite_personalizar']) ? 1 : 0, PDO::PARAM_INT);
            $stmt->bindValue(':est_id', $estId > 0 ? $estId : null, $estId > 0 ? PDO::PARAM_INT : PDO::PARAM_NULL);
            $stmt->bindValue(':ativo', isset($data['ativo']) ? (int) (bool) $data['ativo'] : (int) $existing['ativo'], PDO::PARAM_INT);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            if (!$existing['ativo'] && !empty($data['ativo'])) {
                (new RecursosModel($this->db))->reservar('produtos',fn()=>$stmt->execute());
            } else {
                $stmt->execute();
            }
        } catch (PDOException $e) {
            if ((int) $e->getCode() === 23000) {
                throw new DomainException('SKU já utilizado por outro produto.', 422, $e);
            }
            throw $e;
        }
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM uo_produtos WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function adicionarComponente(int $produtoId, array $data): void
    {
        $insumoId = (int) ($data['insumo_id'] ?? 0);
        if ($insumoId <= 0) {
            throw new DomainException('Selecione um insumo do estoque.');
        }

        $nomeExib = trim((string) ($data['nome_exibicao'] ?? ''));
        if ($nomeExib === '') {
            $eStmt = $this->db->prepare('SELECT descricao FROM uo_estoque WHERE id = :id LIMIT 1');
            $eStmt->bindValue(':id', $insumoId, PDO::PARAM_INT);
            $eStmt->execute();
            $nomeExib = (string) ($eStmt->fetchColumn() ?: 'Insumo #' . $insumoId);
        }

        $qtd = LoteModel::decimal($data['quantidade_consumo'] ?? 1);
        if ($qtd <= 0 || round($qtd, 3) !== $qtd) {
            throw new DomainException('Use uma quantidade positiva com até três casas decimais.');
        }
        $insumo = (new EstoqueModel($this->db))->find($insumoId);
        if (!$insumo) {
            throw new DomainException('Insumo não encontrado.');
        }
        $unidade = strtolower(trim((string) ($data['unidade'] ?? ''))) ?: $insumo['unidade'];
        LoteModel::converter($qtd, $unidade, $insumo['unidade']);
        $precoAdd = max(0.0, (float) str_replace(',', '.', (string) ($data['preco_adicional'] ?? 0)));

        $stmt = $this->db->prepare(
            'INSERT INTO uo_produto_componentes
                (produto_id, insumo_id, nome_exibicao, quantidade_consumo, unidade, removivel, adicionavel, preco_adicional)
             VALUES
                (:pid, :iid, :nome, :qtd, :un, :rem, :add, :preco)'
        );
        $stmt->bindValue(':pid', $produtoId, PDO::PARAM_INT);
        $stmt->bindValue(':iid', $insumoId, PDO::PARAM_INT);
        $stmt->bindValue(':nome', $nomeExib);
        $stmt->bindValue(':qtd', $qtd);
        $stmt->bindValue(':un', $unidade);
        $stmt->bindValue(':rem', !empty($data['removivel']) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':add', !empty($data['adicionavel']) ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':preco', $precoAdd);
        $stmt->execute();
    }

    public function removerComponente(int $componenteId): void
    {
        $stmt = $this->db->prepare('DELETE FROM uo_produto_componentes WHERE id = :id');
        $stmt->bindValue(':id', $componenteId, PDO::PARAM_INT);
        $stmt->execute();
    }

    private function anexarComponentes(array $produtos): array
    {
        if (empty($produtos)) {
            return [];
        }
        $ids = array_map(static fn(array $p): int => (int) $p['id'], $produtos);
        $in = implode(',', $ids);

        $rows = $this->db->query(
            "SELECT pc.*, e.sku AS insumo_sku, e.descricao AS insumo_descricao, e.custo_medio AS insumo_custo, e.unidade AS unidade_base, IF(e.ativo=1, e.quantidade - COALESCE((SELECT SUM(l.quantidade) FROM uo_estoque_lotes l WHERE l.produto_id=e.id AND l.validade<CURDATE()),0),0) AS insumo_saldo
             FROM uo_produto_componentes pc
             LEFT JOIN uo_estoque e ON e.id = pc.insumo_id
             WHERE pc.produto_id IN ({$in})
             ORDER BY pc.id ASC"
        )->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $porProd = [];
        foreach ($rows as $r) {
            $unidade = strtolower(trim($r['unidade']));
            $base = $r['unidade_base'] ?? 'un';
            // As fichas anteriores à migração usavam rótulos livres por porção.
            $r['consumo_base'] = $base === 'un' ? (float) $r['quantidade_consumo']
                : LoteModel::converter((float) $r['quantidade_consumo'], $unidade, $base);
            $porProd[(int) $r['produto_id']][] = $r;
        }

        foreach ($produtos as &$p) {
            $comps = $porProd[(int) $p['id']] ?? [];
            $p['componentes'] = $comps;

            $custo = 0.0;
            if (!empty($comps)) {
                foreach ($comps as $c) {
                    $custo += (float) ($c['insumo_custo'] ?? 0) * (float) $c['consumo_base'];
                }
            } else {
                $custo = (float) ($p['estoque_custo'] ?? 0);
            }
            $p['custo_ficha'] = round($custo, 2);
            $preco = (float) ($p['preco_venda'] ?? 0);
            $p['margem_pct'] = $preco > 0 ? round((($preco - $custo) / $preco) * 100, 1) : 0.0;

            // Calcula disponibilidade real para exibição na Loja Online
            if (!empty($comps)) {
                $minPossivel = PHP_INT_MAX;
                $porInsumo = [];
                foreach ($comps as $c) {
                    $idInsumo = $c['insumo_id'];
                    $porInsumo[$idInsumo] = round(($porInsumo[$idInsumo] ?? 0) + $c['consumo_base'], 6);
                    $saldo = round((float) $c['insumo_saldo'] * 1000000);
                    $consumo = max(1, round($porInsumo[$idInsumo] * 1000000));
                    $minPossivel = min($minPossivel, (int) floor($saldo / $consumo));
                }
                $p['disponivel_venda'] = $minPossivel === PHP_INT_MAX ? 0 : $minPossivel;
            } elseif (!empty($p['estoque_id'])) {
                $p['disponivel_venda'] = (int) ($p['estoque_saldo'] ?? 0);
            } else {
                // Produto sem ficha e sem vínculo direto de estoque: considera disponível
                $p['disponivel_venda'] = 99;
            }
        }
        unset($p);

        return $produtos;
    }

    /**
     * Retorna apenas produtos ativos com quantidade disponível > 1
     * (se tiver 1 ou menos, não exibe na tela pública da loja).
     */
    public function disponiveisParaLoja(): array
    {
        $todos = $this->all(null, true);
        return array_values(array_filter(
            $todos,
            static fn(array $p): bool => (float) $p['preco_venda'] > 0 && (int) ($p['disponivel_venda'] ?? 0) > 1
        ));
    }
}
