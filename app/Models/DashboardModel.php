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
