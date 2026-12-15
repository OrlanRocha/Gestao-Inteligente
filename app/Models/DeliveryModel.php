<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use DomainException;
use PDO;

class DeliveryModel extends Model
{
    public const array STATUS_MOTOBOY = [
        'aguardando' => 'Aguardando',
        'aceito' => 'Aceito pelo motoboy',
        'em_retirada' => 'Em retirada',
        'em_rota' => 'Em rota de entrega',
        'entregue' => 'Entregue',
    ];

    public const array COLUNAS_KANBAN = [
        'aberto' => ['label' => 'Despacho', 'cor' => 'blue'],
        'em_andamento' => ['label' => 'Aguardando entregador', 'cor' => 'yellow'],
        'em_retirada' => ['label' => 'Em retirada', 'cor' => 'cyan'],
        'saiu_entrega' => ['label' => 'A caminho do cliente', 'cor' => 'purple'],
        'concluido' => ['label' => 'Entregue', 'cor' => 'green'],
    ];

    public function pedidosDelivery(): array
    {
        $sql = "SELECT p.id, p.numero_pedido, p.cliente_id, p.cliente_nome,
                       COALESCE(p.cliente_telefone, c.telefone) AS cliente_telefone,
                       c.email AS cliente_email,
                       p.endereco_entrega, p.forma_pagamento,
                       p.subtotal, p.taxa_entrega, p.desconto, p.total,
                       p.observacao, p.status,
                       p.motoboy_id, u.nome AS motoboy_nome, p.status_motoboy,
                       p.created_at, p.updated_at
                FROM pedidoloja p
                LEFT JOIN clientes c ON c.id = p.cliente_id
                LEFT JOIN usuarios u ON u.id = p.motoboy_id
                WHERE p.tipo = 'delivery' AND p.status <> 'cancelado'
                ORDER BY p.created_at DESC, p.id DESC";
        $pedidos = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
        return $this->anexarItens($pedidos);
    }

    public function findDetailed(int $id): ?array
    {
        $sql = "SELECT p.id, p.numero_pedido, p.cliente_id, p.cliente_nome,
                       COALESCE(p.cliente_telefone, c.telefone) AS cliente_telefone,
                       c.email AS cliente_email, c.documento AS cliente_documento,
                       p.tipo, p.endereco_entrega, p.forma_pagamento,
                       p.subtotal, p.taxa_entrega, p.desconto, p.total,
                       p.observacao, p.status,
                       p.motoboy_id, u.nome AS motoboy_nome, p.status_motoboy,
                       p.created_at, p.updated_at
                FROM pedidoloja p
                LEFT JOIN clientes c ON c.id = p.cliente_id
                LEFT JOIN usuarios u ON u.id = p.motoboy_id
                WHERE p.id = :id
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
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

    public function atribuirMotoboy(int $id, ?int $motoboyId, string $statusMotoboy): void
    {
        if ($statusMotoboy === 'a_caminho' || $statusMotoboy === 'saiu_entrega') {
            $statusMotoboy = 'em_rota';
        }
        if (!array_key_exists($statusMotoboy, self::STATUS_MOTOBOY)) {
            throw new DomainException('Status do motoboy inválido.');
        }

        $pedido = $this->findDetailed($id);
        if ($pedido === null) {
            throw new DomainException('Pedido não encontrado.');
        }

        $stmt = $this->db->prepare(
            'UPDATE pedidoloja
             SET motoboy_id = :motoboy_id,
                 status_motoboy = :status_motoboy,
                 updated_at = NOW()
             WHERE id = :id'
        );
        $stmt->bindValue(':motoboy_id', $motoboyId, $motoboyId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':status_motoboy', $statusMotoboy);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function motoboysDisponiveis(): array
    {
        $sql = "SELECT id, nome, email, perfil
                FROM usuarios
                WHERE ativo = 1
                ORDER BY CASE WHEN perfil = 'entregador' THEN 0 ELSE 1 END, nome ASC";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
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
