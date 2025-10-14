<?php

namespace App\Models;

use App\Core\Model;
use PDO;
use PDOException;

class PdvModel extends Model
{
    public function vendasAbertas(int $limit = 10): array
    {
        try {
            $sql = "SELECT id, numero_pedido, cliente_nome, total, status, created_at
                    FROM pedidoloja WHERE status IN ('aberto', 'em_andamento')
                    ORDER BY created_at DESC LIMIT :limit";
            $statement = $this->db->prepare($sql);
            $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
            $statement->execute();
            return $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException) {
            return [];
        }
    }

    public function historico(int $limit = 10): array
    {
        try {
            $sql = 'SELECT id, numero_pedido, cliente_nome, total, status, updated_at
                    FROM pedidoloja ORDER BY updated_at DESC LIMIT :limit';
            $statement = $this->db->prepare($sql);
            $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
            $statement->execute();
            return $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException) {
            return [];
        }
    }

    public function totaisDoDia(): array
    {
        try {
            $sql = 'SELECT COUNT(*) as quantidade, COALESCE(SUM(total), 0) as faturamento
                    FROM pedidoloja WHERE DATE(created_at) = CURRENT_DATE';
            $statement = $this->db->query($sql);
            $row = $statement->fetch(PDO::FETCH_ASSOC) ?: [];
            return [
                'quantidade' => (int) ($row['quantidade'] ?? 0),
                'faturamento' => (float) ($row['faturamento'] ?? 0),
            ];
        } catch (PDOException) {
            return [
                'quantidade' => 0,
                'faturamento' => 0.0,
            ];
        }
    }
}
