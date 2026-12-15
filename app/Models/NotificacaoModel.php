<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use PDO;
use PDOException;

class NotificacaoModel extends Model
{
    public function criar(string $tipo, string $titulo, string $mensagem, ?string $link = null, ?int $usuarioId = null): int
    {
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO notificacoes (usuario_id, tipo, titulo, mensagem, link, lida, created_at)
                 VALUES (:uid, :tipo, :titulo, :mensagem, :link, 0, NOW())'
            );
            $stmt->bindValue(':uid', $usuarioId, $usuarioId ? PDO::PARAM_INT : PDO::PARAM_NULL);
            $stmt->bindValue(':tipo', trim($tipo) ?: 'sistema');
            $stmt->bindValue(':titulo', mb_substr(trim($titulo), 0, 160));
            $stmt->bindValue(':mensagem', trim($mensagem));
            $stmt->bindValue(':link', $link ? trim($link) : null);
            $stmt->execute();
            return (int) $this->db->lastInsertId();
        } catch (PDOException) {
            return 0;
        }
    }

    public function listar(?int $usuarioId = null, bool $apenasNaoLidas = false, int $limit = 40): array
    {
        try {
            $where = ['(usuario_id IS NULL OR usuario_id = :uid)'];
            if ($apenasNaoLidas) {
                $where[] = 'lida = 0';
            }

            $sql = sprintf(
                'SELECT id, usuario_id, tipo, titulo, mensagem, link, lida, lida_em, created_at
                 FROM notificacoes
                 WHERE %s
                 ORDER BY lida ASC, id DESC
                 LIMIT :limit',
                implode(' AND ', $where)
            );
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':uid', $usuarioId ?? 0, PDO::PARAM_INT);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException) {
            return [];
        }
    }

    public function contarNaoLidas(?int $usuarioId = null): int
    {
        try {
            $stmt = $this->db->prepare(
                'SELECT COUNT(*) FROM notificacoes WHERE (usuario_id IS NULL OR usuario_id = :uid) AND lida = 0'
            );
            $stmt->bindValue(':uid', $usuarioId ?? 0, PDO::PARAM_INT);
            $stmt->execute();
            return (int) $stmt->fetchColumn();
        } catch (PDOException) {
            return 0;
        }
    }

    public function marcarComoLida(int $id): void
    {
        $stmt = $this->db->prepare('UPDATE notificacoes SET lida = 1, lida_em = NOW() WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function marcarTodasComoLidas(?int $usuarioId = null): void
    {
        $stmt = $this->db->prepare(
            'UPDATE notificacoes SET lida = 1, lida_em = NOW() WHERE (usuario_id IS NULL OR usuario_id = :uid) AND lida = 0'
        );
        $stmt->bindValue(':uid', $usuarioId ?? 0, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function excluir(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM notificacoes WHERE id = :id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
    }
}
