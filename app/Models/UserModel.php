<?php

namespace App\Models;

use App\Core\Model;
use PDO;
use PDOException;

class UserModel extends Model
{
    public function all(): array
    {
        $statement = $this->db->query('SELECT id, nome, email, created_at FROM usuarios ORDER BY nome');
        return $statement->fetchAll();
    }

    public function find(int $id): ?array
    {
        $statement = $this->db->prepare('SELECT id, nome, email, created_at FROM usuarios WHERE id = :id LIMIT 1');
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $user = $statement->fetch();

        return $user ?: null;
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO usuarios (nome, email, senha, created_at) VALUES (:nome, :email, :senha, NOW())';
        $statement = $this->db->prepare($sql);
        $statement->bindValue(':nome', $data['nome']);
        $statement->bindValue(':email', $data['email']);
        $statement->bindValue(':senha', password_hash($data['senha'], PASSWORD_DEFAULT));

        if (!$statement->execute()) {
            throw new PDOException('Falha ao inserir usuário');
        }

        return (int) $this->db->lastInsertId();
    }
}
