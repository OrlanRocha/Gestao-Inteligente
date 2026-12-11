<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DomainException;
use PDO;
use PDOException;

class PdvModel extends Model
{
    public const array STATUS_PERMITIDOS = [
        'aberto',
        'em_andamento',
        'em_retirada',
        'saiu_entrega',
        'concluido',
        'cancelado',
    ];

    public function vendasAbertas(int $limit = 20): array
    {
        try {
            $sql = "SELECT id, numero_pedido, cliente_nome, tipo, endereco_entrega, forma_pagamento,
                           subtotal, taxa_entrega, desconto, total, observacao, status, created_at
                    FROM pedidoloja
                    WHERE status IN ('aberto', 'em_andamento', 'em_retirada', 'saiu_entrega')
                    ORDER BY created_at DESC
                    LIMIT :limit";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $this->anexarItens($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
        } catch (PDOException) {
            return [];
        }
    }

    public function historico(int $limit = 20): array
    {
        try {
            $sql = "SELECT id, numero_pedido, cliente_nome, tipo, endereco_entrega, forma_pagamento,
                           subtotal, taxa_entrega, desconto, total, observacao, status, created_at, updated_at
                    FROM pedidoloja
                    WHERE status IN ('concluido', 'cancelado')
                    ORDER BY updated_at DESC
                    LIMIT :limit";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $this->anexarItens($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
        } catch (PDOException) {
            return [];
        }
    }

    public function findWithItems(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM pedidoloja WHERE id = :id LIMIT 1');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $pedido = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$pedido) {
            return null;
        }

