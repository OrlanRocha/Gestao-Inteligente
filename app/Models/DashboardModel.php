<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use PDO;
use PDOException;

class DashboardModel extends Model
{
    public function primeirosPassos(int $operador): array
    {
        return [
            'estoque' => $this->count('uo_estoque', 'ativo=1 AND quantidade > COALESCE((SELECT SUM(l.quantidade)
                FROM uo_estoque_lotes l WHERE l.produto_id=uo_estoque.id AND l.validade<CURDATE()),0)') > 0,
            'produtos' => $this->count('uo_produtos','ativo=1') > 0,
            'caixa' => $this->count('uo_caixa_sessoes','usuario_abertura_id='.$operador) > 0,
            'pos' => $this->count('uo_pedidoloja',"status<>'cancelado' AND pagamento_status='pago'") > 0,
            'delivery' => $this->count('uo_pedidoloja',"tipo='delivery' AND status<>'cancelado'") > 0,
        ];
    }

    public function overview(): array
    {
        return [
            'usuarios' => $this->count('uo_usuarios', 'ativo = 1'),
            'clientes' => $this->count('uo_clientes', 'ativo = 1'),
            'produtos' => $this->count('uo_estoque', 'ativo = 1'),
            'estoqueBaixo' => $this->count('uo_estoque', 'ativo = 1 AND quantidade - COALESCE((SELECT SUM(l.quantidade) FROM uo_estoque_lotes l WHERE l.produto_id=uo_estoque.id AND l.validade<CURDATE()),0) <= estoque_minimo'),
            'assinaturasAtivas' => $this->count('assinaturas', "status = 'ativa' AND id=(SELECT assinatura_id FROM empresa ORDER BY id LIMIT 1)"),
            'mensagensNaoLidas' => $this->count('uo_mensagens', 'lida = 0'),
            'pedidosAbertos' => $this->count('uo_pedidoloja', "status IN ('aberto', 'em_andamento', 'em_retirada', 'saiu_entrega')"),
            'faturamentoDia' => $this->sum(
                'uo_pedidoloja',
                'total-reembolsado',
                "DATE(pago_em) = CURDATE() AND pagamento_status = 'pago'"
            ),
        ];
    }

    public function latestUsers(int $limit = 5): array
    {
        return $this->fetchLatest('uo_usuarios', ['id', 'nome', 'email', 'perfil', 'created_at'], $limit);
    }

    public function latestClients(int $limit = 5): array
    {
        return $this->fetchLatest('uo_clientes', ['id', 'razao_social', 'documento', 'email', 'created_at'], $limit);
    }

    public function lowStockProducts(int $limit = 5): array
    {
        try {
            $stmt = $this->db->prepare(
                'SELECT id, sku, descricao, unidade, quantidade - COALESCE((SELECT SUM(l.quantidade) FROM uo_estoque_lotes l WHERE l.produto_id=uo_estoque.id AND l.validade<CURDATE()),0) AS quantidade, estoque_minimo
                 FROM uo_estoque
                 WHERE ativo = 1 AND quantidade - COALESCE((SELECT SUM(l.quantidade) FROM uo_estoque_lotes l WHERE l.produto_id=uo_estoque.id AND l.validade<CURDATE()),0) <= estoque_minimo
                 ORDER BY quantidade ASC
                 LIMIT :limit'
            );
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException) {
            return [];
        }
    }

    public function faturamentoUltimos7Dias(): array
    {
        $mapa = [];
        for ($i = 6; $i >= 0; $i--) {
            $ts = strtotime("-{$i} days");
            $key = date('Y-m-d', $ts);
            $mapa[$key] = [
                'dia' => $key,
                'label' => date('d/m', $ts),
                'total' => 0.0,
                'pedidos' => 0,
            ];
        }

        try {
            $rows = $this->db->query(
                "SELECT DATE(pago_em) AS dia, COALESCE(SUM(total-reembolsado), 0) AS total, COUNT(*) AS pedidos
                 FROM uo_pedidoloja
                 WHERE pagamento_status = 'pago'
                   AND DATE(pago_em) >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
                 GROUP BY DATE(pago_em)"
            )->fetchAll(PDO::FETCH_ASSOC) ?: [];

            foreach ($rows as $row) {
                $k = (string) ($row['dia'] ?? '');
                if (isset($mapa[$k])) {
                    $mapa[$k]['total'] = round((float) $row['total'], 2);
                    $mapa[$k]['pedidos'] = (int) $row['pedidos'];
                }
            }
        } catch (PDOException) {
            // mantém zeros
        }

        return array_values($mapa);
    }

    public function vendasPorCanal(): array
    {
        $canais = [
            'balcao'   => ['label' => 'Balcão', 'cor' => '#3DBFA7', 'total' => 0.0, 'pedidos' => 0, 'pct' => 0.0],
            'mesa'     => ['label' => 'Mesa / Comanda', 'cor' => '#3b82f6', 'total' => 0.0, 'pedidos' => 0, 'pct' => 0.0],
            'delivery' => ['label' => 'Delivery', 'cor' => '#f59e0b', 'total' => 0.0, 'pedidos' => 0, 'pct' => 0.0],
        ];

        try {
            $rows = $this->db->query(
                "SELECT tipo, COALESCE(SUM(total-reembolsado), 0) AS total, COUNT(*) AS pedidos
                 FROM uo_pedidoloja
                 WHERE pagamento_status = 'pago'
                   AND DATE(pago_em) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                 GROUP BY tipo"
            )->fetchAll(PDO::FETCH_ASSOC) ?: [];

            foreach ($rows as $row) {
                $tipo = (string) ($row['tipo'] ?? 'balcao');
                $bucket = match ($tipo) {
                    'mesa', 'comanda' => 'mesa',
                    'delivery' => 'delivery',
                    default => 'balcao',
                };
                $canais[$bucket]['total'] += (float) $row['total'];
                $canais[$bucket]['pedidos'] += (int) $row['pedidos'];
            }
        } catch (PDOException) {
            // mantém zeros
        }

        $soma = array_sum(array_column($canais, 'total'));
        foreach ($canais as &$c) {
            $c['total'] = round($c['total'], 2);
            $c['pct'] = $soma > 0 ? round(($c['total'] / $soma) * 100, 1) : 0.0;
        }
        unset($c);

        return [
            'total_geral' => round($soma, 2),
            'itens' => array_values($canais),
        ];
    }

    private function count(string $table, ?string $condition = null): int
    {
        try {
            $sql = $condition
                ? sprintf('SELECT COUNT(*) AS total FROM %s WHERE %s', $table, $condition)
                : sprintf('SELECT COUNT(*) AS total FROM %s', $table);
            $row = $this->db->query($sql)->fetch(PDO::FETCH_ASSOC);
            return (int) ($row['total'] ?? 0);
        } catch (PDOException) {
            return 0;
        }
    }

    private function sum(string $table, string $column, ?string $condition = null): float
    {
        try {
            $sql = $condition
                ? sprintf('SELECT COALESCE(SUM(%s), 0) AS total FROM %s WHERE %s', $column, $table, $condition)
                : sprintf('SELECT COALESCE(SUM(%s), 0) AS total FROM %s', $column, $table);
            $row = $this->db->query($sql)->fetch(PDO::FETCH_ASSOC);
            return (float) ($row['total'] ?? 0);
        } catch (PDOException) {
            return 0.0;
        }
    }

    private function fetchLatest(string $table, array $columns, int $limit): array
    {
        $columnsList = implode(', ', $columns);
        try {
            $sql = sprintf(
                'SELECT %s FROM %s ORDER BY created_at DESC LIMIT :limit',
                $columnsList,
                $table
            );
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException) {
            return [];
        }
    }
}
