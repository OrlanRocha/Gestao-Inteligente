<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use PDO;

class RelatorioModel extends Model
{
    public function resumoVendas(string $inicio, string $fim): array
    {
        $stmt = $this->db->prepare(
            "SELECT
                COUNT(*) AS total_pedidos,
                COALESCE(SUM(subtotal), 0) AS subtotal,
                COALESCE(SUM(taxa_entrega), 0) AS taxas_entrega,
                COALESCE(SUM(desconto), 0) AS descontos,
                COALESCE(SUM(total-reembolsado), 0) AS faturamento_total,
                COALESCE(AVG(total-reembolsado), 0) AS ticket_medio
             FROM uo_pedidoloja
             WHERE DATE(pago_em) BETWEEN :inicio AND :fim
               AND pagamento_status = 'pago'"
        );
        $stmt->bindValue(':inicio', $inicio);
        $stmt->bindValue(':fim', $fim);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    public function porFormaPagamento(string $inicio, string $fim): array
    {
        $stmt = $this->db->prepare(
            "SELECT r.forma_pagamento, COUNT(DISTINCT r.pedido_id) AS quantidade, SUM(r.valor) AS total
             FROM uo_pedido_pagamentos r JOIN uo_pedidoloja p ON p.id = r.pedido_id
             WHERE p.pagamento_status = 'pago' AND DATE(p.pago_em) BETWEEN :inicio AND :fim
             GROUP BY r.forma_pagamento ORDER BY total DESC"
        );
        $stmt->bindValue(':inicio', $inicio);
        $stmt->bindValue(':fim', $fim);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function porModalidade(string $inicio, string $fim): array
    {
        $stmt = $this->db->prepare(
            "SELECT tipo, COUNT(*) AS quantidade, COALESCE(SUM(total-reembolsado), 0) AS total
             FROM uo_pedidoloja
             WHERE DATE(pago_em) BETWEEN :inicio AND :fim
               AND pagamento_status = 'pago'
             GROUP BY tipo
             ORDER BY total DESC"
        );
        $stmt->bindValue(':inicio', $inicio);
        $stmt->bindValue(':fim', $fim);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function topProdutos(string $inicio, string $fim): array
    {
        $stmt = $this->db->prepare(
            "SELECT i.descricao, SUM(i.quantidade) AS qtd_vendida, COALESCE(SUM(i.subtotal), 0) AS receita
             FROM uo_pedido_itens i
             INNER JOIN uo_pedidoloja p ON p.id = i.pedido_id
             WHERE DATE(p.pago_em) BETWEEN :inicio AND :fim
               AND p.pagamento_status = 'pago'
             GROUP BY i.descricao
             ORDER BY qtd_vendida DESC
             LIMIT 10"
        );
        $stmt->bindValue(':inicio', $inicio);
        $stmt->bindValue(':fim', $fim);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function desempenhoMotoboys(string $inicio, string $fim): array
    {
        $stmt = $this->db->prepare(
            "SELECT COALESCE(u.nome, 'Sem entregador') AS motoboy,
                    COUNT(*) AS total_entregas,
                    COALESCE(SUM(p.taxa_entrega), 0) AS total_taxas,
                    COALESCE(SUM(p.total), 0) AS valor_entregue
             FROM uo_pedidoloja p
             LEFT JOIN uo_usuarios u ON u.id = p.motoboy_id
             WHERE p.tipo = 'delivery'
               AND DATE(p.pago_em) BETWEEN :inicio AND :fim
               AND p.pagamento_status = 'pago'
             GROUP BY COALESCE(u.nome, 'Sem entregador')
             ORDER BY total_entregas DESC"
        );
        $stmt->bindValue(':inicio', $inicio);
        $stmt->bindValue(':fim', $fim);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function horasTrabalhadas(string $inicio, string $fim): array
    {
        $stmt = $this->db->prepare(
            "SELECT COALESCE(u.nome, CONCAT('Colaborador #', r.colaborador_id)) AS colaborador,
                    COUNT(*) AS turnos,
                    FLOOR(SUM(TIMESTAMPDIFF(SECOND,r.inicio,r.fim) -
                    COALESCE((SELECT SUM(TIMESTAMPDIFF(SECOND,i.inicio,i.fim)) FROM ponto_pausas i WHERE i.turno=r.id),0))/60) AS minutos_totais
             FROM uo_registros_ponto r
             LEFT JOIN uo_usuarios u ON u.id = r.colaborador_id
             WHERE r.status='encerrado' AND DATE(r.inicio) BETWEEN :inicio AND :fim
             GROUP BY r.colaborador_id, u.nome
             ORDER BY minutos_totais DESC"
        );
        $stmt->bindValue(':inicio', $inicio);
        $stmt->bindValue(':fim', $fim);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function vendasDetalhadasCsv(string $inicio, string $fim): array
    {
        $stmt = $this->db->prepare(
            "SELECT numero_pedido, cliente_nome, tipo, mesa_comanda,
                    (SELECT GROUP_CONCAT(DISTINCT r.forma_pagamento ORDER BY r.forma_pagamento)
                     FROM uo_pedido_pagamentos r WHERE r.pedido_id = uo_pedidoloja.id) AS forma_pagamento,
                    subtotal, taxa_entrega, desconto, total, status, created_at, pago_em
             FROM uo_pedidoloja
             WHERE DATE(pago_em) BETWEEN :inicio AND :fim AND pagamento_status = 'pago'
             ORDER BY pago_em DESC"
        );
        $stmt->bindValue(':inicio', $inicio);
        $stmt->bindValue(':fim', $fim);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function estoqueCsv(): array
    {
        return $this->db->query(
            'SELECT sku, descricao, categoria, unidade, quantidade, quantidade - COALESCE((SELECT SUM(l.quantidade) FROM uo_estoque_lotes l WHERE l.produto_id=uo_estoque.id AND l.validade<CURDATE()),0) AS disponivel, estoque_minimo, custo_medio, preco_venda, updated_at
             FROM uo_estoque ORDER BY descricao ASC'
        )->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}
