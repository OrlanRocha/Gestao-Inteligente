<?php

namespace App\Models;

use App\Core\Model;
use PDO;

class PontoModel extends Model
{
    public function abrir(array $dados): int
    {
        $sql = 'INSERT INTO registros_ponto (colaborador_id, inicio, status, created_at)
                VALUES (:colaborador_id, :inicio, :status, NOW())';
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':colaborador_id', $dados['colaborador_id'], PDO::PARAM_INT);
        $stmt->bindValue(':inicio', $dados['inicio']);
        $stmt->bindValue(':status', 'aberto');
        $stmt->execute();

        return (int) $this->db->lastInsertId();
    }

    public function encerrar(int $registroId, string $fim): void
    {
        $sql = 'UPDATE registros_ponto SET fim = :fim, status = :status, updated_at = NOW() WHERE id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':fim', $fim);
        $stmt->bindValue(':status', 'encerrado');
        $stmt->bindValue(':id', $registroId, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function abertos(): array
    {
        $sql = 'SELECT id, colaborador_id, inicio FROM registros_ponto WHERE status = "aberto" ORDER BY inicio DESC';
        return $this->db->query($sql)->fetchAll();
    }

    public function todos(): array
    {
        $sql = 'SELECT id, colaborador_id, inicio, fim, status FROM registros_ponto ORDER BY created_at DESC';
        return $this->db->query($sql)->fetchAll();
    }
}