        $itensStmt = $this->db->prepare(
            'SELECT id, produto_id, descricao, quantidade, preco_unitario, subtotal
             FROM pedido_itens
             WHERE pedido_id = :pedido_id'
        );
        $itensStmt->bindValue(':pedido_id', $id, PDO::PARAM_INT);
        $itensStmt->execute();
        $pedido['itens'] = $itensStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return $pedido;
    }

    public function criarVenda(array $dados, array $itens, ?int $usuarioId = null): int
    {
        if (empty($itens)) {
            throw new DomainException('Adicione pelo menos um item para registrar a venda.');
        }

        $tipo = ($dados['tipo'] ?? 'balcao') === 'delivery' ? 'delivery' : 'balcao';
        $endereco = $tipo === 'delivery' ? trim((string) ($dados['endereco_entrega'] ?? '')) : null;
        if ($tipo === 'delivery' && ($endereco === null || $endereco === '')) {
            throw new DomainException('Informe o endereço de entrega para pedidos de delivery.');
        }

        $formaPagamento = in_array(
            $dados['forma_pagamento'] ?? 'pix',
            ['dinheiro', 'pix', 'cartao_credito', 'cartao_debito'],
            true
        ) ? (string) $dados['forma_pagamento'] : 'pix';

        $taxaEntrega = $tipo === 'delivery' ? max(0.0, (float) ($dados['taxa_entrega'] ?? 0)) : 0.0;
        $desconto = max(0.0, (float) ($dados['desconto'] ?? 0));

        $this->db->beginTransaction();
        try {
            $subtotal = 0.0;
            $itensResolvidos = [];

            $prodStmt = $this->db->prepare(
                'SELECT id, descricao, quantidade, preco_venda FROM estoque WHERE id = :id FOR UPDATE'
            );

            foreach ($itens as $item) {
                $produtoId = (int) ($item['produto_id'] ?? 0);
                $quantidade = (int) ($item['quantidade'] ?? 0);

                if ($produtoId <= 0 || $quantidade <= 0) {
                    continue;
                }

                $prodStmt->bindValue(':id', $produtoId, PDO::PARAM_INT);
                $prodStmt->execute();
                $produto = $prodStmt->fetch(PDO::FETCH_ASSOC);

                if (!$produto) {
                    throw new DomainException("Produto #{$produtoId} não encontrado no estoque.");
                }

                if ((int) $produto['quantidade'] < $quantidade) {
                    throw new DomainException(
                        sprintf(
                            'Estoque insuficiente para "%s" (disponível: %d).',
                            $produto['descricao'],
                            (int) $produto['quantidade']
                        )
                    );
                }

                $precoUnitario = (float) $produto['preco_venda'];
                $itemSubtotal = round($precoUnitario * $quantidade, 2);
                $subtotal += $itemSubtotal;

                $itensResolvidos[] = [
                    'produto_id' => $produtoId,
                    'descricao' => (string) $produto['descricao'],
                    'quantidade' => $quantidade,
                    'preco_unitario' => $precoUnitario,
                    'subtotal' => $itemSubtotal,
                ];
            }

            if (empty($itensResolvidos)) {
                throw new DomainException('Nenhum item válido foi informado para o pedido.');
            }

            $total = max(0.0, round($subtotal + $taxaEntrega - $desconto, 2));
            $numeroPedido = $this->gerarNumeroPedido();

            $clienteId = !empty($dados['cliente_id']) ? (int) $dados['cliente_id'] : null;
            $clienteNome = trim((string) ($dados['cliente_nome'] ?? ''));
            if ($clienteId !== null && $clienteNome === '') {
                $cStmt = $this->db->prepare('SELECT razao_social FROM clientes WHERE id = :id LIMIT 1');
                $cStmt->bindValue(':id', $clienteId, PDO::PARAM_INT);
                $cStmt->execute();
                $clienteNome = (string) ($cStmt->fetchColumn() ?: 'Consumidor Final');
            }
            if ($clienteNome === '') {
                $clienteNome = 'Consumidor Final';
            }

            $statusInicial = $tipo === 'balcao' && !empty($dados['finalizar_imediato'])
                ? 'concluido'
                : 'aberto';

            $insertPedido = $this->db->prepare(
                'INSERT INTO pedidoloja
                 (numero_pedido, cliente_id, usuario_id, cliente_nome, tipo, endereco_entrega, forma_pagamento,
                  subtotal, taxa_entrega, desconto, total, observacao, status, created_at, updated_at)
                 VALUES
                 (:numero_pedido, :cliente_id, :usuario_id, :cliente_nome, :tipo, :endereco_entrega, :forma_pagamento,
                  :subtotal, :taxa_entrega, :desconto, :total, :observacao, :status, NOW(), NOW())'
            );
            $insertPedido->bindValue(':numero_pedido', $numeroPedido);
            $insertPedido->bindValue(':cliente_id', $clienteId, $clienteId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $insertPedido->bindValue(':usuario_id', $usuarioId, $usuarioId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $insertPedido->bindValue(':cliente_nome', $clienteNome);
            $insertPedido->bindValue(':tipo', $tipo);
            $insertPedido->bindValue(':endereco_entrega', $endereco, $endereco === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $insertPedido->bindValue(':forma_pagamento', $formaPagamento);
            $insertPedido->bindValue(':subtotal', $subtotal);
            $insertPedido->bindValue(':taxa_entrega', $taxaEntrega);
            $insertPedido->bindValue(':desconto', $desconto);
            $insertPedido->bindValue(':total', $total);
            $insertPedido->bindValue(':observacao', trim((string) ($dados['observacao'] ?? '')) ?: null);
            $insertPedido->bindValue(':status', $statusInicial);
            $insertPedido->execute();

            $pedidoId = (int) $this->db->lastInsertId();

            $insertItem = $this->db->prepare(
                'INSERT INTO pedido_itens (pedido_id, produto_id, descricao, quantidade, preco_unitario, subtotal)
                 VALUES (:pedido_id, :produto_id, :descricao, :quantidade, :preco_unitario, :subtotal)'
            );
            $baixaEstoque = $this->db->prepare(
                'UPDATE estoque SET quantidade = quantidade - :qtd, updated_at = NOW() WHERE id = :id'
            );
            $movStmt = $this->db->prepare(
                'INSERT INTO estoque_movimentacoes (produto_id, usuario_id, tipo, quantidade, valor_unitario, observacao, created_at)
                 VALUES (:produto_id, :usuario_id, :tipo, :quantidade, :valor_unitario, :observacao, NOW())'
            );

            foreach ($itensResolvidos as $item) {
                $insertItem->bindValue(':pedido_id', $pedidoId, PDO::PARAM_INT);
                $insertItem->bindValue(':produto_id', $item['produto_id'], PDO::PARAM_INT);
                $insertItem->bindValue(':descricao', $item['descricao']);
                $insertItem->bindValue(':quantidade', $item['quantidade'], PDO::PARAM_INT);
                $insertItem->bindValue(':preco_unitario', $item['preco_unitario']);
                $insertItem->bindValue(':subtotal', $item['subtotal']);
                $insertItem->execute();

                $baixaEstoque->bindValue(':qtd', $item['quantidade'], PDO::PARAM_INT);
                $baixaEstoque->bindValue(':id', $item['produto_id'], PDO::PARAM_INT);
                $baixaEstoque->execute();

                $movStmt->bindValue(':produto_id', $item['produto_id'], PDO::PARAM_INT);
                $movStmt->bindValue(':usuario_id', $usuarioId, $usuarioId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
                $movStmt->bindValue(':tipo', 'saida');
                $movStmt->bindValue(':quantidade', $item['quantidade'], PDO::PARAM_INT);
                $movStmt->bindValue(':valor_unitario', $item['preco_unitario']);
                $movStmt->bindValue(':observacao', 'Venda ' . $numeroPedido);
                $movStmt->execute();
            }

            $this->db->commit();
            return $pedidoId;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function atualizarStatus(int $id, string $novoStatus, ?int $usuarioId = null): void
    {
        if (!in_array($novoStatus, self::STATUS_PERMITIDOS, true)) {
            throw new DomainException('Status de pedido inválido.');
        }

        $pedido = $this->findWithItems($id);
        if ($pedido === null) {
            throw new DomainException('Pedido não encontrado.');
        }

        $statusAnterior = (string) $pedido['status'];
        if ($statusAnterior === $novoStatus) {
            return;
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('UPDATE pedidoloja SET status = :status, updated_at = NOW() WHERE id = :id');
            $stmt->bindValue(':status', $novoStatus);
            $stmt->bindValue(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            // Estorna estoque ao cancelar pedido que ainda não estava cancelado
            if ($novoStatus === 'cancelado' && $statusAnterior !== 'cancelado') {
                $estornoEstoque = $this->db->prepare(
                    'UPDATE estoque SET quantidade = quantidade + :qtd, updated_at = NOW() WHERE id = :id'
                );
                $movStmt = $this->db->prepare(
                    'INSERT INTO estoque_movimentacoes (produto_id, usuario_id, tipo, quantidade, valor_unitario, observacao, created_at)
                     VALUES (:produto_id, :usuario_id, :tipo, :quantidade, :valor_unitario, :observacao, NOW())'
                );

                foreach ($pedido['itens'] as $item) {
                    if (empty($item['produto_id'])) {
                        continue;
                    }
                    $estornoEstoque->bindValue(':qtd', (int) $item['quantidade'], PDO::PARAM_INT);
                    $estornoEstoque->bindValue(':id', (int) $item['produto_id'], PDO::PARAM_INT);
                    $estornoEstoque->execute();

                    $movStmt->bindValue(':produto_id', (int) $item['produto_id'], PDO::PARAM_INT);
                    $movStmt->bindValue(':usuario_id', $usuarioId, $usuarioId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
                    $movStmt->bindValue(':tipo', 'entrada');
                    $movStmt->bindValue(':quantidade', (int) $item['quantidade'], PDO::PARAM_INT);
                    $movStmt->bindValue(':valor_unitario', (float) $item['preco_unitario']);
                    $movStmt->bindValue(':observacao', 'Estorno cancelamento ' . $pedido['numero_pedido']);
                    $movStmt->execute();
                }
            }

            $this->db->commit();
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function totaisDoDia(): array
    {
        try {
            $sql = "SELECT
                        COUNT(*) AS quantidade,
                        COALESCE(SUM(total), 0) AS faturamento,
                        SUM(CASE WHEN tipo = 'delivery' THEN 1 ELSE 0 END) AS delivery,
                        SUM(CASE WHEN tipo = 'balcao' THEN 1 ELSE 0 END) AS balcao
                    FROM pedidoloja
                    WHERE DATE(created_at) = CURDATE() AND status <> 'cancelado'";
            $row = $this->db->query($sql)->fetch(PDO::FETCH_ASSOC) ?: [];
            return [
                'quantidade' => (int) ($row['quantidade'] ?? 0),
                'faturamento' => (float) ($row['faturamento'] ?? 0),
                'delivery' => (int) ($row['delivery'] ?? 0),
                'balcao' => (int) ($row['balcao'] ?? 0),
            ];
        } catch (PDOException) {
            return [
                'quantidade' => 0,
                'faturamento' => 0.0,
                'delivery' => 0,
                'balcao' => 0,
            ];
        }
    }

    private function gerarNumeroPedido(): string
    {
        $maxId = (int) $this->db->query('SELECT COALESCE(MAX(id), 0) FROM pedidoloja')->fetchColumn();
        return sprintf('PDV-%04d', $maxId + 1);
    }

    private function anexarItens(array $pedidos): array
    {
        if (empty($pedidos)) {
            return [];
        }

        $ids = array_map(static fn(array $p): int => (int) $p['id'], $pedidos);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare(
            "SELECT pedido_id, produto_id, descricao, quantidade, preco_unitario, subtotal
             FROM pedido_itens
             WHERE pedido_id IN ({$placeholders})"
        );
        $stmt->execute($ids);

        $porPedido = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
            $porPedido[(int) $item['pedido_id']][] = $item;
        }

        foreach ($pedidos as &$pedido) {
            $pedido['itens'] = $porPedido[(int) $pedido['id']] ?? [];
        }
        unset($pedido);

        return $pedidos;
    }
}
