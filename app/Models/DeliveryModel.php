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
                FROM uo_pedidoloja p
                LEFT JOIN uo_clientes c ON c.id = p.cliente_id
                LEFT JOIN uo_usuarios u ON u.id = p.motoboy_id
                WHERE p.aguarda_gateway=0 AND p.tipo = 'delivery' AND p.status <> 'cancelado'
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
                FROM uo_pedidoloja p
                LEFT JOIN uo_clientes c ON c.id = p.cliente_id
                LEFT JOIN uo_usuarios u ON u.id = p.motoboy_id
                WHERE p.aguarda_gateway=0 AND p.id = :id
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
             FROM uo_pedido_itens
             WHERE pedido_id = :pedido_id'
        );
        $itensStmt->bindValue(':pedido_id', $id, PDO::PARAM_INT);
        $itensStmt->execute();
        $pedido['itens'] = $itensStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return $pedido;
    }

    public function avancarEntrega(int $pedido, int $usuario, string $acao): void
    {
        [$status, $motoboy, $condicao] = match ($acao) {
            'aceitar' => ['em_retirada', 'em_retirada', "motoboy_id IS NULL AND status IN ('aberto','em_andamento','em_retirada')"],
            'iniciar' => ['saiu_entrega', 'em_rota', "motoboy_id = ? AND status IN ('aberto','em_andamento','em_retirada')"],
            'concluir' => ['concluido', 'entregue', "motoboy_id = ? AND status = 'saiu_entrega'"],
            default => throw new DomainException('Etapa inválida.'),
        };
        $stmt = $this->db->prepare(
            "UPDATE uo_pedidoloja SET status = ?, status_motoboy = ?, motoboy_id = ?, updated_at = NOW()
             WHERE id = ? AND aguarda_gateway=0 AND tipo = 'delivery' AND {$condicao}"
        );
        $params = [$status, $motoboy, $usuario, $pedido];
        if ($acao !== 'aceitar') {
            $params[] = $usuario;
        }
        $stmt->execute($params);
        if ($stmt->rowCount() !== 1) {
            throw new DomainException('Entrega indisponível para esta etapa. Atualize sua lista de entregas.');
        }
    }

    public function atribuirMotoboy(int $id, ?int $motoboyId, string $statusMotoboy): void
    {
        if ($statusMotoboy === 'a_caminho' || $statusMotoboy === 'saiu_entrega') {
            $statusMotoboy = 'em_rota';
        }
        if (!array_key_exists($statusMotoboy, self::STATUS_MOTOBOY)) {
            throw new DomainException('Status do motoboy inválido.');
        }

        if ($motoboyId !== null) {
            $conta = (new UserModel($this->db))->contaDaInstalacao($motoboyId);
            if (!$conta || !in_array($motoboyId,array_map('intval',array_column($this->motoboysDisponiveis(),'id')),true)) {
                throw new DomainException('Selecione um entregador ativo desta loja.');
            }
        }

        $pedido = $this->findDetailed($id);
        if ($pedido === null) {
            throw new DomainException('Pedido não encontrado.');
        }

        $stmt = $this->db->prepare(
            'UPDATE uo_pedidoloja
             SET motoboy_id = :motoboy_id,
                 status_motoboy = :status_motoboy,
                 updated_at = NOW()
             WHERE aguarda_gateway=0 AND id = :id'
        );
        $stmt->bindValue(':motoboy_id', $motoboyId, $motoboyId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':status_motoboy', $statusMotoboy);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function motoboysDisponiveis(): array
    {
        $sql = "SELECT id, nome, email, perfil
                FROM uo_usuarios
                WHERE ativo = 1 AND (perfil = 'entregador' OR EXISTS (SELECT 1 FROM uo_motoboys m WHERE m.usuario_id=uo_usuarios.id AND m.ativo=1))
                  AND lojista_id = (SELECT lojista_id FROM empresa ORDER BY id LIMIT 1)
                  AND NOT EXISTS (SELECT 1 FROM uo_motoboys m WHERE m.usuario_id = uo_usuarios.id AND m.ativo = 0)
                ORDER BY nome ASC";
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
             FROM uo_pedido_itens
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
