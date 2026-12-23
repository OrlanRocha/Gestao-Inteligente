<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use PDO;

class MensagemModel extends Model
{
    public function all(?string $filtro = null): array
    {
        $sql = 'SELECT id, remetente_nome, remetente_email, assunto, mensagem, lida, resposta, respondida_em, created_at
                FROM uo_mensagens';
        if ($filtro === 'nao_lidas') {
            $sql .= ' WHERE lida = 0';
        }
        $sql .= ' ORDER BY lida ASC, created_at DESC, id DESC';

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function countNaoLidas(): int
    {
        try {
            return (int) $this->db->query('SELECT COUNT(*) FROM uo_mensagens WHERE lida = 0')->fetchColumn();
        } catch (\Throwable) {
            return 0;
        }
    }

    public function create(array $dados): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO uo_mensagens (remetente_nome, remetente_email, assunto, mensagem, lida, created_at)
             VALUES (:nome, :email, :assunto, :mensagem, 0, NOW())'
        );
        $stmt->bindValue(':nome', trim((string) ($dados['remetente_nome'] ?? 'Visitante')) ?: 'Visitante');
        $stmt->bindValue(':email', trim((string) $dados['remetente_email']));
        $stmt->bindValue(':assunto', trim((string) $dados['assunto']));
        $stmt->bindValue(':mensagem', trim((string) $dados['mensagem']));
        $stmt->execute();

        return (int) $this->db->lastInsertId();
    }

    public function marcarLida(int $id, bool $lida = true): void
    {
        $stmt = $this->db->prepare('UPDATE uo_mensagens SET lida = :lida WHERE id = :id');
        $stmt->bindValue(':lida', $lida ? 1 : 0, PDO::PARAM_INT);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function responder(int $id, string $resposta): void
    {
        $stmt = $this->db->prepare(
            'UPDATE uo_mensagens SET resposta = :resposta, lida = 1, respondida_em = NOW() WHERE id = :id'
        );
        $stmt->bindValue(':resposta', trim($resposta));
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM uo_mensagens WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }
}
