<?php

namespace App\Models;

use App\Core\Model;
use PDO;

class AssinaturaModel extends Model
{
    public function all(): array
    {
        $sql = 'SELECT a.id, a.cliente_id, a.plano, a.status, a.inicio_vigencia, a.fim_vigencia
                FROM assinaturas a ORDER BY a.inicio_vigencia DESC';
        return $this->db->query($sql)->fetchAll();
    }

    public function create(array $dados): int
    {
        $sql = 'INSERT INTO assinaturas (cliente_id, plano, status, inicio_vigencia, fim_vigencia, created_at)
                VALUES (:cliente_id, :plano, :status, :inicio_vigencia, :fim_vigencia, NOW())';
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':cliente_id', $dados['cliente_id'], PDO::PARAM_INT);
        $stmt->bindValue(':plano', $dados['plano']);
        $stmt->bindValue(':status', $dados['status']);
        $stmt->bindValue(':inicio_vigencia', $dados['inicio_vigencia']);
        $stmt->bindValue(':fim_vigencia', $dados['fim_vigencia']);
        $stmt->execute();

        return (int) $this->db->lastInsertId();
    }
}
