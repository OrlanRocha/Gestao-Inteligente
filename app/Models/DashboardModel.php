<?php

namespace App\Models;

use App\Core\Model;
use PDO;
use PDOException;

class DashboardModel extends Model
{
    public function overview(): array
    {
        return [
            'usuarios' => $this->count('usuarios'),
            'clientes' => $this->count('clientes'),
            'produtos' => $this->count('estoque'),
            'assinaturasAtivas' => $this->count('assinaturas', "status = 'ativa'"),
        ];
    }

    public function latestUsers(int $limit = 5): array
    {
        return $this->fetchLatest('usuarios', ['id', 'nome', 'email', 'created_at'], $limit);
    }

    public function latestClients(int $limit = 5): array
    {
        return $this->fetchLatest('clientes', ['id', 'razao_social', 'documento', 'created_at'], $limit);
    }

    private function count(string $table, ?string $condition = null): int
    {
        try {
            if ($condition) {
                $sql = sprintf('SELECT COUNT(*) as total FROM %s WHERE %s', $table, $condition);
            } else {
                $sql = sprintf('SELECT COUNT(*) as total FROM %s', $table);
            }

            $statement = $this->db->query($sql);
            $row = $statement->fetch(PDO::FETCH_ASSOC);
            return (int) ($row['total'] ?? 0);
        } catch (PDOException) {
            return 0;
        }
    }

    private function fetchLatest(string $table, array $columns, int $limit): array
    {
        $columnsList = implode(', ', $columns);

        try {
            $sql = sprintf(
                'SELECT %s FROM %s ORDER BY COALESCE(updated_at, created_at, NOW()) DESC LIMIT :limit',
                $columnsList,
                $table
            );
            $statement = $this->db->prepare($sql);
            $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
            $statement->execute();
            return $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException) {
            return [];
        }
    }
}
