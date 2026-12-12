<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use PDO;
use PDOException;

class DashboardModel extends Model
{
    public function overview(): array
    {
        return [
            'usuarios' => $this->count('usuarios', 'ativo = 1'),
            'clientes' => $this->count('clientes', 'ativo = 1'),
            'produtos' => $this->count('estoque', 'ativo = 1'),
            'estoqueBaixo' => $this->count('estoque', 'ativo = 1 AND quantidade <= estoque_minimo'),
            'assinaturasAtivas' => $this->count('assinaturas', "status = 'ativa'"),
            'mensagensNaoLidas' => $this->count('mensagens', 'lida = 0'),
            'pedidosAbertos' => $this->count('pedidoloja', "status IN ('aberto', 'em_andamento', 'em_retirada', 'saiu_entrega')"),
            'faturamentoDia' => $this->sum(
                'pedidoloja',
                'total',
                "DATE(created_at) = CURDATE() AND status <> 'cancelado'"
            ),
        ];
    }

    public function latestUsers(int $limit = 5): array
    {
        return $this->fetchLatest('usuarios', ['id', 'nome', 'email', 'perfil', 'created_at'], $limit);
    }

    public function latestClients(int $limit = 5): array
    {
        return $this->fetchLatest('clientes', ['id', 'razao_social', 'documento', 'email', 'created_at'], $limit);
    }

    public function lowStockProducts(int $limit = 5): array
    {
        try {
            $stmt = $this->db->prepare(
                'SELECT id, sku, descricao, quantidade, estoque_minimo
                 FROM estoque
                 WHERE ativo = 1 AND quantidade <= estoque_minimo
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
                "SELECT DATE(created_at) AS dia, COALESCE(SUM(total), 0) AS total, COUNT(*) AS pedidos
                 FROM pedidoloja
                 WHERE status <> 'cancelado'
                   AND DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
                 GROUP BY DATE(created_at)"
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
                "SELECT tipo, COALESCE(SUM(total), 0) AS total, COUNT(*) AS pedidos
                 FROM pedidoloja
                 WHERE status <> 'cancelado'
                   AND DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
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
