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

    public const array KDS_STATUS_PERMITIDOS = [
        'nao_enviado',
        'pendente',
        'em_preparo',
        'pronto',
        'entregue',
    ];

    public function vendasAbertas(int $limit = 30): array
    {
        try {
            $sql = "SELECT id, numero_pedido, cliente_nome, tipo, mesa_comanda, endereco_entrega, forma_pagamento,
                           subtotal, taxa_entrega, desconto, total, observacao, status, kds_status, created_at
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

    public function comandasAbertas(): array
    {
        try {
            $sql = "SELECT id, numero_pedido, cliente_nome, tipo, mesa_comanda, forma_pagamento,
                           subtotal, desconto, total, observacao, status, kds_status, created_at
                    FROM pedidoloja
                    WHERE tipo IN ('mesa', 'comanda')
                      AND status IN ('aberto', 'em_andamento')
                    ORDER BY created_at DESC";
            $pedidos = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
            return $this->anexarItens($pedidos);
        } catch (PDOException) {
            return [];
        }
    }

    public function pedidosKds(): array
    {
        try {
            $sql = "SELECT id, numero_pedido, cliente_nome, tipo, mesa_comanda, endereco_entrega,
                           observacao, status, kds_status, created_at, updated_at,
                           TIMESTAMPDIFF(MINUTE, created_at, NOW()) AS minutos_espera
                    FROM pedidoloja
                    WHERE kds_status IN ('pendente', 'em_preparo', 'pronto')
                      AND status <> 'cancelado'
                    ORDER BY created_at ASC";
            $pedidos = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
            return $this->anexarItens($pedidos);
        } catch (PDOException) {
            return [];
        }
    }

    public function historico(int $limit = 20): array
    {
        try {
            $sql = "SELECT id, numero_pedido, cliente_nome, tipo, mesa_comanda, endereco_entrega, forma_pagamento,
                           subtotal, taxa_entrega, desconto, total, observacao, status, kds_status, created_at, updated_at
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
            'SELECT id, produto_id, descricao, quantidade, preco_unitario, acrescimo, observacao, subtotal
             FROM pedido_itens
             WHERE pedido_id = :pedido_id'
        );
        $itensStmt->bindValue(':pedido_id', $id, PDO::PARAM_INT);
        $itensStmt->execute();
        $pedido['itens'] = $itensStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return $pedido;
    }

    public function findByCodigoWithItems(string $codigo): ?array
    {
        $cod = trim($codigo);
        if ($cod === '') {
            return null;
        }

        if (ctype_digit($cod)) {
            return $this->findWithItems((int) $cod);
        }

        $stmt = $this->db->prepare('SELECT id FROM pedidoloja WHERE numero_pedido = :num LIMIT 1');
        $stmt->bindValue(':num', $cod);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }

        return $this->findWithItems((int) $row['id']);
    }

    /** Busca pedidos recentes por número do pedido ou telefone do cliente (para acompanhamento público na /loja) */
    public function buscarPedidosPublicos(string $termo): array
    {
        $raw = trim($termo);
        if ($raw === '') {
            return [];
        }

        $digits = preg_replace('/\D+/', '', $raw) ?: '';
        try {
            $sql = 'SELECT id, numero_pedido, cliente_nome, tipo, total, status, kds_status, delivery_status, created_at, updated_at
                    FROM pedidoloja
                    WHERE UPPER(numero_pedido) = UPPER(:cod)
                       OR (:digits1 <> "" AND (
                            REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(cliente_telefone, ""), "(", ""), ")", ""), "-", ""), " ", "") LIKE :tel1
                            OR COALESCE(observacao, "") LIKE :tel2
                       ))
                    ORDER BY id DESC
                    LIMIT 8';
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':cod', ltrim($raw, '#'));
            $stmt->bindValue(':digits1', $digits);
            $stmt->bindValue(':tel1', '%' . $digits . '%');
            $stmt->bindValue(':tel2', '%' . $digits . '%');
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException) {
            return [];
        }
    }

    public function criarVenda(array $dados, array $itens, ?int $usuarioId = null): int
    {
        if (empty($itens)) {
            throw new DomainException('Adicione pelo menos um item para registrar a venda.');
        }

        $tipoRaw = (string) ($dados['tipo'] ?? 'balcao');
        $tipo = in_array($tipoRaw, ['balcao', 'delivery', 'mesa', 'comanda'], true) ? $tipoRaw : 'balcao';

        $mesaComanda = in_array($tipo, ['mesa', 'comanda'], true)
            ? trim((string) ($dados['mesa_comanda'] ?? ''))
            : null;

        if (in_array($tipo, ['mesa', 'comanda'], true) && ($mesaComanda === null || $mesaComanda === '')) {
            throw new DomainException('Informe o número ou identificação da Mesa / Comanda.');
        }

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
        $enviarKds = !empty($dados['enviar_kds']);
        $kdsStatus = $enviarKds ? 'pendente' : 'nao_enviado';

        $this->db->beginTransaction();
        try {
            $subtotal = 0.0;
            $itensResolvidos = $this->resolverEValidarItens($itens, $subtotal);

            $total = max(0.0, round($subtotal + $taxaEntrega - $desconto, 2));
            $numeroPedido = $this->gerarNumeroPedido();

            $clienteId = !empty($dados['cliente_id']) ? (int) $dados['cliente_id'] : null;
            $clienteNome = trim((string) ($dados['cliente_nome'] ?? ''));
            $clienteTelefone = null;

            if ($clienteId !== null) {
                $cStmt = $this->db->prepare('SELECT razao_social, telefone FROM clientes WHERE id = :id LIMIT 1');
                $cStmt->bindValue(':id', $clienteId, PDO::PARAM_INT);
                $cStmt->execute();
                $cli = $cStmt->fetch(PDO::FETCH_ASSOC);
                if ($cli) {
                    if ($clienteNome === '') {
                        $clienteNome = (string) $cli['razao_social'];
                    }
                    $clienteTelefone = $cli['telefone'] ? (string) $cli['telefone'] : null;
                }
            }

            if ($clienteNome === '') {
                $clienteNome = $mesaComanda ?: 'Consumidor Final';
            }

            $statusInicial = ($tipo === 'balcao' && !empty($dados['finalizar_imediato']))
                ? 'concluido'
                : 'aberto';

            $insertPedido = $this->db->prepare(
                'INSERT INTO pedidoloja
                 (numero_pedido, cliente_id, usuario_id, cliente_nome, cliente_telefone, tipo, mesa_comanda,
                  endereco_entrega, forma_pagamento, subtotal, taxa_entrega, desconto, total, observacao,
                  status, kds_status, created_at, updated_at)
                 VALUES
                 (:numero_pedido, :cliente_id, :usuario_id, :cliente_nome, :cliente_telefone, :tipo, :mesa_comanda,
                  :endereco_entrega, :forma_pagamento, :subtotal, :taxa_entrega, :desconto, :total, :observacao,
                  :status, :kds_status, NOW(), NOW())'
            );
            $insertPedido->bindValue(':numero_pedido', $numeroPedido);
            $insertPedido->bindValue(':cliente_id', $clienteId, $clienteId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $insertPedido->bindValue(':usuario_id', $usuarioId, $usuarioId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $insertPedido->bindValue(':cliente_nome', $clienteNome);
            $insertPedido->bindValue(':cliente_telefone', $clienteTelefone, $clienteTelefone === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $insertPedido->bindValue(':tipo', $tipo);
            $insertPedido->bindValue(':mesa_comanda', $mesaComanda, $mesaComanda === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $insertPedido->bindValue(':endereco_entrega', $endereco, $endereco === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $insertPedido->bindValue(':forma_pagamento', $formaPagamento);
            $insertPedido->bindValue(':subtotal', $subtotal);
            $insertPedido->bindValue(':taxa_entrega', $taxaEntrega);
            $insertPedido->bindValue(':desconto', $desconto);
            $insertPedido->bindValue(':total', $total);
            $insertPedido->bindValue(':observacao', trim((string) ($dados['observacao'] ?? '')) ?: null);
            $insertPedido->bindValue(':status', $statusInicial);
            $insertPedido->bindValue(':kds_status', $kdsStatus);
            $insertPedido->execute();

            $pedidoId = (int) $this->db->lastInsertId();
            $this->inserirItensEBaixarEstoque($pedidoId, $numeroPedido, $itensResolvidos, $usuarioId);

            $this->db->commit();
            return $pedidoId;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function adicionarItens(int $pedidoId, array $itens, bool $enviarKds = true, ?int $usuarioId = null): void
    {
        if (empty($itens)) {
            throw new DomainException('Adicione pelo menos um item para lançar na comanda/mesa.');
        }

        $pedido = $this->findWithItems($pedidoId);
        if ($pedido === null) {
            throw new DomainException('Comanda/Mesa não encontrada.');
        }

        if (in_array((string) $pedido['status'], ['concluido', 'cancelado'], true)) {
            throw new DomainException('Esta comanda/mesa já foi encerrada.');
        }

        $this->db->beginTransaction();
        try {
            $adicionalSubtotal = 0.0;
            $itensResolvidos = $this->resolverEValidarItens($itens, $adicionalSubtotal);

            $this->inserirItensEBaixarEstoque($pedidoId, (string) $pedido['numero_pedido'], $itensResolvidos, $usuarioId);

            $novoSubtotal = round((float) $pedido['subtotal'] + $adicionalSubtotal, 2);
            $novoTotal = max(0.0, round($novoSubtotal + (float) $pedido['taxa_entrega'] - (float) $pedido['desconto'], 2));
            $novoKds = $enviarKds ? 'pendente' : (string) ($pedido['kds_status'] ?? 'nao_enviado');

            $upd = $this->db->prepare(
                'UPDATE pedidoloja
                 SET subtotal = :subtotal,
                     total = :total,
                     kds_status = :kds_status,
                     updated_at = NOW()
                 WHERE id = :id'
            );
            $upd->bindValue(':subtotal', $novoSubtotal);
            $upd->bindValue(':total', $novoTotal);
            $upd->bindValue(':kds_status', $novoKds);
            $upd->bindValue(':id', $pedidoId, PDO::PARAM_INT);
            $upd->execute();

            $this->db->commit();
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

    public function atualizarKdsStatus(int $id, string $kdsStatus): void
    {
        if (!in_array($kdsStatus, self::KDS_STATUS_PERMITIDOS, true)) {
            throw new DomainException('Status KDS inválido.');
        }

        $stmt = $this->db->prepare('UPDATE pedidoloja SET kds_status = :kds_status, updated_at = NOW() WHERE id = :id');
        $stmt->bindValue(':kds_status', $kdsStatus);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function totaisDoDia(): array
    {
        try {
            $sql = "SELECT
                        COUNT(*) AS quantidade,
                        COALESCE(SUM(total), 0) AS faturamento,
                        SUM(CASE WHEN tipo = 'delivery' THEN 1 ELSE 0 END) AS delivery,
                        SUM(CASE WHEN tipo IN ('mesa', 'comanda') THEN 1 ELSE 0 END) AS mesa_comanda,
                        SUM(CASE WHEN tipo = 'balcao' THEN 1 ELSE 0 END) AS balcao
                    FROM pedidoloja
                    WHERE DATE(created_at) = CURDATE() AND status <> 'cancelado'";
            $row = $this->db->query($sql)->fetch(PDO::FETCH_ASSOC) ?: [];
            return [
                'quantidade' => (int) ($row['quantidade'] ?? 0),
                'faturamento' => (float) ($row['faturamento'] ?? 0),
                'delivery' => (int) ($row['delivery'] ?? 0),
                'mesa_comanda' => (int) ($row['mesa_comanda'] ?? 0),
                'balcao' => (int) ($row['balcao'] ?? 0),
            ];
        } catch (PDOException) {
            return [
                'quantidade' => 0,
                'faturamento' => 0.0,
                'delivery' => 0,
                'mesa_comanda' => 0,
                'balcao' => 0,
            ];
        }
    }

    private function resolverEValidarItens(array $itens, float &$subtotal): array
    {
        $itensResolvidos = [];
        $prodStmt = $this->db->prepare(
            'SELECT id, descricao, quantidade, preco_venda FROM estoque WHERE id = :id FOR UPDATE'
        );

        foreach ($itens as $item) {
            $produtoId = (int) ($item['produto_id'] ?? 0);
            $quantidade = (int) ($item['quantidade'] ?? 0);
            $acrescimo = max(0.0, (float) str_replace(',', '.', (string) ($item['acrescimo'] ?? 0)));
            $obsItem = trim((string) ($item['observacao'] ?? '')) ?: null;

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

            $precoUnitario = array_key_exists('preco_override', $item)
                ? max(0.0, (float) $item['preco_override'])
                : (float) $produto['preco_venda'];
            $descFinal = !empty($item['descricao_override'])
                ? trim((string) $item['descricao_override'])
                : (string) $produto['descricao'];
            $itemSubtotal = round(($precoUnitario + $acrescimo) * $quantidade, 2);
            $subtotal += $itemSubtotal;

            $itensResolvidos[] = [
                'produto_id' => $produtoId,
                'descricao' => $descFinal,
                'quantidade' => $quantidade,
                'preco_unitario' => $precoUnitario,
                'acrescimo' => $acrescimo,
                'observacao' => $obsItem,
                'subtotal' => $itemSubtotal,
            ];
        }

        if (empty($itensResolvidos)) {
            throw new DomainException('Nenhum item válido foi informado para o pedido.');
        }

        return $itensResolvidos;
    }

    private function inserirItensEBaixarEstoque(int $pedidoId, string $numeroPedido, array $itensResolvidos, ?int $usuarioId): void
    {
        $insertItem = $this->db->prepare(
            'INSERT INTO pedido_itens (pedido_id, produto_id, descricao, quantidade, preco_unitario, acrescimo, observacao, subtotal)
             VALUES (:pedido_id, :produto_id, :descricao, :quantidade, :preco_unitario, :acrescimo, :observacao, :subtotal)'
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
            $insertItem->bindValue(':acrescimo', $item['acrescimo']);
            $insertItem->bindValue(':observacao', $item['observacao'], $item['observacao'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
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
            "SELECT pedido_id, produto_id, descricao, quantidade, preco_unitario, acrescimo, observacao, subtotal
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
