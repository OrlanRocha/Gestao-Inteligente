<?php

namespace App\Models;

use App\Core\Model;
use PDO;

class ClienteModel extends Model
{
    public function all(): array
    {
        $sql = 'SELECT id, razao_social, documento, email, telefone FROM clientes ORDER BY razao_social';
        return $this->db->query($sql)->fetchAll();
    }

    public function create(array $dados): int
    {
        $sql = 'INSERT INTO clientes (razao_social, documento, email, telefone, created_at)
                VALUES (:razao_social, :documento, :email, :telefone, NOW())';
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':razao_social', $dados['razao_social']);
        $stmt->bindValue(':documento', $dados['documento']);
        $stmt->bindValue(':email', $dados['email']);
        $stmt->bindValue(':telefone', $dados['telefone']);
        $stmt->execute();

        return (int) $this->db->lastInsertId();
    }
}
